@php
    $items = $insRequest ? $insRequest->items : collect();
    $date = fn ($field, $default = '') => optional($insRequest->$field ?? null)->format('Y-m-d') ?? $default;
@endphp
<div class="insurance-request-form">
    @isset($renewOf)
        <div class="alert alert-info">
            Renewal of Policy # <strong>{{ $renewOf->policy_no }}</strong>
            ({{ $renewOf->period_from->format('d-m-Y') }} to {{ $renewOf->period_to->format('d-m-Y') }}).
            Market values are refreshed from Asset Setup.
        </div>
    @endisset
    @if ($insRequest && $insRequest->renewed_from_id)
        <input type="hidden" name="renewed_from_id" value="{{ $insRequest->renewed_from_id }}" />
    @endif

    <div class="row form-mar">
        @if ($insRequest && $insRequest->exists)
            <div class="col-md-4">
                <div class="form-group">
                    <label>Request No:</label>
                    <input type="text" class="form-control" value="{{ $insRequest->request_no }}" disabled />
                </div>
            </div>
        @endif
        <div class="col-md-4">
            <div class="form-group">
                <label>Request Date:<span class="text-danger">*</span></label>
                <input type="date" name="request_date" class="form-control" value="{{ $date('request_date', now()->format('Y-m-d')) }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Insurance Type:<span class="text-danger">*</span></label>
                <select name="insurance_type_id" class="form-control select2">
                    <option value="">Select Type</option>
                    @foreach ($types as $t)
                        <option value="{{ $t->id }}" {{ ($insRequest->insurance_type_id ?? null) == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Insurance Company:</label>
                <select name="vendor_id" class="form-control select2">
                    <option value="">Not decided</option>
                    @foreach ($insurers as $v)
                        <option value="{{ $v->id }}" {{ ($insRequest->vendor_id ?? null) == $v->id ? 'selected' : '' }}>{{ $v->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Bank (Loss Payee):</label>
                <select name="master_bank_id" class="form-control select2">
                    <option value="">None</option>
                    @foreach ($banks as $b)
                        <option value="{{ $b->id }}" {{ ($insRequest->master_bank_id ?? null) == $b->id ? 'selected' : '' }}>
                            {{ $b->name }}{{ $b->short_name ? ' (' . $b->short_name . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-12"><h6 class="mb-1 border-bottom pb-1">Insured Details</h6></div>
        <div class="col-md-12">
            <div class="form-group">
                <label>Address:</label>
                <textarea name="address" class="form-control" rows="2">{{ $insRequest->address ?? '' }}</textarea>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>City:</label>
                <select name="city_id" class="form-control select2">
                    <option value="">Select City</option>
                    @foreach ($cities as $c)
                        <option value="{{ $c->id }}" {{ ($insRequest->city_id ?? null) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>NTN No:</label>
                <input type="text" name="ntn_no" class="form-control" maxlength="50" value="{{ $insRequest->ntn_no ?? '' }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>STRN No:</label>
                <input type="text" name="strn_no" class="form-control" maxlength="50" value="{{ $insRequest->strn_no ?? '' }}" />
            </div>
        </div>

        <div class="col-md-12"><h6 class="mb-1 border-bottom pb-1">Cover</h6></div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Cover From:</label>
                <input type="date" name="period_from" class="form-control" value="{{ $date('period_from') }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Cover To:</label>
                <input type="date" name="period_to" class="form-control" value="{{ $date('period_to') }}" />
            </div>
        </div>

        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <h6 class="mb-0">Assets to Insure<span class="text-danger">*</span></h6>
                <button type="button" class="btn btn-sm btn-outline-primary ir-add"><i class="ft-plus"></i> Add Asset</button>
            </div>
            <table class="table table-sm table-bordered mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Asset</th>
                        <th class="text-right">Market Value</th>
                        <th class="text-right">Sum Insured</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody class="ir-items">
                    @foreach ($items as $i => $item)
                        @include('management.finance.insurance_request._item_row', ['index' => $i, 'item' => $item])
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2">Total</th>
                        <th class="text-right ir-total-market">0.00</th>
                        <th class="text-right ir-total-sum">0.00</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="col-md-12 mt-1">
            <div class="form-group">
                <label>Remarks:</label>
                <textarea name="remarks" class="form-control" rows="2">{{ $insRequest->remarks ?? '' }}</textarea>
            </div>
        </div>
    </div>

    <template class="ir-item-template">
        @include('management.finance.insurance_request._item_row', ['index' => '__INDEX__', 'item' => null])
    </template>
</div>

<script>
    $(document).ready(function() {
        const $wrap = $('.insurance-request-form').last();
        const $list = $wrap.find('.ir-items');
        const template = $wrap.find('.ir-item-template').html();
        let nextIndex = {{ $items->count() }};

        $wrap.find('.select2').select2();

        const num = (v) => parseFloat(v) || 0;
        const fmt = (n) => Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        function recalc() {
            let market = 0, sum = 0;
            $list.find('.ir-item-row').each(function(i) {
                const m = num($(this).find('.ir-asset :selected').data('market'));
                const s = num($(this).find('.ir-sum').val());
                $(this).find('.ir-no').text(i + 1);
                $(this).find('.ir-market').text(fmt(m));
                market += m; sum += s;
            });
            $wrap.find('.ir-total-market').text(fmt(market));
            $wrap.find('.ir-total-sum').text(fmt(sum));
            $list.find('.ir-remove').toggle($list.find('.ir-item-row').length > 1);
        }

        $wrap.on('click', '.ir-add', function() {
            $list.append(template.replace(/__INDEX__/g, nextIndex++));
            recalc();
        });
        $wrap.on('click', '.ir-remove', function() {
            $(this).closest('.ir-item-row').remove();
            recalc();
        });
        // Sum insured starts from the market value
        $wrap.on('change', '.ir-asset', function() {
            $(this).closest('.ir-item-row').find('.ir-sum').val(num($(this).find(':selected').data('market')) || '');
            recalc();
        });
        $wrap.on('input', '.ir-sum', recalc);

        if ($list.find('.ir-item-row').length === 0) $wrap.find('.ir-add').trigger('click');
        recalc();
    });
</script>
