@php
    $securities = $limit ? $limit->securities : collect();
@endphp
<div class="bank-loan-limit-form">
    <div class="row form-mar">
        <div class="col-md-12">
            <div class="form-group">
                <label>Bank:<span class="text-danger">*</span></label>
                <select name="master_bank_id" class="form-control select2">
                    <option value="">Select Bank</option>
                    @foreach ($banks as $bank)
                        <option value="{{ $bank->id }}" {{ ($limit->master_bank_id ?? null) == $bank->id ? 'selected' : '' }}>
                            {{ $bank->name }}{{ $bank->short_name ? ' (' . $bank->short_name . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                @if ($banks->isEmpty())
                    <small class="text-muted">All banks already have a limit. Add a bank in Master &gt; Manage Banks.</small>
                @endif
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Loan Limit:<span class="text-danger">*</span></label>
                <input type="number" name="limit_amount" class="form-control" step="0.01" min="0"
                    placeholder="Max loan from this bank" value="{{ $limit->limit_amount ?? '' }}" />
            </div>
        </div>

        {{-- Securities against this limit --}}
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <h6 class="mb-0">Securities<span class="text-danger">*</span></h6>
                <button type="button" class="btn btn-sm btn-outline-primary bl-add-security">
                    <i class="ft-plus"></i> Add More
                </button>
            </div>

            <div class="bl-securities">
                @foreach ($securities as $i => $sec)
                    @include('management.finance.bank_loan_limit._security_row', ['index' => $i, 'sec' => $sec])
                @endforeach
            </div>

            <div class="d-flex justify-content-between border-top pt-1 mt-1">
                <strong>Total Security Value</strong>
                <strong class="bl-total-security">0.00</strong>
            </div>
        </div>
    </div>

    {{-- Template for new rows --}}
    <template class="bl-security-template">
        @include('management.finance.bank_loan_limit._security_row', ['index' => '__INDEX__', 'sec' => null])
    </template>
</div>

<script>
    $(document).ready(function() {
        const $wrap = $('.bank-loan-limit-form').last();
        const $list = $wrap.find('.bl-securities');
        const template = $wrap.find('.bl-security-template').html();
        let nextIndex = {{ $securities->count() }};

        $wrap.find('.select2').select2();

        const fmt = (n) => Number(n || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        function renumber() {
            $list.find('.bl-security-row').each(function(i) {
                $(this).find('.bl-sec-no').text(i + 1);
            });
            // Keep at least one row; hide remove when only one
            $list.find('.bl-remove-security').toggle($list.find('.bl-security-row').length > 1);
        }

        function updateTotal() {
            let total = 0;
            $list.find('.bl-sec-value').each(function() {
                total += parseFloat($(this).val()) || 0;
            });
            $wrap.find('.bl-total-security').text(fmt(total));
        }

        function addRow() {
            $list.append(template.replace(/__INDEX__/g, nextIndex++));
            $list.find('.bl-security-row').last().find('.bl-sec-asset').select2();
            renumber();
        }

        $list.find('.bl-sec-asset').select2();

        // Fill empty description and value from the picked asset
        $wrap.on('change', '.bl-sec-asset', function() {
            const $opt = $(this).find(':selected');
            const $row = $(this).closest('.bl-security-row');
            if (!$opt.val()) return;
            if (!$row.find('.bl-sec-desc').val()) $row.find('.bl-sec-desc').val($opt.data('name'));
            if (!$row.find('.bl-sec-value').val()) $row.find('.bl-sec-value').val($opt.data('value'));
            updateTotal();
        });

        $wrap.on('click', '.bl-add-security', addRow);
        $wrap.on('click', '.bl-remove-security', function() {
            $(this).closest('.bl-security-row').remove();
            renumber();
            updateTotal();
        });
        $wrap.on('input', '.bl-sec-value', updateTotal);

        if ($list.find('.bl-security-row').length === 0) {
            addRow();
        }
        renumber();
        updateTotal();
    });
</script>
