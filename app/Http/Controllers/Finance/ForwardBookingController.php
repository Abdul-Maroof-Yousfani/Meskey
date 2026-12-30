<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Export\Bank;
use App\Models\Export\Currency;
use App\Models\Finance\ForwardBooking;
use App\Models\Finance\ForwardBookingRealization;
use Carbon\Carbon;
use App\Services\Finance\ForwardBookingLedgerService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ForwardBookingController extends Controller
{
    /** Booking Form page */
    public function index()
    {
        // Filter dropdowns: banks used in bookings, and every status.
        $banks = Bank::whereIn('id', ForwardBooking::forCurrentCompany()->select('bank_id'))
            ->orderBy('bank_name')
            ->get(['id', 'bank_name', 'branch']);
        $statuses = self::STATUSES;

        return view('management.finance.forward_booking.index', compact('banks', 'statuses'));
    }

    /** Status filter values => labels shown on the list. */
    private const STATUSES = [
        'open' => 'Open',
        'partially_realized' => 'Partially realized',
        'fully_realized' => 'Fully realized',
        'closed_out' => 'Closed out',
    ];

    /** Booking list loaded by AJAX with the filters of the page. */
    public function getList(Request $request)
    {
        $bookings = ForwardBooking::forCurrentCompany()
            ->withTotals()
            ->with(['bankAccount', 'closeOutPaymentVoucher:id,unique_no,pv_date'])
            ->when(self::dateRange($request->daterange), fn ($q, $range) => $q
                ->whereDate('booking_date', '>=', $range[0])
                ->whereDate('booking_date', '<=', $range[1]))
            // Day the booking was entered (created_at)
            ->when(self::dateRange($request->created_range), fn ($q, $range) => $q
                ->whereDate('created_at', '>=', $range[0])
                ->whereDate('created_at', '<=', $range[1]))
            // Option / expiry period that overlaps the chosen range.
            ->when(self::dateRange($request->daterange2), fn ($q, $range) => $q
                ->whereDate('option_date', '<=', $range[1])
                ->whereDate('expiry_date', '>=', $range[0]))
            ->when($request->filled('booking_no'), fn ($q) => $q->where('booking_no', 'like', '%' . trim($request->booking_no) . '%'))
            ->when($request->filled('bank_id') && $request->bank_id !== 'all', fn ($q) => $q->where('bank_id', $request->bank_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->where(fn ($s) => $s->where('booking_no', 'like', $term)
                    ->orWhere('contract_no', 'like', $term)
                    ->orWhereHas('bankAccount', fn ($b) => $b->where('bank_name', 'like', $term)->orWhere('branch', 'like', $term)));
            })
            ->orderByDesc('booking_date')
            ->orderByDesc('id')
            ->get();

        // Status and the amounts are worked out from the realizations, so they are filtered here.
        // Status is a multi select: status[]=open&status[]=closed_out (empty = all).
        $statuses = collect((array) $request->input('status', []))
            ->map(fn ($s) => self::STATUSES[$s] ?? null)
            ->filter()
            ->values()
            ->all();
        $numbers = [
            'amount' => fn ($b) => (float) $b->amount,
            'realized' => fn ($b) => $b->realization_pending,
            'received' => fn ($b) => $b->rv_total,
            'balance' => fn ($b) => $b->remaining,
            'rate' => fn ($b) => (float) $b->rate,
        ];

        $bookings = $bookings->filter(function ($booking) use ($request, $statuses, $numbers) {
            if ($statuses && !in_array($booking->status_label, $statuses, true)) {
                return false;
            }

            // Each number with its condition: = (exact), <, <=, >, >= or between (AmountFilter).
            foreach ($numbers as $field => $value) {
                if (!\App\Support\AmountFilter::matches($request, $field, $value($booking), $field === 'rate' ? 4 : 2)) {
                    return false;
                }
            }

            return true;
        })->values();

        // Summary cards count every matching booking; the table shows one page of them
        $all = $bookings;
        $bookings = self::paginate($all, $request);

        return view('management.finance.forward_booking.partials.booking-list', compact('bookings', 'all'));
    }

    /**
     * One page of an already filtered collection (the lists filter worked-out amounts in PHP).
     * all=1 gives every row on one page, for the Excel export.
     */
    public static function paginate(Collection $items, Request $request): LengthAwarePaginator
    {
        $total = $items->count();
        $perPage = $request->boolean('all') ? max($total, 1) : max((int) $request->input('per_page', 25), 1);
        $lastPage = max((int) ceil($total / $perPage), 1);
        $page = min(max((int) $request->input('page', 1), 1), $lastPage);

        return new LengthAwarePaginator($items->forPage($page, $perPage)->values(), $total, $perPage, $page, ['path' => $request->url()]);
    }

    /** "11/15/2026 - 12/15/2026" (or one date) => [start, end] as Y-m-d, or null. */
    public static function dateRange(?string $value): ?array
    {
        $parts = array_filter(array_map('trim', explode(' - ', (string) $value)));
        if (!$parts) {
            return null;
        }

        try {
            return [
                Carbon::parse(reset($parts))->format('Y-m-d'),
                Carbon::parse(end($parts))->format('Y-m-d'),
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    /** Date-wise booking no. like RV/PV: FB-m-d-Y-000001 */
    public function generateBookingNo(Request $request)
    {
        $request->validate(['booking_date' => ['nullable', 'date']]);

        return response()->json([
            'success' => true,
            'booking_no' => $this->nextBookingNo($request->booking_date),
        ]);
    }

    public function modal($mode, $id = null)
    {
        $booking = $mode === 'edit'
            ? ForwardBooking::forCurrentCompany()->withTotals()->findOrFail($id)
            : new ForwardBooking(['booking_date' => now()]);

        abort_if($booking->is_closed_out, 403, 'A closed out booking cannot be edited.');

        return view('management.finance.forward_booking.partials.booking-form', [
            'mode' => $mode,
            'booking' => $booking,
            'currencies' => self::currencies(),
            'banks' => self::banks(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            ForwardBooking::create($data + [
                'company_id' => getCurrentCompany()?->id,
                // Generated again on save so two users cannot get the same number.
                'booking_no' => $this->nextBookingNo($data['booking_date']),
                'status' => ForwardBooking::STATUS_OPEN,
                'created_by' => auth()->user()?->id,
            ]);
        });

        return response()->json([
            'success' => 'Forward booking created successfully.',
            'redirect' => route('forward-booking.index'),
        ]);
    }

    public function update(Request $request, $id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->findOrFail($id);
        $data = $this->validated($request, $booking);

        $booking->update($data + ['updated_by' => auth()->user()?->id]);

        return response()->json([
            'success' => 'Forward booking updated successfully.',
            'redirect' => route('forward-booking.index'),
        ]);
    }

    /** Only the master user (super-admin) may delete a booking. */
    public static function canDelete(): bool
    {
        return auth()->user()?->user_type === 'super-admin';
    }

    /** Realizations that have a line of this booking (deleted ones too, so nothing is left behind). */
    private function bookingRealizations(ForwardBooking $booking)
    {
        return ForwardBookingRealization::withTrashed()
            ->whereHas('lines', fn ($q) => $q->where('forward_booking_id', $booking->id))
            ->with(['lines.booking:id,booking_no', 'eforms', 'adjustments'])
            ->orderBy('realization_date')
            ->get();
    }

    /** What deleting this booking removes with it: shown in the confirm popup. */
    public function deleteInfo($id)
    {
        abort_unless(self::canDelete(), 403, 'Only the master user can delete a forward booking.');
        $booking = ForwardBooking::forCurrentCompany()->with('closeOutPaymentVoucher:id,unique_no')->findOrFail($id);

        $realizations = $this->bookingRealizations($booking)->map(fn ($r) => [
            'id' => $r->id,
            'date' => $r->realization_date?->format('d-M-Y'),
            'currency' => $r->currency,
            'amount' => round((float) $r->lines->where('forward_booking_id', $booking->id)->sum('amount'), 2),
            'deleted' => (bool) $r->deleted_at,
            // Other bookings converted in the same realization lose their lines too
            'other_bookings' => $r->lines->where('forward_booking_id', '!=', $booking->id)
                ->map(fn ($l) => $l->booking?->booking_no ?? 'Spot')->unique()->values(),
            'eforms' => $r->eforms->count(),
            'adjustments' => $r->adjustments->count(),
        ])->values();

        return response()->json([
            'booking_no' => $booking->booking_no,
            'closed_out' => $booking->is_closed_out,
            'voucher' => $booking->close_out_voucher_posted_at ? ($booking->closeOutPaymentVoucher?->unique_no ?? 'posted') : null,
            'realizations' => $realizations,
            'has_data' => $realizations->isNotEmpty() || $booking->is_closed_out,
        ]);
    }

    /**
     * Deletes the booking for good, with everything made from it: the close out payment voucher and its
     * ledger entries, and every realization that has a line of it (all its lines, E-Forms and adjustments).
     */
    public function destroy($id)
    {
        abort_unless(self::canDelete(), 403, 'Only the master user can delete a forward booking.');
        $booking = ForwardBooking::forCurrentCompany()->findOrFail($id);

        $removed = DB::transaction(function () use ($booking) {
            if ($booking->close_out_voucher_posted_at || $booking->close_out_payment_voucher_id) {
                app(ForwardBookingLedgerService::class)->reverseCloseOut($booking);
            }

            $realizations = $this->bookingRealizations($booking);
            foreach ($realizations as $realization) {
                $realization->lines()->delete();
                $realization->adjustments()->delete();
                $realization->eforms()->delete();
                $realization->forceDelete();
            }

            $booking->forceDelete();

            return $realizations->count();
        });

        return response()->json([
            'success' => true,
            'message' => 'Forward booking ' . $booking->booking_no . ' deleted'
                . ($removed ? ' with ' . $removed . ' realization' . ($removed > 1 ? 's' : '') : '') . '.',
        ]);
    }

    /** Letter to the bank confirming the forward cover obtained. ?embed=1 hides its print bar (preview inside the view modal). */
    public function letter(Request $request, $id)
    {
        $booking = ForwardBooking::forCurrentCompany()->with('bankAccount')->findOrFail($id);

        return view('management.finance.forward_booking.booking-letter', [
            'booking' => $booking,
            'company' => getCurrentCompany(),
            'embed' => $request->boolean('embed'),
        ]);
    }

    /** View modal: booking details, its realizations and the booking letter with print. */
    public function show($id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->with(['bankAccount', 'createdBy', 'closeOutPaymentVoucher:id,unique_no,pv_date'])->findOrFail($id);

        $lines = $booking->realizationLines()
            ->whereHas('realization')
            ->with(['realization.eforms', 'formE:id,form_e_no', 'paymentIntimation:id,customer_id', 'paymentIntimation.customer:id,name'])
            ->get()
            ->sortBy(fn ($line) => [$line->realization->realization_date, $line->id]);

        return view('management.finance.forward_booking.partials.booking-view', compact('booking', 'lines'));
    }

    /** Close out voucher of a closed out booking: a Direct Payment Voucher whose entries are posted under its PV number. */
    public function closeOutVoucherModal($id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->with('bankAccount')->findOrFail($id);
        abort_unless($booking->is_closed_out, 404);

        $postedBy = $booking->close_out_voucher_posted_by ? \App\Models\User::find($booking->close_out_voucher_posted_by)?->name : null;
        $paymentVoucher = $booking->close_out_payment_voucher_id ? \App\Models\PaymentVoucher::find($booking->close_out_payment_voucher_id) : null;

        return view('management.finance.forward_booking.partials.close-out-voucher', compact('booking', 'postedBy', 'paymentVoucher'));
    }

    /** Creates the close out Direct Payment Voucher (scenario: total / difference) and posts it to the ledger, once. */
    public function postCloseOutVoucher(Request $request, $id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->with('bankAccount')->findOrFail($id);
        $request->validate([
            'scenario' => ['required', 'in:' . implode(',', array_keys(ForwardBookingLedgerService::SCENARIOS))],
            'pv_date' => ['required', 'date'],
            'cheque_no' => ['nullable', 'string', 'max:255'],
            'cheque_date' => ['nullable', 'date'],
        ], [], ['pv_date' => 'voucher date', 'cheque_no' => 'cheque no', 'cheque_date' => 'cheque date']);

        $voucher = app(ForwardBookingLedgerService::class)->postCloseOut($booking, $request->scenario, $request->only('pv_date', 'cheque_no', 'cheque_date'));

        return response()->json([
            'success' => true,
            'message' => 'Payment voucher ' . $voucher->unique_no . ' created and posted to the ledger.',
        ]);
    }

    /** Removes the close out voucher's ledger entries and its payment voucher, so it can be posted again. */
    public function reverseCloseOutVoucher($id)
    {
        $booking = ForwardBooking::forCurrentCompany()->findOrFail($id);
        abort_unless($booking->close_out_voucher_posted_at, 422, 'The close out voucher of this booking is not posted.');

        app(ForwardBookingLedgerService::class)->reverseCloseOut($booking);

        return response()->json(['success' => true, 'message' => 'Close out voucher reversed: its payment voucher and ledger entries are removed.']);
    }

    public function closeOutModal($id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->with('bankAccount')->findOrFail($id);
        abort_unless($booking->can_close_out, 404);

        return view('management.finance.forward_booking.partials.close-out-form', compact('booking'));
    }

    /** Closes the unrealized balance at the spot rate; profit/loss = (forward rate - spot) x balance. */
    public function closeOut(Request $request, $id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->findOrFail($id);

        if (!$booking->can_close_out) {
            throw ValidationException::withMessages(['spot_rate' => 'Only a booking whose expiry date is today or has passed, with a remaining balance, can be closed out.']);
        }

        $validated = $request->validate([
            'spot_rate' => ['required', 'numeric', 'gt:0'],
            'close_out_date' => ['required', 'date', 'after_or_equal:' . $booking->booking_date->format('Y-m-d')],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $closeOutAmount = $booking->remaining;

        $booking->update([
            'status' => ForwardBooking::STATUS_CLOSED_OUT,
            'close_out_date' => $validated['close_out_date'],
            'close_out_spot_rate' => $validated['spot_rate'],
            'close_out_amount' => $closeOutAmount,
            'close_out_profit_loss' => round(((float) $booking->rate - (float) $validated['spot_rate']) * $closeOutAmount, 2),
            'close_out_remarks' => $validated['remarks'] ?? null,
            'closed_out_by' => auth()->user()?->id,
        ]);

        return response()->json([
            'success' => 'Booking closed out successfully.',
            'redirect' => route('forward-booking.index'),
        ]);
    }

    /** Close out letter: only of a saved close out, with its saved values (nothing is printed before saving). */
    public function closeOutLetter($id)
    {
        $booking = ForwardBooking::forCurrentCompany()->withTotals()->with('bankAccount')->findOrFail($id);
        abort_unless($booking->is_closed_out, 404);

        $spotRate = (float) $booking->close_out_spot_rate;
        $closeOutAmount = (float) $booking->close_out_amount;
        $closeOutDate = $booking->close_out_date;
        $remarks = $booking->close_out_remarks;

        return view('management.finance.forward_booking.close-out-letter', [
            'booking' => $booking,
            'company' => getCurrentCompany(),
            'spotRate' => $spotRate,
            'closeOutAmount' => $closeOutAmount,
            'profitLoss' => round(((float) $booking->rate - $spotRate) * $closeOutAmount, 2),
            'closeOutDate' => $closeOutDate,
            'remarks' => $remarks,
        ]);
    }

    public static function currencies()
    {
        return Currency::query()
            ->where('status', 'active')
            ->when(getCurrentCompany(), fn ($q, $company) => $q->where('company_id', $company->id))
            ->orderBy('currency_name')
            ->get(['id', 'currency_name', 'currency_code', 'rate']);
    }

    public static function banks()
    {
        return Bank::query()
            ->where('status', 'active')
            ->when(getCurrentCompany(), fn ($q, $company) => $q->where('company_id', $company->id))
            ->orderBy('bank_name')
            ->get(['id', 'bank_name', 'branch', 'account_title', 'account_no', 'bank_address']);
    }

    private function nextBookingNo($date = null): string
    {
        $prefix = 'FB-' . Carbon::parse($date ?: 'today')->format('m-d-Y') . '-';

        return generateUniqueNumberByDate('forward_bookings', $prefix, getCurrentCompany()?->id, 'booking_no');
    }

    private function validated(Request $request, ?ForwardBooking $booking = null): array
    {
        $currencyCodes = self::currencies()->map(fn ($c) => $c->currency_code ?: $c->currency_name)->all();
        $bankIds = self::banks()->pluck('id')->all();

        $data = $request->validate([
            'contract_no' => ['nullable', 'string', 'max:100'],
            'bank_id' => ['required', Rule::in($bankIds)],
            'booking_date' => ['required', 'date'],
            'currency' => ['required', Rule::in($booking ? array_merge($currencyCodes, [$booking->currency]) : $currencyCodes)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'option_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after_or_equal:option_date'],
            'rate' => ['required', 'numeric', 'gt:0'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ], [
            'bank_id.in' => 'Select an active bank from the bank master.',
            'currency.in' => 'Select an active currency.',
        ]);

        if ($booking) {
            if ($booking->is_closed_out) {
                throw ValidationException::withMessages(['amount' => 'A closed out booking cannot be edited.']);
            }

            if ($booking->realization_count > 0) {
                $errors = [];

                if ($data['currency'] !== $booking->currency) {
                    $errors['currency'] = 'Currency cannot be changed after realizations are recorded.';
                }
                if ((float) $data['amount'] < $booking->realized) {
                    $errors['amount'] = 'Amount cannot be less than the realized amount (' . number_format($booking->realized, 2) . ').';
                }

                $firstRealization = $booking->realizationLines()
                    ->join('forward_booking_realizations as r', 'r.id', '=', 'forward_booking_realization_lines.forward_booking_realization_id')
                    ->min('r.realization_date');
                if ($firstRealization && $data['booking_date'] > $firstRealization) {
                    $errors['booking_date'] = 'Booking date cannot be after its first realization (' . Carbon::parse($firstRealization)->format('d-M-Y') . ').';
                }

                if ($errors) {
                    throw ValidationException::withMessages($errors);
                }
            }
        }

        return $data;
    }
}
