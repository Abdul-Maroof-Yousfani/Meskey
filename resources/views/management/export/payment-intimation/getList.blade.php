@php
    $canChangeStatus = canAccess(\App\Models\Sales\PaymentIntimation::permissionFor('status', 'export'));

    $bankNames = function ($row) {
        $decoded = json_decode($row->bank ?? '', true);
        return match (true) {
            !empty($row->bank) => is_array($decoded) ? implode(', ', $decoded) : $row->bank,
            $row->deposits && $row->deposits->count() > 0 => $row->deposits->map(fn ($d) => $d->bank->bank_name ?? null)->filter()->unique()->implode(', '),
            default => $row->bank_relation->bank_name ?? 'N/A',
        } ?: 'N/A';
    };
    // Form-E nos, aur koi row "Other" (bina Form-E) ho to Other bhi
    $formENos = fn ($row) => $row->formEs->map(fn ($f) => $f->form_e_no ?: ('Form-E #' . $f->id))
        ->when($row->deposits->contains(fn ($d) => !$d->export_form_e_id), fn ($list) => $list->push('Other'))
        ->implode(', ') ?: 'N/A';
@endphp
<div class="tk-table-wrap">
<table class="table table-hover m-0">
    <thead class="bg-light">
        <tr>
            <th width="20%">Buyer</th>
            <th width="20%">Form-E</th>
            <th width="20%">Bank</th>
            <th width="15%">Payment Deposit</th>
            <th width="10%">Status</th>
            <th width="15%">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse($payment_intimations as $payment_intimation)
            <tr>
                <td class="align-middle">
                    <strong>{{ $payment_intimation->customer->name ?? 'N/A' }}</strong>
                </td>
                <td class="align-middle">
                    {{ $formENos($payment_intimation) }}
                </td>
                <td class="align-middle">
                    {{ $bankNames($payment_intimation) }}
                </td>
                <td class="align-middle">
                    {{ number_format($payment_intimation->payment_deposit, 2) }} {{ $payment_intimation->export_currency }}
                </td>
                <td class="align-middle">
                    @php
                        $statusColor = ['verified' => 'success', 'not_verified' => 'secondary', 'rejected' => 'danger'][$payment_intimation->status] ?? 'warning';
                    @endphp
                    <span class="badge badge-{{ $statusColor }}">{{ $payment_intimation->status_label }}</span>
                </td>
                <td class="align-middle">
                    <div class="btn-group" role="group">
                        {{-- Creator edits, a verifier opens it to change the status --}}
                        @if($payment_intimation->canBeManaged() || $canChangeStatus)
                        <button
                            onclick="openModal(this,'{{ route('export-payment-intimation.edit', $payment_intimation->id) }}','Edit Payment Intimation', false, '60%')"
                            class="btn btn-sm btn-warning" title="Edit" style="margin-right: 5px;">
                            <i class="ft-edit"></i>
                        </button>
                        @endif

                        <button onclick="openModal(this,'{{ route('export-payment-intimation.show', $payment_intimation->id) }}','View Payment Intimation', false, '60%')" type="button"
                                class="btn btn-sm btn-info" title="View" style="margin-right: 5px;">
                            <i class="ft-eye"></i>
                        </button>
                        {{-- Only its creator (or super-admin) can delete --}}
                        @if($payment_intimation->canBeManaged())
                        <button onclick="deletemodal('{{ route('export-payment-intimation.destroy', $payment_intimation->id) }}', '{{ route('get.export-payment-intimation.list') }}')" type="button"
                                class="btn btn-sm btn-danger" title="Delete">
                            <i class="ft-trash-2"></i>
                        </button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center py-5">
                    <div class="my-5">
                        <svg width="64" height="41" viewBox="0 0 64 41" xmlns="http://www.w3.org/2000/svg">
                            <g transform="translate(0 1)" fill="none" fill-rule="evenodd">
                                <ellipse fill="#f5f5f5" cx="32" cy="33" rx="32" ry="7"></ellipse>
                                <g fill-rule="nonzero" stroke="#d9d9d9">
                                    <path d="M55 12.76L44.854 1.258C44.367.474 43.656 0 42.907 0H21.093c-.749 0-1.46.474-1.947 1.257L9 12.761V22h46v-9.24z"></path>
                                    <path d="M41.613 15.931c0-1.605.994-2.93 2.227-2.931H55v18.137C55 33.26 53.68 35 52.05 35h-40.1C10.32 35 9 33.259 9 31.137V13h11.16c1.233 0 2.227 1.323 2.227 2.928v.022c0 1.605 1.005 2.901 2.237 2.901h14.752c1.232 0 2.237-1.308 2.237-2.913v-.007z" fill="#fafafa"></path>
                                </g>
                            </g>
                        </svg>
                        <p class="text-muted mt-3">No Payment Intimations found</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
</div>

{{-- MOBILE: cards (mobile-ui.css section 6 + 23), desktop: table above --}}
<div class="tkc-list">
    @forelse ($payment_intimations as $row)
        @php
            $card = [
                'no' => $formENos($row),
                'status' => [$row->status_label, ['verified' => 'is-approved', 'not_verified' => '', 'rejected' => 'is-rejected'][$row->status] ?? 'is-pending'],
                'heading' => $row->customer->name ?? 'N/A',
                'grid' => [
                    'Payment Deposit' => trim(number_format($row->payment_deposit, 2) . ' ' . $row->export_currency),
                    'Bank' => $bankNames($row),
                ],
                'actions' => [
                    ['icon' => 'ft-eye', 'label' => 'View', 'url' => route('export-payment-intimation.show', $row->id), 'title' => 'View Payment Intimation', 'width' => '60%'],
                    $row->canBeManaged() || $canChangeStatus
                        ? ['icon' => 'ft-edit', 'label' => 'Edit', 'url' => route('export-payment-intimation.edit', $row->id), 'title' => 'Edit Payment Intimation', 'width' => '60%']
                        : null,
                    $row->canBeManaged()
                        ? ['icon' => 'ft-trash-2', 'label' => 'Delete', 'class' => 'is-danger', 'delete' => route('export-payment-intimation.destroy', $row->id), 'list' => route('get.export-payment-intimation.list')]
                        : null,
                ],
            ];
        @endphp
        @include('management.sales.partials.mobile-card', ['card' => $card])
    @empty
        <div class="tkc-empty"><i class="ft-inbox"></i>No Payment Intimations found</div>
    @endforelse
</div>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $payment_intimations->links() }}
    </div>
</div>
