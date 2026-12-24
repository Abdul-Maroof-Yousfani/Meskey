<?php

namespace App\Services;

use App\Models\Sales\SalesOrder;
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for the money a customer has against a Sale Order.
 *
 *   net   = received (approved RVs + approved JV credits) - dispatched goods - refunds (DPV) - JV debits
 *   held  = advance still attached to DOs that are open (attached - dispatched - DO refunds - DO JV debits)
 *   free  = net - held
 *
 * A pending voucher already reserves money: pending/approved debits and refunds count, only rejected ones don't.
 * Money coming in (JV credit) only counts once approved.
 *
 * Rules built on these numbers:
 *  - DPV: SO row needs a closed SO; DO row needs a closed DO (or a closed SO). Excess payments are not tied to an order.
 *  - JV debit: allowed on open orders too, but only from free money (or the DO's own remaining advance on a DO line).
 *
 * Exclusions ($x): jv, pv, pv_no, do (ignore that voucher/DO, used while editing it),
 * pending_credits (true also counts unapproved JV credits, used for credit capacity),
 * approved_only (true ignores unapproved debits and refunds, used to judge money that has really gone).
 */
class SaleAdvanceBalanceService
{
    private const EPS = 0.01;

    /**
     * JVs older than this could debit an RV for its excess part (above what is linked to SOs) without touching the
     * customer_advances row. Later JVs use the separate Excess Payment line, so an RV line only means SO money.
     */
    private const RV_LINE_EXCESS_CUTOFF = '2026-10-01';

    public function isSoClosed(int $soId): bool
    {
        $so = SalesOrder::withoutGlobalScopes()->find($soId);

        return $so ? $so->isClosed() : false;
    }

    public function isDoReleased($doId): bool
    {
        $do = DB::table('delivery_order')->where('id', $doId)->first(['do_status', 'so_id']);
        if (!$do) {
            return false;
        }

        return $do->do_status === 'closed' || ($do->so_id && $this->isSoClosed((int) $do->so_id));
    }

    public function summary(int $soId, array $x = []): array
    {
        $soClosed = $this->isSoClosed($soId);
        $excludeDoId = $x['do'] ?? null;

        $dos = DB::table('delivery_order')
            ->where('so_id', $soId)
            ->where('am_approval_status', '!=', 'rejected')
            ->get(['id', 'reference_no', 'do_status', 'am_approval_status']);
        $doIds = $dos->pluck('id')->all();
        // Only an approved DO consumes the advance attached to it. A pending / reverted DO reserves nothing.
        $approvedDoIds = $dos->where('am_approval_status', 'approved')->pluck('id')->all();

        // Money in: RVs
        $rvLinks = $this->rvLinksForSo($soId, $x);
        $attachedRows = empty($doIds) ? collect() : DB::table('delivery_order_receipt_voucher as dorv')
            ->join('receipt_vouchers as rv', 'rv.id', '=', 'dorv.receipt_voucher_id')
            ->whereNull('rv.deleted_at')
            ->where(fn ($q) => $this->whereRvCounts($q, $x))
            ->whereIn('dorv.delivery_order_id', $doIds)
            ->orderBy('dorv.id')
            ->get(['dorv.delivery_order_id', 'dorv.receipt_voucher_id', 'dorv.amount', 'dorv.withhold_amount']);

        $received = array_sum($rvLinks);
        foreach ($attachedRows->groupBy('receipt_voucher_id') as $rvId => $rows) {
            if (!isset($rvLinks[$rvId])) {
                $received += (float) $rows->filter(fn ($r) => $r->delivery_order_id != $excludeDoId && in_array($r->delivery_order_id, $approvedDoIds))->sum('amount');
            }
        }

        // Money in: JV credits
        $creditLines = $this->jvLines($x)
            ->where('d.credit_amount', '>', 0)
            ->when(empty($x['pending_credits']), fn ($q) => $q->where('j.am_approval_status', 'approved'))
            ->where(fn ($q) => $this->whereOrder($q, $soId, $doIds))
            ->get(['d.id', 'd.delivery_order_id', 'd.credit_amount']);
        $received += (float) $creditLines->sum('credit_amount');

        // Per DO figures
        $dispatchedByDo = $this->dispatchedValueByDo($doIds);
        $goodsByDo = empty($doIds) ? [] : DB::table('delivery_order_data')
            ->whereIn('delivery_order_id', $doIds)
            ->groupBy('delivery_order_id')
            ->select('delivery_order_id', DB::raw('SUM(qty * rate) as total'))
            ->pluck('total', 'delivery_order_id')->all();
        // A DO edited after a JV / DPV on its line picked its RVs again from what was left, so that earlier
        // outflow is already out of its new advance: it counts against the SO / RVs, not the DO a second time.
        $attachedAt = $this->doAttachTimes($doIds);
        $refundedByDo = [];
        $jvDebitByDo = [];
        $preAttachByDo = [];
        $splitByAttach = function ($rows, array &$own) use ($attachedAt, &$preAttachByDo) {
            foreach ($rows as $r) {
                $at = $attachedAt[$r->delivery_order_id] ?? null;
                if ($at && $r->created_at < $at) {
                    $preAttachByDo[$r->delivery_order_id] = ($preAttachByDo[$r->delivery_order_id] ?? 0) + (float) $r->total;
                } else {
                    $own[$r->delivery_order_id] = ($own[$r->delivery_order_id] ?? 0) + (float) $r->total;
                }
            }
        };
        if (!empty($doIds)) {
            $splitByAttach($this->dpvLines($x)
                ->whereIn('d.delivery_order_id', $doIds)
                ->groupBy('d.delivery_order_id', 'p.created_at')
                ->select('d.delivery_order_id', 'p.created_at', DB::raw($this->dpvAmountSql() . ' as total'))
                ->get(), $refundedByDo);
            $splitByAttach($this->jvLines($x)
                ->where('d.debit_amount', '>', 0)
                ->whereIn('d.delivery_order_id', $doIds)
                ->groupBy('d.delivery_order_id', 'j.created_at')
                ->select('d.delivery_order_id', 'j.created_at', DB::raw('SUM(d.debit_amount) as total'))
                ->get(), $jvDebitByDo);
        }
        $settledByRef = $this->settlementByDoRef($dos->pluck('reference_no')->filter()->all(), $x);

        $doRows = [];
        $held = 0.0;
        foreach ($dos as $do) {
            if ($excludeDoId && $do->id == $excludeDoId) {
                continue;
            }
            $released = $soClosed || $do->do_status === 'closed';
            $approved = $do->am_approval_status === 'approved';
            $consuming = $approved && !$released;
            // A pending DO has not split its RV yet: the withhold it marked is still part of what it picked
            $withholdIncluded = (!$approved && !$released) ? (float) $attachedRows->where('delivery_order_id', $do->id)->sum('withhold_amount') : 0.0;
            $attached = (float) $attachedRows->where('delivery_order_id', $do->id)->sum('amount') + $withholdIncluded
                + (float) ($settledByRef[$do->reference_no] ?? 0)
                + (float) $creditLines->where('delivery_order_id', $do->id)->sum('credit_amount');
            $dispatched = (float) ($dispatchedByDo[$do->id] ?? 0);
            $refunded = (float) ($refundedByDo[$do->id] ?? 0);
            $jvDebit = (float) ($jvDebitByDo[$do->id] ?? 0);
            $attachedRemaining = max(0, $attached - $dispatched - $refunded - $jvDebit);
            // A DO made without selecting an RV still needs the SO's money for its goods
            $goodsRemaining = max(0, (float) ($goodsByDo[$do->id] ?? 0) - $dispatched - $refunded - $jvDebit);
            $remaining = max($attachedRemaining, $goodsRemaining);

            $preAttachOut = (float) ($preAttachByDo[$do->id] ?? 0);
            $doRows[$do->id] = compact('attached', 'dispatched', 'refunded', 'jvDebit', 'attachedRemaining', 'remaining', 'released', 'approved', 'consuming', 'withholdIncluded', 'preAttachOut');
            $doRows[$do->id]['reference_no'] = $do->reference_no;
            if ($consuming) {
                $held += $remaining;
            }
        }

        // Money out
        $refunded = (float) $this->dpvLines($x)
            ->where(fn ($q) => $this->whereOrder($q, $soId, $doIds))
            ->sum(DB::raw($this->dpvAmountSql(false)));

        $creditIds = $creditLines->pluck('id')->all();
        if (!empty($creditIds)) {
            // DPV "Journal Voucher" rows refund a credit counted above but carry no SO/DO on the row
            $refunded += (float) $this->dpvLines($x)
                ->whereNull('d.sales_order_id')
                ->whereNull('d.delivery_order_id')
                ->where(function ($q) use ($creditIds) {
                    $q->whereIn('d.journal_voucher_detail_id', $creditIds)
                        ->orWhere(function ($sq) use ($creditIds) {
                            $sq->where('d.reference_type', 'journal_voucher')->whereIn('d.reference_id', $creditIds);
                        });
                })
                ->sum(DB::raw($this->dpvAmountSql(false)));
        }

        $jvDebits = (float) $this->jvLines($x)
            ->where('d.debit_amount', '>', 0)
            ->where(fn ($q) => $this->whereOrder($q, $soId, $doIds))
            ->sum('d.debit_amount');
        $jvDebits += array_sum($this->rvLevelDebitAttributed($rvLinks, $x));
        if (!empty($creditIds)) {
            // Another JV consuming a credit of this SO through its "Journal Voucher" line
            $jvDebits += (float) $this->jvLines($x)
                ->where('d.debit_amount', '>', 0)
                ->whereNull('d.sales_order_id')
                ->whereNull('d.delivery_order_id')
                ->whereNull('d.receipt_voucher_id')
                ->whereIn('d.reference_jv_detail_id', $creditIds)
                ->sum('d.debit_amount');
        }

        $dispatched = (float) array_sum($dispatchedByDo);
        $net = $received - $dispatched - $refunded - $jvDebits;

        return [
            'so_closed' => $soClosed,
            'received' => round($received, 2),
            'dispatched' => round($dispatched, 2),
            'refunded' => round($refunded, 2),
            'jv_debits' => round($jvDebits, 2),
            'net' => round(max(0, $net), 2),
            'held' => round($held, 2),
            'free' => round(max(0, $net - $held), 2),
            'dos' => $doRows,
        ];
    }

    public function netAdvance(int $soId, array $x = []): float
    {
        return $this->summary($soId, $x)['net'];
    }

    public function freeAdvance(int $soId, array $x = []): float
    {
        return $this->summary($soId, $x)['free'];
    }

    /** Sale Order row of a DPV: only a closed SO can be refunded. */
    public function soRefundable(int $soId, array $x = []): float
    {
        $s = $this->summary($soId, $x);

        return $s['so_closed'] ? $s['free'] : 0.0;
    }

    /** Delivery Order row of a DPV: only a closed DO (or a DO of a closed SO) can be refunded. */
    public function doRefundable($doId, array $x = []): float
    {
        $soId = (int) DB::table('delivery_order')->where('id', $doId)->value('so_id');
        if (!$soId) {
            return 0.0;
        }
        $s = $this->summary($soId, $x);
        $row = $s['dos'][$doId] ?? null;
        if (!$row || !$row['released']) {
            return 0.0;
        }

        return round(min($row['remaining'], $s['free'], $this->doBacking($soId, $doId, $s, $x)), 2);
    }

    /**
     * What a DO that holds nothing (closed, or never approved) can still give back: its RV money that the RV
     * still has. Once the DO is closed its RV is free again, so if that RV's money was moved (JV / DPV) the DO
     * can't give it a second time. JV-credit advance on the DO is not split per RV and stays as it is.
     */
    private function doBacking(int $soId, $doId, array $s, array $x, array $otherRvDebits = []): float
    {
        $row = $s['dos'][$doId];
        if ($row['consuming'] || $row['attached'] <= self::EPS) {
            return $row['remaining'];
        }

        $rvRows = DB::table('delivery_order_receipt_voucher as dorv')
            ->join('receipt_vouchers as rv', 'rv.id', '=', 'dorv.receipt_voucher_id')
            ->whereNull('rv.deleted_at')
            ->where('rv.am_approval_status', 'approved')
            ->where('dorv.delivery_order_id', $doId)
            ->orderBy('dorv.id')
            ->get(['dorv.receipt_voucher_id', 'dorv.amount', 'dorv.withhold_amount']);
        if ($row['withholdIncluded'] > 0) {
            $rvRows = $rvRows->map(function ($r) {
                $r->amount = (float) $r->amount + (float) $r->withhold_amount;
                return $r;
            });
        }
        $rvSum = (float) $rvRows->sum('amount');
        $used = $row['dispatched'] + $row['refunded'] + $row['jvDebit'];

        $ledger = $this->rvLedger($soId, $x);
        $budget = min($rvSum, $used);
        $backing = 0.0;
        $rvLeftByRv = [];
        foreach ($rvRows as $r) {
            $take = min((float) $r->amount, $budget);
            $budget -= $take;
            $rvLeftByRv[$r->receipt_voucher_id] = ($rvLeftByRv[$r->receipt_voucher_id] ?? 0) + ((float) $r->amount - $take);
        }
        foreach ($rvLeftByRv as $rvId => $left) {
            if (isset($ledger[$rvId])) {
                // $otherRvDebits: the same RV debited directly on another line of the voucher being saved
                $backing += min($left, max(0, $ledger[$rvId]['available'] - ($otherRvDebits[$rvId] ?? 0)));
            } elseif ($row['approved']) {
                // RV of another order brought in by this DO: it stays with the DO
                $backing += $left;
            }
        }

        $nonRv = max(0, $row['attached'] - $rvSum);
        $backing += max(0, $nonRv - max(0, $used - $rvSum));

        return round(min($row['remaining'], $backing), 2);
    }

    /** Delivery Order line of a JV: only a closed DO (or a DO of a closed SO) gives anything, an open DO keeps its money. */
    public function doJvAvailable($doId, array $x = [], array $otherRvDebits = []): float
    {
        $soId = (int) DB::table('delivery_order')->where('id', $doId)->value('so_id');
        if (!$soId) {
            return 0.0;
        }
        $s = $this->summary($soId, $x);
        $row = $s['dos'][$doId] ?? null;
        if (!$row) {
            return 0.0;
        }
        if (!$row['released']) {
            return 0.0;
        }
        $withoutThisHold = $row['consuming'] ? $s['held'] - $row['remaining'] : $s['held'];
        $available = max(0, $s['net'] - $withoutThisHold);

        return round(min($row['remaining'], $available, $this->doBacking($soId, $doId, $s, $x, $otherRvDebits)), 2);
    }

    /**
     * What each approved RV of the SO still has, after DO consumption and JV/DPV adjustments.
     *
     * @return array<int, array{linked: float, do_consumed: float, available: float}>
     */
    public function rvLedger(int $soId, array $x = []): array
    {
        $links = $this->rvLinksForSo($soId, $x);
        $s = $this->summary($soId, $x);
        $doIds = array_keys($s['dos']);

        $ledger = [];
        foreach ($links as $rvId => $linked) {
            $ledger[$rvId] = ['linked' => $linked, 'do_consumed' => 0.0, 'available' => 0.0];
        }

        if (!empty($doIds)) {
            $rows = DB::table('delivery_order_receipt_voucher as dorv')
                ->join('receipt_vouchers as rv', 'rv.id', '=', 'dorv.receipt_voucher_id')
                ->whereNull('rv.deleted_at')
                ->where(fn ($q) => $this->whereRvCounts($q, $x))
                ->whereIn('dorv.delivery_order_id', $doIds)
                ->orderBy('dorv.id')
                ->get(['dorv.delivery_order_id', 'dorv.receipt_voucher_id', 'dorv.amount']);

            foreach ($rows->groupBy('delivery_order_id') as $doId => $doRvRows) {
                $do = $s['dos'][$doId];
                // An open approved DO keeps everything attached to it. A closed or not yet approved DO only keeps what it really used.
                $budget = !$do['consuming']
                    ? min((float) $doRvRows->sum('amount'), $do['dispatched'] + $do['refunded'] + $do['jvDebit'])
                    : (float) $doRvRows->sum('amount');
                foreach ($doRvRows as $row) {
                    $used = min((float) $row->amount, $budget);
                    $budget -= $used;
                    if (isset($ledger[$row->receipt_voucher_id])) {
                        $ledger[$row->receipt_voucher_id]['do_consumed'] += $used;
                    }
                }
            }
        }

        $rvDebits = $this->rvLevelDebitAttributed($links, $x);
        foreach ($ledger as $rvId => &$row) {
            $row['available'] = max(0, $row['linked'] - $row['do_consumed'] - ($rvDebits[$rvId] ?? 0));
        }
        unset($row);

        // SO level adjustments don't name an RV: spread them oldest RV first
        // plus JV / DPV taken on a DO line before that DO picked its RVs again (see summary)
        $left = $this->soLevelOutflow($soId, $x) + array_sum(array_column($s['dos'], 'preAttachOut'));
        foreach ($ledger as $rvId => &$row) {
            if ($left <= 0) {
                break;
            }
            $take = min($row['available'], $left);
            $row['available'] -= $take;
            $left -= $take;
        }
        unset($row);

        foreach ($ledger as &$row) {
            $row['available'] = round($row['available'], 2);
        }
        unset($row);

        return $ledger;
    }

    /** Balance of a single RV available for a JV adjustment. */
    public function rvRemaining($rvId, array $x = []): float
    {
        $rv = DB::table('receipt_vouchers')->where('id', $rvId)->first(['id', 'total_amount', 'am_approval_status', 'deleted_at']);
        if (!$rv || $rv->deleted_at || $rv->am_approval_status !== 'approved') {
            return 0.0;
        }

        $items = DB::table('receipt_voucher_items')
            ->where('receipt_voucher_id', $rvId)
            ->whereIn('reference_type', ['sale_order', 'sales_invoice'])
            ->get(['reference_type', 'reference_id', 'net_amount']);
        $base = (float) $items->sum('net_amount');
        if ($base <= 0) {
            $base = (float) $rv->total_amount;
        }

        $attachedTotal = (float) DB::table('delivery_order_receipt_voucher as dorv')
            ->join('delivery_order as do_tbl', 'do_tbl.id', '=', 'dorv.delivery_order_id')
            ->where('do_tbl.am_approval_status', 'approved')
            ->where('dorv.receipt_voucher_id', $rvId)
            ->sum('dorv.amount');

        $soIds = $items->where('reference_type', 'sale_order')->pluck('reference_id')->unique();
        if ($soIds->isEmpty()) {
            $directDebit = (float) $this->rvLevelDebitQuery($rvId, $x)->sum('d.debit_amount');

            return round(max(0, $base - $directDebit - $attachedTotal), 2);
        }

        $directDebit = $this->rvDebitOnOrders($rvId, $x);
        $fromOrders = (float) $items->where('reference_type', 'sales_invoice')->sum('net_amount');
        $consumed = 0.0;
        foreach ($soIds as $soId) {
            $entry = $this->rvLedger((int) $soId, $x)[$rvId] ?? null;
            if ($entry) {
                $fromOrders += min($entry['available'], $this->freeAdvance((int) $soId, $x));
                $consumed += $entry['do_consumed'];
            }
        }

        return round(max(0, min($fromOrders, $base - $directDebit - $consumed)), 2);
    }

    /** What a DO being created/edited may take from this RV. */
    public function rvAvailableForDo($rvId, int $soId, $excludeDoId = null): float
    {
        // Pending RVs can be picked on a DO; approval waits for them (doApprovalError)
        $x = ['pending_rvs' => true] + ($excludeDoId ? ['do' => $excludeDoId] : []);

        return (float) ($this->rvLedger($soId, $x)[$rvId]['available'] ?? 0);
    }

    /**
     * After a (pending) RV is edited, bring the DOs that picked it in line with its new amount.
     * A DO keeps a copy of what it took (link rows + advance/withhold on the DO), so it is recalculated here:
     *  - RV line: what this RV can give the DO now (rvAvailableForDo already stops at the SO balance,
     *    so the RV's excess amount never comes into the DO), limited by the SO's free advance.
     *  - Advance line: the RV's advances are recreated on edit, so the link moves to the new advance
     *    with the same adv_no and takes what that advance still has.
     * A line is recalculated only when its amount changed in the edit (other edits leave the DO as it is).
     * Approved / rejected DOs are left alone. DO qty is not changed.
     *
     * @param \Illuminate\Support\Collection $oldAdvances the RV's advances before the edit (id, adv_no, net_amount)
     * @param array<int, float> $oldSoLinked so_id => the RV's net amount on that SO before the edit
     * @return array<int, string> reference_no of the DOs that changed
     */
    public function syncDosAfterRvUpdate(int $rvId, $oldAdvances, array $oldSoLinked = []): array
    {
        $newSoLinked = DB::table('receipt_voucher_items')
            ->where('receipt_voucher_id', $rvId)
            ->where('reference_type', 'sale_order')
            ->groupBy('reference_id')
            ->select('reference_id', DB::raw('SUM(net_amount) as linked'))
            ->pluck('linked', 'reference_id')->all();

        $rows = DB::table('delivery_order_receipt_voucher as dorv')
            ->join('delivery_order as d', 'd.id', '=', 'dorv.delivery_order_id')
            ->where('dorv.receipt_voucher_id', $rvId)
            ->whereNotIn('d.am_approval_status', ['approved', 'rejected'])
            ->orderBy('dorv.id')
            ->get(['dorv.id', 'dorv.delivery_order_id', 'dorv.receipt_voucher_advance_id', 'dorv.amount', 'dorv.withhold_amount', 'd.so_id', 'd.reference_no', 'd.withhold_for_rv_id']);
        if ($rows->isEmpty()) {
            return [];
        }

        // Old advance id -> new advance (same adv_no, else same position)
        $newAdvances = DB::table('receipt_voucher_advances')->where('receipt_voucher_id', $rvId)->orderBy('id')->get(['id', 'adv_no', 'net_amount']);
        $advMap = [];
        $advOldNet = [];
        foreach (collect($oldAdvances)->values() as $i => $old) {
            $advOldNet[$old->id] = (float) ($old->net_amount ?? 0);
            $match = $newAdvances->firstWhere('adv_no', $old->adv_no) ?? $newAdvances->get($i);
            if ($match) {
                $advMap[$old->id] = $match;
            }
        }

        $changed = [];
        foreach ($rows->groupBy('delivery_order_id') as $doId => $doRows) {
            $soId = (int) $doRows->first()->so_id;
            $deltaAdvance = 0.0;
            $deltaWithhold = 0.0;

            foreach ($doRows as $row) {
                $oldTotal = (float) $row->amount + (float) $row->withhold_amount;
                $newAdvId = null;

                if ($row->receipt_voucher_advance_id) {
                    $adv = $advMap[$row->receipt_voucher_advance_id] ?? null;
                    $newAdvId = $adv->id ?? null;
                    if ($adv && abs((float) $adv->net_amount - ($advOldNet[$row->receipt_voucher_advance_id] ?? 0)) <= self::EPS) {
                        // Same amount: only move the link to the recreated advance
                        DB::table('delivery_order_receipt_voucher')->where('id', $row->id)->update(['receipt_voucher_advance_id' => $newAdvId]);
                        continue;
                    }
                    $newTotal = $adv ? $this->advanceLeftForDo($adv, $rvId, $doId) : 0.0;
                } else {
                    if (abs((float) ($newSoLinked[$soId] ?? 0) - (float) ($oldSoLinked[$soId] ?? 0)) <= self::EPS) {
                        continue; // RV amount on this SO didn't change
                    }
                    // The SO's free advance this DO may use, minus its other RV lines
                    $otherOnDo = (float) DB::table('delivery_order_receipt_voucher')
                        ->where('delivery_order_id', $doId)
                        ->whereNull('receipt_voucher_advance_id')
                        ->where('receipt_voucher_id', '!=', $rvId)
                        ->sum(DB::raw('amount + withhold_amount'));
                    $pool = $soId ? $this->freeAdvance($soId, ['do' => $doId, 'pending_rvs' => true]) - $otherOnDo : 0;
                    $newTotal = $soId ? min($this->rvAvailableForDo($rvId, $soId, $doId), max(0, $pool)) : 0.0;
                }
                $newTotal = round(max(0, $newTotal), 2);
                $newWithhold = round(min((float) $row->withhold_amount, $newTotal), 2);

                if ($newTotal <= self::EPS) {
                    DB::table('delivery_order_receipt_voucher')->where('id', $row->id)->delete();
                } else {
                    DB::table('delivery_order_receipt_voucher')->where('id', $row->id)->update([
                        'amount' => $newTotal - $newWithhold,
                        'withhold_amount' => $newWithhold,
                        'receipt_voucher_advance_id' => $row->receipt_voucher_advance_id ? $newAdvId : null,
                        'updated_at' => now(),
                    ]);
                }

                $deltaAdvance += $newTotal - $oldTotal;
                $deltaWithhold += $newWithhold - (float) $row->withhold_amount;
            }

            if (abs($deltaAdvance) > self::EPS || abs($deltaWithhold) > self::EPS) {
                $do = DB::table('delivery_order')->where('id', $doId)->first(['advance_amount', 'withhold_amount', 'withhold_for_rv_id']);
                $update = [
                    'advance_amount' => round(max(0, (float) $do->advance_amount + $deltaAdvance), 2),
                    'withhold_amount' => round(max(0, (float) $do->withhold_amount + $deltaWithhold), 2),
                    'updated_at' => now(),
                ];
                // Withhold was on this RV and nothing of it is left: move it to the next RV still carrying withhold
                if ((int) $do->withhold_for_rv_id === $rvId && !DB::table('delivery_order_receipt_voucher')
                        ->where('delivery_order_id', $doId)->where('receipt_voucher_id', $rvId)->where('withhold_amount', '>', 0)->exists()) {
                    $update['withhold_for_rv_id'] = DB::table('delivery_order_receipt_voucher')
                        ->where('delivery_order_id', $doId)
                        ->whereNull('receipt_voucher_advance_id')
                        ->where('withhold_amount', '>', 0)
                        ->orderBy('id')
                        ->value('receipt_voucher_id');
                }
                DB::table('delivery_order')->where('id', $doId)->update($update);
                $changed[] = $doRows->first()->reference_no;
            }
        }

        return $changed;
    }

    /** What an RV advance can still give a DO: its net amount minus other DOs (not rejected) and JV use of the RV. */
    private function advanceLeftForDo($adv, int $rvId, $doId): float
    {
        $otherDos = (float) DB::table('delivery_order_receipt_voucher as dorv')
            ->join('delivery_order as d', 'd.id', '=', 'dorv.delivery_order_id')
            ->where('dorv.receipt_voucher_advance_id', $adv->id)
            ->where('dorv.delivery_order_id', '!=', $doId)
            ->where('d.am_approval_status', '!=', 'rejected')
            ->sum(DB::raw('dorv.amount + dorv.withhold_amount'));
        $jv = (float) DB::table('journal_voucher_details as jd')
            ->join('journal_vouchers as j', 'j.id', '=', 'jd.journal_voucher_id')
            ->whereNull('j.deleted_at')
            ->whereNull('jd.deleted_at')
            ->where('j.am_approval_status', '!=', 'rejected')
            ->where('jd.receipt_voucher_id', $rvId)
            ->sum('jd.debit_amount');

        return max(0, (float) $adv->net_amount - $otherDos - $jv);
    }

    /** Receipt vouchers on this DO (directly or through an advance) that are not approved yet. */
    public function unapprovedRvsOnDo($doId): array
    {
        return DB::table('delivery_order_receipt_voucher as dorv')
            ->leftJoin('receipt_voucher_advances as adv', 'adv.id', '=', 'dorv.receipt_voucher_advance_id')
            ->join('receipt_vouchers as rv', 'rv.id', '=', DB::raw('COALESCE(dorv.receipt_voucher_id, adv.receipt_voucher_id)'))
            ->whereNull('rv.deleted_at')
            ->where('dorv.delivery_order_id', $doId)
            ->where('rv.am_approval_status', '!=', 'approved')
            ->distinct()
            ->pluck('rv.am_approval_status', 'rv.unique_no')
            ->all();
    }

    /**
     * A DO takes its advance only when it is approved. By then the RV money it picked may already be used by
     * another DO, a JV or a DPV, so check it again before approval.
     */
    public function doApprovalError($doId): ?string
    {
        $do = DB::table('delivery_order')->where('id', $doId)->first(['id', 'so_id', 'reference_no', 'am_approval_status', 'do_status']);
        if (!$do || !$do->so_id || $do->am_approval_status === 'approved' || $do->do_status === 'closed') {
            return null;
        }

        // A DO may be created on pending RVs, but it is approved only after all its RVs are approved
        $unapproved = collect($this->unapprovedRvsOnDo($doId));
        if ($unapproved->isNotEmpty()) {
            // A rejected RV can't be approved any more: the DO needs another (approved) RV instead
            $rejected = $unapproved->filter(fn ($status) => strtolower((string) $status) === 'rejected')->keys();
            if ($rejected->isNotEmpty()) {
                return "The selected Receipt Voucher(s) " . $rejected->implode(', ') . " of Delivery Order {$do->reference_no} has been rejected. "
                    . 'Please add an approved Receipt Voucher to this Delivery Order to approve it.';
            }

            $list = $unapproved->map(fn ($status, $no) => "{$no} (" . ucfirst($status) . ')')->implode(', ');

            return "Delivery Order {$do->reference_no} can not be approved yet. Please approve its Receipt Voucher(s) first: {$list}.";
        }

        $soId = (int) $do->so_id;
        $s = $this->summary($soId);
        $row = $s['dos'][$doId] ?? null;
        if (!$row || $row['released']) {
            return null;
        }

        $rvRows = DB::table('delivery_order_receipt_voucher as dorv')
            ->join('receipt_vouchers as rv', 'rv.id', '=', 'dorv.receipt_voucher_id')
            ->whereNull('rv.deleted_at')
            ->where('rv.am_approval_status', 'approved')
            ->where('dorv.delivery_order_id', $doId)
            ->groupBy('rv.id', 'rv.unique_no')
            ->select('rv.id', 'rv.unique_no', DB::raw('SUM(dorv.amount) as amount'))
            ->get();
        $ledger = $this->rvLedger($soId);

        $needFree = 0.0;
        foreach ($rvRows as $rv) {
            if (!isset($ledger[$rv->id])) {
                continue;
            }
            $need = (float) $rv->amount;
            $available = (float) $ledger[$rv->id]['available'];
            if ($need > $available + self::EPS) {
                return "Delivery Order {$do->reference_no} can not be approved: it takes " . number_format($need, 2)
                    . " from Receipt Voucher {$rv->unique_no}, but that RV has only " . number_format($available, 2)
                    . ' left now (used by another DO, JV or DPV). Please edit the DO and select the receipt vouchers again.';
            }
            $needFree += $need;
        }
        $needFree += max(0, $row['attached'] - $row['withholdIncluded'] - (float) $rvRows->sum('amount'));

        if ($needFree > $s['free'] + self::EPS) {
            return "Delivery Order {$do->reference_no} can not be approved: its advance (" . number_format($needFree, 2)
                . ") is more than the free advance left on Sales Order {$this->soRef($soId)} (" . number_format($s['free'], 2)
                . '). Please edit the DO and select the receipt vouchers again.';
        }

        return null;
    }

    /** Room for more advance on the SO. A debit lowers both order value and money, so it doesn't change this. */
    public function soCreditCapacity(int $soId, $excludeJvId = null): float
    {
        $value = (float) DB::table('sales_order_data')->where('sale_order_id', $soId)->sum(DB::raw('qty * rate'));
        $received = $this->summary($soId, ['jv' => $excludeJvId, 'pending_credits' => true])['received'];

        return round(max(0, $value - $received), 2);
    }

    /** Amount that has left the SO through JV/DPV, which takes the same value off the SO's quantity. */
    public function soAdjustedAmount(int $soId): float
    {
        $s = $this->summary($soId);

        return $s['refunded'] + $s['jv_debits'];
    }

    /**
     * Advance missing behind an open DO when more money left the SO than was free.
     * Newest DO loses first since older DOs are the ones already moving.
     */
    public function doMoneyShortfall($doId): float
    {
        $soId = (int) DB::table('delivery_order')->where('id', $doId)->value('so_id');
        if (!$soId) {
            return 0.0;
        }
        if (!$this->soHasOutflow($soId)) {
            return 0.0;
        }

        // Only money that has really gone counts: an unapproved JV must not stop a truck
        $s = $this->summary($soId, ['approved_only' => true]);
        $open = array_filter($s['dos'], fn ($row) => $row['consuming']);
        $missing = array_sum(array_column($open, 'attachedRemaining')) - $s['net'];
        if ($missing <= self::EPS) {
            return 0.0;
        }

        krsort($open);
        foreach ($open as $id => $row) {
            $take = min($row['attachedRemaining'], $missing);
            if ($id == $doId) {
                return round($take, 2);
            }
            $missing -= $take;
        }

        return 0.0;
    }

    /**
     * Debit lines of one JV against the shared balances. All lines of the JV are checked together,
     * so one free amount can't be taken once through the SO and again through its RV.
     *
     * @param array<int, array> $lines  keys: debit_amount, sales_order_id, delivery_order_id, receipt_voucher_id, reference_jv_id, reference_jv_detail_id
     */
    public function validateJvDebits(array $lines, $excludeJvId = null): ?string
    {
        $x = ['jv' => $excludeJvId];
        $soDebit = [];
        $doDebit = [];
        $rvDebit = [];

        foreach ($lines as $line) {
            $debit = (float) ($line['debit_amount'] ?? 0);
            if ($debit <= 0) {
                continue;
            }
            if (!empty($line['delivery_order_id'])) {
                $doDebit[$line['delivery_order_id']] = ($doDebit[$line['delivery_order_id']] ?? 0) + $debit;
            } elseif (!empty($line['receipt_voucher_id'])) {
                $rvDebit[$line['receipt_voucher_id']] = ($rvDebit[$line['receipt_voucher_id']] ?? 0) + $debit;
            } elseif (!empty($line['sales_order_id'])) {
                $soDebit[$line['sales_order_id']] = ($soDebit[$line['sales_order_id']] ?? 0) + $debit;
            } elseif (!empty($line['reference_jv_id']) || !empty($line['reference_jv_detail_id'])) {
                // A JV credit tied to an order is that order's advance
                $ref = $this->referencedCreditLine($line);
                if ($ref && $ref->delivery_order_id) {
                    $doDebit[$ref->delivery_order_id] = ($doDebit[$ref->delivery_order_id] ?? 0) + $debit;
                } elseif ($ref && $ref->sales_order_id) {
                    $soDebit[$ref->sales_order_id] = ($soDebit[$ref->sales_order_id] ?? 0) + $debit;
                }
            }
        }

        $freeDraw = [];
        $totalDraw = [];

        foreach ($soDebit as $soId => $amount) {
            $free = $this->freeAdvance((int) $soId, $x);
            if ($amount > $free + self::EPS) {
                return 'The entered amount (' . number_format($amount, 2) . ") for Sales Order {$this->soRef($soId)} exceeds its free advance balance of " . number_format($free, 2) . '.';
            }
            $freeDraw[$soId] = ($freeDraw[$soId] ?? 0) + $amount;
            $totalDraw[$soId] = ($totalDraw[$soId] ?? 0) + $amount;
        }

        foreach ($doDebit as $doId => $amount) {
            $do = DB::table('delivery_order')->where('id', $doId)->first(['id', 'so_id', 'reference_no']);
            if (!$do) {
                continue;
            }
            $released = $this->isDoReleased($doId);
            // A DO's money can only be adjusted once the DO (or its SO) is closed, same as a DPV payment
            if (!$released) {
                return "Adjustment cannot be made for Delivery Order ({$do->reference_no}) because it is open. Please close the DO first (or close its Sale Order).";
            }
            // A closed / unapproved DO only gives back its RV money, so an RV line on that RV in this JV shares it
            $available = $this->doJvAvailable($doId, $x, $rvDebit);
            if ($amount > $available + self::EPS) {
                return 'The entered amount (' . number_format($amount, 2) . ") for Delivery Order {$do->reference_no} exceeds its remaining advance balance of " . number_format($available, 2) . '.';
            }
            if ($do->so_id) {
                if ($released) {
                    $freeDraw[$do->so_id] = ($freeDraw[$do->so_id] ?? 0) + $amount;
                }
                $totalDraw[$do->so_id] = ($totalDraw[$do->so_id] ?? 0) + $amount;
            }
        }

        foreach ($rvDebit as $rvId => $amount) {
            $available = $this->rvRemaining($rvId, $x);
            if ($amount > $available + self::EPS) {
                $rvNo = DB::table('receipt_vouchers')->where('id', $rvId)->value('unique_no');

                return 'The entered amount (' . number_format($amount, 2) . ") for Receipt Voucher {$rvNo} exceeds its remaining balance of " . number_format($available, 2) . '.';
            }
            $items = DB::table('receipt_voucher_items')
                ->where('receipt_voucher_id', $rvId)
                ->whereIn('reference_type', ['sale_order', 'sales_invoice'])
                ->get(['reference_type', 'reference_id', 'net_amount']);
            $base = (float) $items->sum('net_amount');
            foreach ($items->where('reference_type', 'sale_order')->groupBy('reference_id') as $soId => $soItems) {
                // A part of the RV that belongs to another order isn't drawn from this one
                $share = max(0, $amount - max(0, $base - (float) $soItems->sum('net_amount')));
                $freeDraw[$soId] = ($freeDraw[$soId] ?? 0) + $share;
                $totalDraw[$soId] = ($totalDraw[$soId] ?? 0) + $share;
            }
        }

        foreach ($freeDraw as $soId => $amount) {
            $free = $this->freeAdvance((int) $soId, $x);
            if ($amount > $free + self::EPS) {
                return 'The combined amount (' . number_format($amount, 2) . ") entered against Sales Order {$this->soRef($soId)} and its Receipt Voucher(s) exceeds the free advance balance of " . number_format($free, 2) . '.';
            }
        }

        foreach ($totalDraw as $soId => $amount) {
            $net = $this->netAdvance((int) $soId, $x);
            if ($amount > $net + self::EPS) {
                return 'The total amount (' . number_format($amount, 2) . ") entered against Sales Order {$this->soRef($soId)}, its Delivery Order(s) and Receipt Voucher(s) exceeds the net advance balance of " . number_format($net, 2) . '.';
            }
        }

        return null;
    }

    /**
     * Which RVs count as money in. Normally only approved ones. With pending_rvs (DO create/edit only)
     * pending RVs count too, so a DO can be made on them; it can't be approved until they are (doApprovalError).
     */
    private function whereRvCounts($q, array $x): void
    {
        if (!empty($x['pending_rvs'])) {
            $q->whereNotIn('rv.am_approval_status', ['rejected']);
        } else {
            $q->where('rv.am_approval_status', 'approved');
        }
    }

    /** @return array<int, float> receipt_voucher_id => net amount linked to this SO, oldest RV first */
    private function rvLinksForSo(int $soId, array $x = []): array
    {
        return DB::table('receipt_voucher_items as i')
            ->join('receipt_vouchers as rv', 'rv.id', '=', 'i.receipt_voucher_id')
            ->whereNull('rv.deleted_at')
            ->where(fn ($q) => $this->whereRvCounts($q, $x))
            ->where('i.reference_type', 'sale_order')
            ->where('i.reference_id', $soId)
            ->groupBy('rv.id', 'rv.created_at')
            ->orderBy('rv.created_at')
            ->orderBy('rv.id')
            ->select('rv.id', DB::raw('SUM(i.net_amount) as linked'))
            ->get()
            ->mapWithKeys(fn ($r) => [$r->id => (float) $r->linked])
            ->all();
    }

    /** @return array<int, float> receipt_voucher_id => part of the RV's own JV debits that falls on this SO */
    private function rvLevelDebitAttributed(array $rvLinks, array $x): array
    {
        $result = [];
        foreach ($rvLinks as $rvId => $linked) {
            $debit = $this->rvDebitOnOrders($rvId, $x);
            if ($debit <= 0) {
                continue;
            }
            $allSoLinked = (float) DB::table('receipt_voucher_items')
                ->where('receipt_voucher_id', $rvId)
                ->where('reference_type', 'sale_order')
                ->sum('net_amount');
            $share = max(0, $debit - max(0, $allSoLinked - $linked));
            if ($share > 0) {
                $result[$rvId] = $share;
            }
        }

        return $result;
    }

    /** The RV's JV debits that came out of money linked to orders, leaving out older debits of its excess part. */
    private function rvDebitOnOrders($rvId, array $x): float
    {
        $older = (float) $this->rvLevelDebitQuery($rvId, $x)->where('j.created_at', '<', self::RV_LINE_EXCESS_CUTOFF)->sum('d.debit_amount');
        $newer = (float) $this->rvLevelDebitQuery($rvId, $x)->where('j.created_at', '>=', self::RV_LINE_EXCESS_CUTOFF)->sum('d.debit_amount');
        if ($older <= 0) {
            return $newer;
        }

        $total = (float) DB::table('receipt_vouchers')->where('id', $rvId)->value('total_amount');
        $linked = (float) DB::table('receipt_voucher_items')->where('receipt_voucher_id', $rvId)->where('reference_type', 'sale_order')->sum('net_amount');

        return max(0, $older - max(0, $total - $linked)) + $newer;
    }

    private function soHasOutflow(int $soId): bool
    {
        $doIds = DB::table('delivery_order')->where('so_id', $soId)->pluck('id')->all();
        $rvIds = array_keys($this->rvLinksForSo($soId));

        return $this->jvLines([])
            ->where('d.debit_amount', '>', 0)
            ->where(function ($q) use ($soId, $doIds, $rvIds) {
                $this->whereOrder($q, $soId, $doIds);
                if (!empty($rvIds)) {
                    $q->orWhereIn('d.receipt_voucher_id', $rvIds);
                }
            })
            ->exists()
            || $this->dpvLines([])->where(fn ($q) => $this->whereOrder($q, $soId, $doIds))->exists()
            || $this->jvLines([])->where('d.credit_amount', '>', 0)->where(fn ($q) => $this->whereOrder($q, $soId, $doIds))->exists();
    }

    private function rvLevelDebitQuery($rvId, array $x)
    {
        return $this->jvLines($x)
            ->where('d.debit_amount', '>', 0)
            ->where('d.receipt_voucher_id', $rvId)
            ->whereNull('d.sales_order_id')
            ->whereNull('d.delivery_order_id');
    }

    /** Debits and refunds on the SO that name neither an RV nor a DO (plus those of a DO left out of the calculation). */
    private function soLevelOutflow(int $soId, array $x): float
    {
        $total = (float) $this->jvLines($x)
            ->where('d.debit_amount', '>', 0)
            ->where('d.sales_order_id', $soId)
            ->whereNull('d.delivery_order_id')
            ->whereNull('d.receipt_voucher_id')
            ->sum('d.debit_amount');

        $total += (float) $this->dpvLines($x)
            ->where('d.sales_order_id', $soId)
            ->whereNull('d.delivery_order_id')
            ->sum(DB::raw($this->dpvAmountSql(false)));

        if (!empty($x['do'])) {
            $total += (float) $this->jvLines($x)->where('d.debit_amount', '>', 0)->where('d.delivery_order_id', $x['do'])->sum('d.debit_amount');
            $total += (float) $this->dpvLines($x)->where('d.delivery_order_id', $x['do'])->sum(DB::raw($this->dpvAmountSql(false)));
        }

        return $total;
    }

    /** @return array<int, float> delivery_order_id => value of goods dispatched */
    private function dispatchedValueByDo(array $doIds): array
    {
        if (empty($doIds)) {
            return [];
        }

        $result = array_fill_keys($doIds, 0.0);
        $doData = DB::table('delivery_order_data')->whereIn('delivery_order_id', $doIds)->get(['id', 'delivery_order_id', 'rate']);

        $dcQty = DB::table('delivery_challan_data as dcd')
            ->join('delivery_challans as dc', 'dc.id', '=', 'dcd.delivery_challan_id')
            ->where('dc.am_approval_status', '!=', 'rejected')
            ->whereIn('dcd.do_data_id', $doData->pluck('id')->all())
            ->groupBy('dcd.do_data_id')
            ->select('dcd.do_data_id', DB::raw('SUM(dcd.qty) as qty'))
            ->pluck('qty', 'do_data_id');

        foreach ($doData as $row) {
            $result[$row->delivery_order_id] += (float) ($dcQty[$row->id] ?? 0) * (float) $row->rate;
        }

        // Older challans only carry the qty on the pivot
        foreach ($doIds as $doId) {
            if ($result[$doId] > 0) {
                continue;
            }
            $pivotQty = (float) DB::table('delivery_challan_delivery_order as p')
                ->join('delivery_challans as dc', 'dc.id', '=', 'p.delivery_challan_id')
                ->where('dc.am_approval_status', '!=', 'rejected')
                ->where('p.delivery_order_id', $doId)
                ->sum('p.qty');
            if ($pivotQty > 0) {
                $result[$doId] = $pivotQty * (float) ($doData->firstWhere('delivery_order_id', $doId)->rate ?? 0);
            }
        }

        // A truck past Second Weighbridge goes even if its DO is closed, so its money is used
        foreach ($this->weighedQtyWithoutChallan($doIds) as $doId => $qty) {
            $result[$doId] += $qty * (float) ($doData->firstWhere('delivery_order_id', $doId)->rate ?? 0);
        }

        return $result;
    }

    /**
     * Qty weighed at Second Weighbridge whose truck has no pending/approved Delivery Challan yet.
     *
     * @return array<int, float> delivery_order_id => qty
     */
    public function weighedQtyWithoutChallan(array $doIds): array
    {
        if (empty($doIds)) {
            return [];
        }

        $noChallan = function ($q) {
            $q->select(DB::raw(1))
                ->from('delivery_challan_data as x')
                ->join('delivery_challans as c', 'c.id', '=', 'x.delivery_challan_id')
                ->whereColumn('x.ticket_id', 's.loading_program_item_id')
                ->where('c.am_approval_status', '!=', 'rejected');
        };

        $result = DB::table('sales_second_weighbridge_items as i')
            ->join('sales_second_weighbridges as w', 'w.id', '=', 'i.second_weighbridge_id')
            ->join('loading_slips as s', 's.id', '=', 'w.loading_slip_id')
            ->whereIn('i.delivery_order_id', $doIds)
            ->whereNotExists($noChallan)
            ->groupBy('i.delivery_order_id')
            ->select('i.delivery_order_id', DB::raw('SUM(i.net_weight) as qty'))
            ->pluck('qty', 'delivery_order_id')
            ->map(fn ($qty) => (float) $qty)
            ->all();

        // Older weighbridges have no DO split: the whole weight is on their own DO
        $unsplit = DB::table('sales_second_weighbridges as w')
            ->join('loading_slips as s', 's.id', '=', 'w.loading_slip_id')
            ->whereIn('w.delivery_order_id', $doIds)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('sales_second_weighbridge_items as i')->whereColumn('i.second_weighbridge_id', 'w.id');
            })
            ->whereNotExists($noChallan)
            ->groupBy('w.delivery_order_id')
            ->select('w.delivery_order_id', DB::raw('SUM(w.net_weight) as qty'))
            ->pluck('qty', 'delivery_order_id');

        foreach ($unsplit as $doId => $qty) {
            $result[$doId] = ($result[$doId] ?? 0) + (float) $qty;
        }

        return $result;
    }

    /**
     * When each DO last picked its RVs (DO edit deletes and re-inserts them). Null when the DO has no RV rows.
     *
     * @return array<int, string> delivery_order_id => datetime
     */
    private function doAttachTimes(array $doIds): array
    {
        if (empty($doIds)) {
            return [];
        }

        return DB::table('delivery_order_receipt_voucher')
            ->whereIn('delivery_order_id', $doIds)
            ->whereNotNull('created_at')
            ->groupBy('delivery_order_id')
            ->select('delivery_order_id', DB::raw('MIN(created_at) as at'))
            ->pluck('at', 'delivery_order_id')
            ->all();
    }

    /** Public form for one DO, used where DO adjustments are counted outside this service. */
    public function doAttachedAt($doId): ?string
    {
        return $this->doAttachTimes([$doId])[$doId] ?? null;
    }

    /** @return array<string, float> DO reference_no => JV credit consumed by that DO */
    private function settlementByDoRef(array $refs, array $x): array
    {
        if (empty($refs)) {
            return [];
        }

        return DB::table('settlement_adjustments')
            ->where('reference_type', 'journal_voucher')
            ->whereIn('voucher_no', $refs)
            ->when(!empty($x['jv']), fn ($q) => $q->where('reference_id', '!=', $x['jv']))
            ->groupBy('voucher_no')
            ->select('voucher_no', DB::raw('SUM(amount) as total'))
            ->pluck('total', 'voucher_no')
            ->all();
    }

    private function referencedCreditLine(array $line)
    {
        $query = DB::table('journal_voucher_details')->whereNull('deleted_at')->where('credit_amount', '>', 0);
        if (!empty($line['reference_jv_detail_id'])) {
            $query->where('id', $line['reference_jv_detail_id']);
        } else {
            $query->where('journal_voucher_id', $line['reference_jv_id']);
        }

        return $query->first(['sales_order_id', 'delivery_order_id']);
    }

    private function whereOrder($query, int $soId, array $doIds): void
    {
        $query->where('d.sales_order_id', $soId);
        if (!empty($doIds)) {
            $query->orWhereIn('d.delivery_order_id', $doIds);
        }
    }

    private function jvLines(array $x)
    {
        return DB::table('journal_voucher_details as d')
            ->join('journal_vouchers as j', 'j.id', '=', 'd.journal_voucher_id')
            ->whereNull('d.deleted_at')
            ->whereNull('j.deleted_at')
            ->where(fn ($q) => $q->whereNull('j.am_approval_status')->orWhere('j.am_approval_status', '!=', 'rejected'))
            ->when(!empty($x['approved_only']), fn ($q) => $q->where('j.am_approval_status', 'approved'))
            ->when(!empty($x['jv']), fn ($q) => $q->where('j.id', '!=', $x['jv']));
    }

    private function dpvLines(array $x)
    {
        return DB::table('payment_voucher_data as d')
            ->join('payment_vouchers as p', 'p.id', '=', 'd.payment_voucher_id')
            ->whereNull('d.deleted_at')
            ->whereNull('p.deleted_at')
            ->where(fn ($q) => $q->whereNull('p.am_approval_status')->orWhere('p.am_approval_status', '!=', 'rejected'))
            ->when(!empty($x['approved_only']), fn ($q) => $q->where('p.am_approval_status', 'approved'))
            ->when(!empty($x['pv']), fn ($q) => $q->where('p.id', '!=', $x['pv']))
            ->when(!empty($x['pv_no']), fn ($q) => $q->where('p.unique_no', '!=', $x['pv_no']));
    }

    private function dpvAmountSql(bool $sum = true): string
    {
        $amount = 'COALESCE(NULLIF(d.net_amount, 0), d.amount)';

        return $sum ? "SUM($amount)" : $amount;
    }

    private function soRef($soId): string
    {
        return DB::table('sales_orders')->where('id', $soId)->value('reference_no') ?: "SO #{$soId}";
    }
}
