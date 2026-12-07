@php
    $pv = $productionVoucher;
    $n2 = fn($v) => $v === null || $v === '' ? '' : number_format((float) $v, 2);
    $n0 = fn($v) => $v === null || $v === '' ? '' : number_format((float) $v, 0);
    $tm = fn($t) => $t ? \Carbon\Carbon::parse($t)->format('h:i A') : '-';
    $hm = function ($hours) {
        $mins = (int) round(((float) $hours) * 60);
        return intdiv($mins, 60) . ':' . str_pad($mins % 60, 2, '0', STR_PAD_LEFT);
    };
    // Hours between two times (handles passing midnight)
    $span = function ($from, $to) {
        if (!$from || !$to)
            return 0;
        $a = \Carbon\Carbon::parse($from);
        $b = \Carbon\Carbon::parse($to);
        if ($b->lt($a))
            $b->addDay();
        return $a->diffInMinutes($b) / 60;
    };

    // Job orders
    $jobOrders = $pv->jobOrders && $pv->jobOrders->count() ? $pv->jobOrders : collect($pv->jobOrder ? [$pv->jobOrder] : []);
    $firstJo = $jobOrders->first();

    // Inputs (raw material)
    $inputs = $pv->inputs ?? collect();
    $totalInput = (float) $inputs->sum('qty');
    if ($totalInput <= 0)
        $totalInput = (float) $pv->net_total_input;
    $rmRows = max(3, (int) ceil($inputs->count() / 2));
    $rmLeft = $inputs->values()->slice(0, $rmRows)->values();
    $rmRight = $inputs->values()->slice($rmRows)->values();

    // Outputs grouped like the sheet: head product, by products, others
    $outputs = $pv->outputs ?? collect();
    $groups = collect([
        'head_product' => ['label' => 'Head Product', 'rows' => $outputs->where('cost_type', 'head_product')->values()],
        'by_product' => ['label' => 'By Product', 'rows' => $outputs->where('cost_type', 'by_product')->values()],
        'other' => ['label' => 'Other', 'rows' => $outputs->filter(fn($o) => !in_array($o->cost_type, ['head_product', 'by_product']))->values()],
    ])->filter(fn($g) => $g['rows']->isNotEmpty());
    $totalOutput = (float) $outputs->sum('qty');
    $totalBags = (int) $outputs->sum('no_of_bags');
    $yield = fn($q) => $totalInput > 0 ? ((float) $q / $totalInput) * 100 : null;
    $headRows = $outputs->where('cost_type', 'head_product');
    $byRows = $outputs->where('cost_type', 'by_product');
    $headBrands = $headRows->map(fn($o) => $o->brand->name ?? null)->filter()->unique()->implode(', ');

    // Operational hours: longest enabled machine run, else production slots
    $machineTimes = ($pv->productionVoucherMachineTimes ?? collect())->filter(fn($m) => $m->is_enabled);
    $opHours = (float) $machineTimes->max('hours');
    if ($opHours <= 0) {
        $opHours = ($pv->slots ?? collect())->sum(fn($s) => $span($s->start_time, $s->end_time));
    }

    // Mill breakdown / downtime: machine breakdowns + slot breaks
    $downtime = collect();
    foreach ($machineTimes as $mt) {
        foreach ($mt->breakdowns as $b) {
            $downtime->push([
                'from' => $b->from,
                'to' => $b->to,
                'hours' => (float) $b->hours ?: $span($b->from, $b->to),
                'reason' => collect([$mt->machine->name ?? null, $b->breakdownType->name ?? null, $b->remarks])->filter()->implode(' - '),
            ]);
        }
    }
    foreach ($pv->slots ?? [] as $slot) {
        foreach ($slot->breaks as $b) {
            $downtime->push(['from' => $b->break_in, 'to' => $b->break_out, 'hours' => $span($b->break_in, $b->break_out), 'reason' => $b->reason]);
        }
    }

    // Load shedding (plant breakdowns of this voucher)
    $shedItems = $plantBreakdowns->flatMap->items;
    $powerItems = $powerBreakdown ? $powerBreakdown->items : collect();

    $netDifference = $pv->net_difference ?? round($totalInput - $totalOutput, 2);
    $machines = ($pv->productionMachines ?? collect())->pluck('name')->implode(', ');
@endphp

<!-- Action Bar (Hidden on Print) -->
@php $canVerifyPv = \App\Services\Production\ProductionAccessService::canVerifyVoucher($pv); @endphp
<div class="d-flex justify-content-between align-items-center mb-2 d-print-none bg-light p-1 rounded">
    <div id="pvVerifyState">
        @if ($pv->isVerified())
            <span class="badge badge-success pv-verify-badge">
                <i class="ft-check-circle mr-1"></i> Verified
                @if ($pv->verifiedBy) by {{ $pv->verifiedBy->name }} @endif
                @if ($pv->verified_at) on {{ $pv->verified_at->format('d-m-Y h:i A') }} @endif
            </span>
            <small class="text-muted ml-1"><i class="ft-lock"></i> Its Machine Plan Setting is locked (machine logs can still be updated).</small>
        @else
            <span class="badge badge-warning pv-verify-badge"><i class="ft-clock mr-1"></i> Verify Pending</span>
        @endif
    </div>
    <div>
        @if ($canVerifyPv)
            <button type="button" id="pvVerifyBtn" class="btn btn-success btn-sm mr-1"
                data-url="{{ route('production-voucher.verify', $pv->id) }}" data-no="{{ $pv->prod_no }}">
                <i class="ft-check-circle mr-1"></i> Verify
            </button>
        @endif
        <button onclick="pvPrintVoucher('print-area')" class="btn btn-primary btn-sm">
            <i class="ft-printer mr-1"></i> Print
        </button>
    </div>
</div>
<style>
    .pv-verify-badge { font-size: 12px; padding: 6px 10px; }
</style>

{{-- Approval: starts once the voucher is verified and its Quality Check and Utility Report are done --}}
<div class="d-print-none mb-2">
    @if ($pv->am_approval_status === \App\Models\Production\ProductionVoucher::APPROVAL_AWAITING)
        @php $missing = \App\Services\Production\ProductionVoucherApprovalService::missingSteps($pv); @endphp
        <div class="alert alert-light border mb-0 py-2">
            <i class="ft-clock mr-1 text-warning"></i>
            <strong>Approval:</strong> not started yet. It goes to approval automatically when these are done:
            @foreach (['Verification', 'Quality Check', 'Utility Report'] as $step)
                <span class="badge {{ in_array($step, $missing, true) ? 'badge-light border' : 'badge-success' }} ml-1">
                    <i class="{{ in_array($step, $missing, true) ? 'ft-circle' : 'ft-check' }}"></i> {{ $step }}
                </span>
            @endforeach
        </div>
    @elseif ($pv->getApprovalModule())
        <x-approval-status :model="$pv" :list-refresh="route('get.production-voucher')" />
    @endif
</div>
@if ($canVerifyPv)
    <script>
        (function () {
            var $ = window.jQuery;
            $(document).off('click.pvVerify').on('click.pvVerify', '#pvVerifyBtn', function () {
                var $btn = $(this);
                var ask = 'Verify Production Voucher ' + $btn.data('no') + '?\n\n'
                    + 'After verification its Machine Plan Setting can no longer be changed '
                    + '(only the plan\'s machine logs can still be updated).';
                var send = function () {
                    $btn.prop('disabled', true);
                    $.ajax({
                        url: $btn.data('url'),
                        type: 'POST',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function (res) {
                            $btn.remove();
                            $('#pvVerifyState').html('<span class="badge badge-success pv-verify-badge"><i class="ft-check-circle mr-1"></i> Verified</span>'
                                + '<small class="text-muted ml-1"><i class="ft-lock"></i> Its Machine Plan Setting is locked (machine logs can still be updated).</small>');
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({ icon: 'success', title: 'Verified', text: res.success, timer: 1800, showConfirmButton: false });
                            }
                            // Refresh the list behind the drawer (badge / locked buttons)
                            if ($('#filterForm').length) { $('#filterForm input[name="search"]').trigger('keyup'); }
                        },
                        error: function (xhr) {
                            $btn.prop('disabled', false);
                            var msg = (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON.message)) || 'Could not verify the voucher.';
                            if (typeof Swal !== 'undefined') { Swal.fire({ icon: 'error', title: 'Not verified', text: msg }); } else { alert(msg); }
                        }
                    });
                };
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Verify Production Voucher?',
                        html: 'Verify <strong>' + $('<div>').text($btn.data('no')).html() + '</strong>?<br><br>'
                            + 'After verification its Machine Plan Setting <strong>can no longer be changed</strong> '
                            + '(only the plan\'s machine logs can still be updated).',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, verify',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#28a745'
                    }).then(function (r) { if (r.isConfirmed || r.value) { send(); } });
                } else if (window.confirm(ask)) {
                    send();
                }
            });
        })();
    </script>
@endif

<div class="mpr-scroll">
    <div class="print-ready-section" id="print-area">
        <style>
            .mpr {
                min-width: 860px;
                background: #fff;
                color: #000;
                font-family: Calibri, "Segoe UI", Arial, sans-serif;
                font-size: 11px;
            }

            .mpr table {
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
                margin: 0;
            }

            .mpr td,
            .mpr th {
                border: 1px solid #7f7f7f;
                padding: 2px 5px;
                height: 19px;
                vertical-align: middle;
                line-height: 1.2;
                word-wrap: break-word;
            }

            .mpr th {
                font-weight: 700;
                text-align: center;
            }

            .mpr .gap {
                height: 8px;
            }

            .mpr .r {
                text-align: right;
            }

            .mpr .c {
                text-align: center;
            }

            .mpr .l {
                text-align: left;
            }

            .mpr .b {
                font-weight: 700;
            }

            .mpr .i {
                font-style: italic;
            }

            .mpr .lbl {
                font-weight: 700;
                text-align: center;
                background: #f2f2f2;
            }

            .mpr .blue {
                background: #dce6f1;
            }

            .mpr .head {
                background: #c5d9f1;
            }

            .mpr .yel {
                background: #ffff99;
            }

            .mpr .pink {
                background: #f2dcdb;
            }

            .mpr .org {
                background: #f8cbad;
            }

            .mpr .grn {
                background: #ebf1de;
            }

            .mpr .tot td {
                font-weight: 700;
                background: #dce6f1;
            }

            .mpr .muted {
                color: #7f7f7f;
                font-style: italic;
                text-align: center;
            }

            .mpr .co-name {
                font-size: 15px;
                font-weight: 700;
                text-align: center;
                border-bottom: 0;
            }

            .mpr .title {
                font-size: 12.5px;
                font-weight: 700;
                text-align: center;
            }

            .mpr .ref {
                font-size: 13px;
                font-weight: 700;
                text-align: center;
            }

            .mpr .red {
                color: #c00000;
            }

            .mpr .grn-t {
                color: #00804a;
            }

            .mpr-scroll {
                overflow-x: auto;
            }
        </style>

        <div class="mpr">
            {{-- Header --}}
            <table>
                <colgroup>
                    <col style="width:14%">
                    <col style="width:13%">
                    <col style="width:12%">
                    <col style="width:13%">
                    <col style="width:12%">
                    <col style="width:12%">
                    <col style="width:12%">
                    <col style="width:12%">
                </colgroup>
                <tr>
                    <td colspan="8" class="co-name">{{ $pv->company->name ?? config('app.name') }}</td>
                </tr>
                <tr>
                    <td colspan="6" class="title blue">MILL PRODUCTION
                        REPORT{{ $opHours > 0 ? ' (for ' . rtrim(rtrim(number_format($opHours, 1), '0'), '.') . ' hours)' : '' }}
                    </td>
                    <td class="lbl blue">Ref #</td>
                    <td class="ref yel">{{ $pv->prod_no }}</td>
                </tr>
                <tr>
                    <td class="lbl">Location</td>
                    <td class="c">{{ $pv->location->name ?? '-' }}</td>
                    <td class="lbl">Mill</td>
                    <td class="c">{{ $subLocation->name ?? '-' }}</td>
                    <td class="lbl">Plant</td>
                    <td class="c">{{ $pv->plant->name ?? '-' }}</td>
                    <td class="lbl">Production Date</td>
                    <td class="c">{{ $pv->prod_date ? \Carbon\Carbon::parse($pv->prod_date)->format('d-m-y') : '-' }}
                    </td>
                </tr>
                <tr>
                    <td class="lbl">Job Order (JO) No.</td>
                    <td class="c b">{{ $jobOrders->pluck('job_order_no')->implode(', ') ?: '-' }}</td>
                    <td class="lbl">Year</td>
                    <td class="c">
                        {{ $firstJo && $firstJo->job_order_date ? \Carbon\Carbon::parse($firstJo->job_order_date)->format('Y') : '-' }}
                    </td>
                    <td class="lbl">JO Status</td>
                    <td class="c">{{ $firstJo ? ucfirst($firstJo->status) : '-' }}</td>
                    <td class="lbl">Voucher Status</td>
                    <td class="c">{{ ucwords(str_replace('_', ' ', $pv->status ?? '-')) }}</td>
                </tr>
                <tr>
                    <td class="lbl">Product Specifications</td>
                    <td colspan="3" class="c b">{{ $pv->product->name ?? ($firstJo->product->name ?? '-') }}</td>
                    <td class="lbl">By Product</td>
                    <td colspan="3" class="c b">{{ $pv->byProducts->name ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="lbl">H/R Brand</td>
                    <td colspan="3" class="c">{{ $headBrands ?: '-' }}</td>
                    <td class="lbl">Supervisor</td>
                    <td class="c">{{ $pv->supervisor->name ?? '-' }}</td>
                    <td class="lbl">Machines</td>
                    <td class="c">{{ $machines ?: '-' }}</td>
                </tr>
            </table>

            <div class="gap"></div>

            {{-- Raw material inputs (two columns like the sheet) --}}
            <table>
                <colgroup>
                    <col style="width:7%">
                    <col style="width:23%">
                    <col style="width:4%">
                    <col style="width:10%">
                    <col style="width:6%">
                    <col style="width:7%">
                    <col style="width:23%">
                    <col style="width:4%">
                    <col style="width:10%">
                    <col style="width:6%">
                </colgroup>
                <tr class="head">
                    <th></th>
                    <th>Commodity</th>
                    <th></th>
                    <th>Qty</th>
                    <th>Gala</th>
                    <th></th>
                    <th>Commodity</th>
                    <th></th>
                    <th>Qty</th>
                    <th>Gala</th>
                </tr>
                @for ($r = 0; $r < $rmRows; $r++)
                    <tr>
                        @foreach ([[$rmLeft, $r + 1], [$rmRight, $rmRows + $r + 1]] as [$list, $no])
                            @php $in = $list->get($r); @endphp
                            <td class="b">R/M {{ $no }}</td>
                            <td class="l">{{ $in->product->name ?? '' }}</td>
                            <td class="c">Qty</td>
                            <td class="r b">{{ $in ? $n0($in->qty) : '' }}</td>
                            <td class="c">{{ $in->location->name ?? '' }}</td>
                        @endforeach
                    </tr>
                @endfor
            </table>

            <div class="gap"></div>

            {{-- Outputs --}}
            <table>
                <colgroup>
                    <col style="width:19%">
                    <col style="width:6%">
                    <col style="width:7%">
                    <col style="width:9%">
                    <col style="width:6%">
                    <col style="width:7%">
                    <col style="width:9%">
                    <col style="width:12%">
                    <col style="width:11%">
                    <col style="width:8%">
                    <col style="width:6%">
                </colgroup>
                <tr class="head">
                    <th>Item</th>
                    <th>Bags</th>
                    <th>Packed in KGs</th>
                    <th>Weight (KGs)</th>
                    <th>Yield %</th>
                    <th>Rate / Kg</th>
                    <th>Storage (Gala)</th>
                    <th>Brand</th>
                    <th>Comments</th>
                    <th class="org">QC Remarks</th>
                    <th>Job</th>
                </tr>
                @forelse ($groups as $g)
                    @foreach ($g['rows'] as $o)
                        <tr>
                            <td class="l">{{ $o->product->name ?? 'N/A' }}</td>
                            <td class="r">{{ $n0($o->no_of_bags) }}</td>
                            <td class="r">{{ is_numeric($o->bag_size) ? $n2($o->bag_size) : $o->bag_size }}</td>
                            <td class="r">{{ $n0($o->qty) }}</td>
                            <td class="r pink">{{ $n2($yield($o->qty)) }}</td>
                            <td class="r">{{ (float) $o->rate ? $n2($o->rate) : '' }}</td>
                            <td class="c">{{ $o->storageLocation->name ?? '' }}</td>
                            <td class="c">{{ $o->brand->name ?? '' }}</td>
                            <td class="l">{{ $o->remarks }}</td>
                            <td class="c org">
                                {{ collect([$o->qc_status ? ucfirst($o->qc_status) : null, $o->qc_remarks])->filter()->implode(' - ') }}
                            </td>
                            <td class="c">{{ $o->jobOrder->job_order_no ?? '' }}</td>
                        </tr>
                    @endforeach
                    <tr class="tot">
                        <td class="r">{{ $g['label'] }} - Total</td>
                        <td class="r">{{ $n0($g['rows']->sum('no_of_bags')) }}</td>
                        <td></td>
                        <td class="r">{{ $n0($g['rows']->sum('qty')) }}</td>
                        <td class="r">{{ $n2($yield($g['rows']->sum('qty'))) }}</td>
                        <td colspan="6"></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="muted">No output recorded.</td>
                    </tr>
                @endforelse
                <tr class="tot">
                    <td class="r">TOTAL OUTPUT</td>
                    <td class="r">{{ $n0($totalBags) }}</td>
                    <td></td>
                    <td class="r">{{ $n0($totalOutput) }}</td>
                    <td class="r">{{ $n2($yield($totalOutput)) }}</td>
                    <td colspan="2" class="r">Total Input</td>
                    <td class="r">{{ $n0($totalInput) }}</td>
                    <td class="r">Bag wt / Wastage</td>
                    <td colspan="2" class="r {{ $netDifference > 0 ? 'red' : 'grn-t' }}">{{ $n2($netDifference) }}</td>
                </tr>
            </table>

            <div class="gap"></div>

            {{-- Labour / comments / production summary --}}
            <table>
                <colgroup>
                    <col style="width:17%">
                    <col style="width:16%">
                    <col style="width:17%">
                    <col style="width:16%">
                    <col style="width:17%">
                    <col style="width:17%">
                </colgroup>
                <tr>
                    <td class="lbl">Gross Payable</td>
                    <td class="r b">{{ $n2($pv->total_labour_charges) }}</td>
                    <td class="lbl">Deduction</td>
                    <td class="r b">{{ $n2($pv->labour_deduction) }}</td>
                    <td class="lbl">Net Payable</td>
                    <td class="r b">{{ $n2($pv->labour_net_amount) }}</td>
                </tr>
                <tr>
                    <td class="lbl">Labour Rate / Kg</td>
                    <td class="r">{{ number_format((float) $pv->labour_charges_per_kg, 4) }}</td>
                    <td class="lbl">Deduction Remarks</td>
                    <td colspan="3" class="l">{{ $pv->labour_deduction_remarks ?: '-' }}</td>
                </tr>
                <tr class="grn">
                    <td class="lbl">Overall Comments</td>
                    <td colspan="5" class="l">{{ $pv->remarks ?: '-' }}</td>
                </tr>
                <tr class="grn">
                    <td class="lbl">QC Remarks</td>
                    <td colspan="5" class="l">{{ $pv->qc_remarks ?: '-' }}</td>
                </tr>
                <tr>
                    <td colspan="2" class="lbl">Total Head Product Production (KGs)</td>
                    <td class="r b">{{ $n0($headRows->sum('qty')) }}</td>
                    <td colspan="2" class="lbl">Total Head Product Production (Bags)</td>
                    <td class="r b">{{ $n0($headRows->sum('no_of_bags')) }}</td>
                </tr>
                <tr>
                    <td colspan="2" class="lbl">Total By Product Production (KGs)</td>
                    <td class="r b">{{ $n0($byRows->sum('qty')) }}</td>
                    <td colspan="2" class="lbl">Total By Product Production (Bags)</td>
                    <td class="r b">{{ $n0($byRows->sum('no_of_bags')) }}</td>
                </tr>
            </table>

            <div class="gap"></div>

            {{-- Energy (from Utility Report) --}}
            <table>
                <colgroup>
                    <col style="width:20%">
                    <col style="width:14%">
                    <col style="width:14%">
                    <col style="width:13%">
                    <col style="width:13%">
                    <col style="width:13%">
                    <col style="width:13%">
                </colgroup>
                <tr class="head">
                    <th>Energy</th>
                    <th>Start (KWH)</th>
                    <th>End (KWH)</th>
                    <th>Consumption (KWH)</th>
                    <th>Consumption (MWH)</th>
                    <th>Total Cost</th>
                    <th>Per-Kg Cost</th>
                </tr>
                @forelse ($powerItems as $p)
                    <tr>
                        <td class="b c">{{ $p->power_supply_name }}</td>
                        <td class="r">{{ $n2($p->start_units) }}</td>
                        <td class="r">{{ $n2($p->end_units) }}</td>
                        <td class="r">{{ $n2($p->consumption_kwh) }}</td>
                        <td class="r">
                            {{ $p->consumption_mwh !== null ? number_format((float) $p->consumption_mwh, 4) : '' }}</td>
                        <td class="r">{{ $n2($p->total_cost) }}</td>
                        <td class="r">{{ $p->per_kg_cost !== null ? number_format((float) $p->per_kg_cost, 4) : '' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="muted">No utility report recorded.</td>
                    </tr>
                @endforelse
                @if ($powerItems->isNotEmpty())
                    <tr class="tot">
                        <td class="c">Total</td>
                        <td></td>
                        <td></td>
                        <td class="r">{{ $n2($powerItems->sum('consumption_kwh')) }}</td>
                        <td class="r">{{ number_format((float) $powerItems->sum('consumption_mwh'), 4) }}</td>
                        <td class="r">{{ $n2($powerItems->sum('total_cost')) }}</td>
                        <td></td>
                    </tr>
                @endif
                <tr>
                    <td class="lbl">Total Operational Hours</td>
                    <td class="c b">{{ $opHours > 0 ? $hm($opHours) : '-' }}</td>
                    <td class="lbl" colspan="2">Total Downtime (hours)</td>
                    <td class="c b">{{ $hm($downtime->sum('hours') + $shedItems->sum('hours')) }}</td>
                    <td colspan="2"></td>
                </tr>
            </table>

            <div class="gap"></div>

            {{-- Load shedding (plant breakdowns) --}}
            <table>
                <colgroup>
                    <col style="width:28%">
                    <col style="width:24%">
                    <col style="width:24%">
                    <col style="width:24%">
                </colgroup>
                <tr class="head">
                    <th>{{ $plantBreakdowns->first()->plant->name ?? 'Plant Breakdown' }}</th>
                    <th>From (00' hours)</th>
                    <th>To (00' hours)</th>
                    <th>Total (hours)</th>
                </tr>
                @php $typeCount = []; @endphp
                @forelse ($shedItems as $b)
                    @php
                        $type = $b->breakdownType->name ?? 'Breakdown';
                        $typeCount[$type] = ($typeCount[$type] ?? 0) + 1;
                    @endphp
                    <tr>
                        <td class="r b">{{ $type }} ({{ $typeCount[$type] }})</td>
                        <td class="c">{{ $tm($b->from) }}</td>
                        <td class="c">{{ $tm($b->to) }}</td>
                        <td class="c">{{ $hm($b->hours) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="muted">No load shedding / plant breakdown recorded.</td>
                    </tr>
                @endforelse
            </table>

            <div class="gap"></div>

            {{-- Mill breakdown / downtime --}}
            <table>
                <colgroup>
                    <col style="width:22%">
                    <col style="width:16%">
                    <col style="width:16%">
                    <col style="width:12%">
                    <col style="width:34%">
                </colgroup>
                <tr class="head">
                    <th>Mill Breakdown / Downtime</th>
                    <th>From (00' hours)</th>
                    <th>To (00' hours)</th>
                    <th>Total (hours)</th>
                    <th>Reason(s)</th>
                </tr>
                @forelse ($downtime as $k => $d)
                    <tr>
                        <td class="r b">Breakdown ({{ $k + 1 }})</td>
                        <td class="c">{{ $tm($d['from']) }}</td>
                        <td class="c">{{ $tm($d['to']) }}</td>
                        <td class="c">{{ $hm($d['hours']) }}</td>
                        <td class="l">{{ $d['reason'] ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="muted">No mill breakdown recorded.</td>
                    </tr>
                @endforelse
                @if ($downtime->isNotEmpty())
                    <tr class="tot">
                        <td class="r" colspan="3">Total</td>
                        <td class="c">{{ $hm($downtime->sum('hours')) }}</td>
                        <td></td>
                    </tr>
                @endif
            </table>
        </div>

        {{-- Utility report (moved here from the utility-report print page) --}}
        @if ($powerBreakdown)
            @include('management.production.production_voucher.partials.utility_report_print', [
                'productionVoucher' => $productionVoucher,
                'powerBreakdown' => $powerBreakdown,
                'plantBreakdowns' => $plantBreakdowns,
            ])
        @endif
    </div>
</div>

@php
    $pvModule = $productionVoucher->getApprovalModule();
    $pvApprovalLogs = $pvModule ? \App\Models\ApprovalsModule\ApprovalLog::where('record_id', $productionVoucher->id)->where('module_id', $pvModule->id)->with(['user', 'role'])->orderBy('created_at', 'desc')->get() : collect();
@endphp

<div class="approval-view-wrapper mt-3">
    <div class="row">
        <div class="col-12">
            <x-approval-status :model="$productionVoucher" :list-refresh="route('get.production-voucher')" />
        </div>
    </div>
</div>

<script>
    $(document).ready(function () {
        setTimeout(function () {
            $('.approval-view-wrapper textarea, .approval-view-wrapper input').prop('readonly', false).prop('disabled', false).removeAttr('readonly').removeAttr('disabled');
        }, 50);
    });
</script>

<script>
    // Print the report in its own window; report styles travel inside #print-area
    function pvPrintVoucher(divId) {
        var content = document.getElementById(divId).innerHTML;
        var css = '@page { size: A4 portrait; margin: 8mm; }'
            + '* { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }'
            + 'html, body { margin: 0; padding: 0; background: #fff; }'
            + '.mpr { min-width: 0 !important; font-size: 9.5px !important; }'
            + '.mpr td, .mpr th { height: 16px !important; padding: 1px 4px !important; }'
            + '.mpr tr { page-break-inside: avoid; }'
            + '.pbu { min-width: 0 !important; font-size: 9.5px !important; }'
            + '.pbu .pbu-grid td, .pbu .pbu-grid th { height: 24px !important; padding: 2px 3px !important; }'
            + '.pbu .pbu-grid th { font-size: 9px !important; }';

        var w = window.open('', '', 'width=900,height=700');
        if (!w) { return; }
        w.document.open();
        w.document.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title>Mill Production Report</title><style>' + css + '</style></head><body>' + content + '</body></html>');
        w.document.close();

        var printed = false;
        function doPrint() {
            if (printed) return;
            printed = true;
            w.focus();
            w.print();
            setTimeout(function () { w.close(); }, 300);
        }
        w.onload = doPrint;
        setTimeout(doPrint, 800);
    }
</script>