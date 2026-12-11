            {{-- Included inside the JV page script (create + edit). Receiving mode SO / DO lists: only orders that can be adjusted. --}}
            // Same rule as setRowDebitAmount: does this line bring money INTO the order (credit) or take it out (debit)?
            function isCreditLine($row) {
                const amountOf = ($r, cls) => parseFloat($r.find(cls).val()) || 0;
                if (amountOf($row, '.debit-input') > 0) return false;
                if (amountOf($row, '.credit-input') > 0) return true;

                let otherDebit = 0, otherCredit = 0;
                $('#journalEntriesBody tr').not($row).each(function () {
                    otherDebit += amountOf($(this), '.debit-input');
                    otherCredit += amountOf($(this), '.credit-input');
                });
                return otherDebit > otherCredit;
            }

            // Debit line: only what still has an amount left. Credit line: only what still has room to receive.
            // The one already picked on the line always stays.
            function adjustableOrders($row, items, keepId) {
                const credit = isCreditLine($row);
                return (items || []).filter(function (item) {
                    if (keepId && String(keepId) === String(item.id)) return true;
                    return (parseFloat(credit ? item.credit_room : item.remaining_amount) || 0) > 0.01;
                }).map(function (item) {
                    return credit && item.credit_text ? Object.assign({}, item, { text: item.credit_text }) : item;
                });
            }

            // Direct SO option of the DO list, hidden when the SO itself has nothing to adjust
            function canUseDirectSo($row, res) {
                return (parseFloat(isCreditLine($row) ? res.so_credit_room : res.so_remaining_amount) || 0) > 0.01;
            }

            // The line may turn from debit to credit after its list was filled, so refresh the list when it is opened
            $(document).on('select2:opening', '.ref-doc-select', function () {
                const $select = $(this);
                const $row = $select.closest('tr');
                const accData = $row.data('accountData');
                if ($row.find('.adjustment-type-select').val() !== 'so_do' || !accData) return;

                const keepId = $select.val();
                $select.find('option').filter(function () {
                    return this.value && String(this.value) !== String(keepId || '');
                }).remove();
                adjustableOrders($row, accData.sales_orders, keepId).forEach(function (so) {
                    if (String(so.id) === String(keepId || '')) return;
                    const opt = new Option(so.text, so.id, false, false);
                    $(opt).attr('data-remaining-amount', so.remaining_amount).attr('data-unique-no', so.unique_no).attr('data-type', so.type);
                    $select.append(opt);
                });
                syncAllDropdownDisabledStates();
            });

