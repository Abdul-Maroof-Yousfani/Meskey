            {{-- Included inside the JV page script (create + edit). Receiving mode SO / DO lists: only orders that can be adjusted. --}}
            // The lists don't guess a side: every order shows what it can give (Rem) and what it can still take (Can Receive).
            // The side is chosen when an order is picked (setRowDebitAmount), from what that order can do.
            function formatJvAmount(value) {
                return (parseFloat(value) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function bothAmountsText(item) {
                const pattern = /\(Can Receive: Rs\. [^)]*\)/;
                if (item.credit_text && pattern.test(item.credit_text)) {
                    return item.credit_text.replace(pattern, `(Rem: Rs. ${formatJvAmount(item.remaining_amount)} | Can Receive: Rs. ${formatJvAmount(item.credit_room)})`);
                }
                return item.text;
            }

            // Orders that can give or take something. The one already picked on the line always stays.
            function adjustableOrders($row, items, keepId) {
                return (items || []).filter(function (item) {
                    if (keepId && String(keepId) === String(item.id)) return true;
                    return (parseFloat(item.remaining_amount) || 0) > 0.01 || (parseFloat(item.credit_room) || 0) > 0.01;
                }).map(function (item) {
                    return Object.assign({}, item, { text: bothAmountsText(item) });
                });
            }

            // Direct SO option of the DO list, hidden when the SO can neither give nor take
            function canUseDirectSo($row, res) {
                return (parseFloat(res.so_remaining_amount) || 0) > 0.01 || (parseFloat(res.so_credit_room) || 0) > 0.01;
            }

            function directSoText(res) {
                return `Direct SO (Rem: Rs. ${formatJvAmount(res.so_remaining_amount)} | Can Receive: Rs. ${formatJvAmount(res.so_credit_room)})`;
            }

            // Rebuild the SO list when it is opened (the edit page fills it on the server), keeping the one picked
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
