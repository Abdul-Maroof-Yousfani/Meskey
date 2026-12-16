{{-- tkf-page / sl-page: mobile form UI (mobile-ui.css section 7 + 23). Desktop same. --}}
<div class="tkf-page sl-page tkf-view">
<div class="row form-mar">
    <div class="col-md-12">
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">Buyer</label>
                    <input type="text" class="form-control" value="{{ $payment_intimation->customer->name ?? 'N/A' }}" readonly>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <input type="text" class="form-control" value="{{ $payment_intimation->status_label }}" readonly>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label class="form-label">Currency</label>
                    <input type="text" class="form-control" value="{{ $payment_intimation->export_currency ?? '-' }}" readonly>
                </div>
            </div>

            <div class="col-md-12 mb-3">
                <label class="form-label font-weight-bold">Form-E</label>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm m-0">
                        <thead class="thead-light">
                            <tr>
                                <th width="4%">#</th>
                                <th width="14%">Form-E No</th>
                                <th width="10%">Form-E Date</th>
                                <th width="12%">Export Order</th>
                                <th width="7%">Currency</th>
                                <th width="9%" class="text-right">Qty (MT)</th>
                                <th width="9%" class="text-right">Rate</th>
                                <th width="12%" class="text-right">Form-E Amount</th>
                                <th width="11%" class="text-right">Total Intimated</th>
                                <th width="12%" class="text-right">Remaining</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payment_intimation->formEs as $idx => $formE)
                                @php $sum = $formESummary[$formE->id] ?? null; @endphp
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>{{ $formE->form_e_no ?: ('Form-E #' . $formE->id) }}</td>
                                    <td>{{ $formE->form_e_date ? date('d-m-Y', strtotime($formE->form_e_date)) : '-' }}</td>
                                    <td>{{ $formE->exportOrder->voucher_no ?? '-' }}</td>
                                    <td>{{ $formE->exportOrder?->currency?->currency_code ?: ($formE->exportOrder?->currency?->currency_name ?? '-') }}</td>
                                    <td class="text-right">{{ $sum ? number_format($sum['qty'], 2) : '-' }}</td>
                                    <td class="text-right">{{ $sum ? number_format($sum['rate'], 2) : '-' }}</td>
                                    <td class="text-right">{{ $sum ? number_format($sum['total_amount'], 2) : '-' }}</td>
                                    <td class="text-right">{{ $sum ? number_format($sum['intimated'], 2) : '-' }}</td>
                                    <td class="text-right font-weight-bold {{ $sum && $sum['remaining'] <= 0 ? 'text-danger' : 'text-success' }}">{{ $sum ? number_format($sum['remaining'], 2) : '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="text-center">-</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="col-md-12 mb-3">
                <label class="form-label font-weight-bold">Bank & Payment Deposit Breakdown</label>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm m-0">
                        <thead class="thead-light">
                            <tr>
                                <th width="6%">#</th>
                                <th width="24%">Form-E</th>
                                <th width="30%">Bank</th>
                                <th width="22%" class="text-right">Deposit Amount</th>
                                <th width="18%" class="text-center">Attachment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payment_intimation->deposits as $idx => $dep)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>{{ $dep->formE ? ($dep->formE->form_e_no ?: ('Form-E #' . $dep->formE->id)) : 'Other' }}</td>
                                    <td>{{ $dep->bank->bank_name ?? 'N/A' }} {{ $dep->bank && $dep->bank->account_no ? '(' . $dep->bank->account_no . ')' : '' }}</td>
                                    <td class="text-right">{{ number_format($dep->payment_deposit, 2) }} {{ $payment_intimation->export_currency }}</td>
                                    <td class="text-center">
                                        @if($dep->attachment)
                                            <a href="{{ asset($dep->attachment) }}" target="_blank" class="btn btn-sm btn-info"><i class="ft-eye"></i> View</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center">-</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr class="font-weight-bold bg-light">
                                <td colspan="3" class="text-right">Total Deposit:</td>
                                <td class="text-right">{{ number_format($payment_intimation->payment_deposit, 2) }} {{ $payment_intimation->export_currency }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row bottom-button-bar mt-2">
    <div class="col-12 text-right">
        <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton me-2">Close</a>
    </div>
</div>
</div>
