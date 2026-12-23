@php
    $bankRows = isset($loanType) ? $loanType->banks : collect();
    $lockedBankIds = $lockedBankIds ?? [];
    $toOptions = fn($accounts) => $accounts->map(fn($a) => [
        'id' => $a->id,
        'bank' => $a->master_bank_id,
        'text' => $a->name . ' (' . $a->hierarchy_path . ')',
    ])->values();
@endphp
<div class="col-md-12 lt-banks-section">
    <div class="d-flex justify-content-between align-items-center border-top pt-2 mb-1">
        <h6 class="mb-0">Banks &amp; Accounts</h6>
        <button type="button" class="btn btn-sm btn-outline-primary lt-add-bank">
            <i class="ft-plus"></i> Add More
        </button>
    </div>

    {{-- Shows the server error when a locked bank is missing --}}
    <div class="form-group mb-0">
        <input type="hidden" name="banks_locked" disabled />
    </div>

    <div class="lt-banks">
        @foreach ($bankRows as $i => $row)
            @include('management.finance.loan_type._bank_row', [
                'index' => $i,
                'row' => $row,
                'locked' => in_array((int) $row->master_bank_id, $lockedBankIds, true),
            ])
        @endforeach
    </div>

    {{-- Template for new rows --}}
    <template class="lt-bank-template">
        @include('management.finance.loan_type._bank_row', ['index' => '__INDEX__', 'row' => null, 'locked' => false])
    </template>
</div>

<script>
    $(document).ready(function() {
        const $wrap = $('.lt-banks-section').last();
        const $list = $wrap.find('.lt-banks');
        const template = $wrap.find('.lt-bank-template').html();
        const liabilityAccounts = @json($toOptions($liabilityAccounts));
        const markupAccounts = @json($toOptions($markupAccounts));
        let nextIndex = {{ $bankRows->count() }};

        // Show only the accounts linked to the row's bank
        function fill($select, accounts, bankId, savedId) {
            $select.find('option:not([value=""])').remove();
            accounts.filter(a => bankId && String(a.bank) === bankId).forEach(a => {
                const selected = String(a.id) === String(savedId);
                $select.append(new Option(a.text, a.id, selected, selected));
            });
            $select.trigger('change');
        }

        function fillAccounts($row, useSaved) {
            const bankId = $row.find('.lt-bank').val();
            [['.lt-liability', liabilityAccounts], ['.lt-markup', markupAccounts]].forEach(([selector, accounts]) => {
                const $select = $row.find(selector);
                fill($select, accounts, bankId, useSaved ? $select.attr('data-saved') : '');
            });
        }

        // A bank already used in another row cannot be selected again
        function refresh() {
            const $rows = $list.find('.lt-bank-row');
            const used = $rows.find('.lt-bank').map((i, el) => el.value).get().filter(Boolean);

            $rows.each(function(i) {
                $(this).find('.lt-bank-no').text(i + 1);
                const $bank = $(this).find('.lt-bank');
                $bank.find('option').each(function() {
                    this.disabled = this.value !== $bank.val() && used.includes(this.value);
                });
            });
        }

        function setupRow($row) {
            $row.find('.lt-select').select2({ width: '100%' });
            fillAccounts($row, true);
        }

        function addRow() {
            $list.append(template.replace(/__INDEX__/g, nextIndex++));
            setupRow($list.find('.lt-bank-row').last());
            refresh();
        }

        $wrap.on('click', '.lt-add-bank', addRow);
        $wrap.on('click', '.lt-remove-bank', function() {
            $(this).closest('.lt-bank-row').remove();
            refresh();
        });
        $wrap.on('change', '.lt-bank', function() {
            fillAccounts($(this).closest('.lt-bank-row'), false);
            refresh();
        });

        $list.find('.lt-bank-row').each(function() {
            setupRow($(this));
        });
        if (!$list.find('.lt-bank-row').length) {
            addRow();
        }
        refresh();
    });
</script>
