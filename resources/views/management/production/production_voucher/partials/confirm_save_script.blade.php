{{--
    Production Voucher save: a confirmation popup shows Total Input, Total Output and the Difference;
    the voucher is saved only on "Yes". Used by create + edit (included after the page scripts, so the
    page's own output-row validation runs first and an invalid form never reaches the popup).
--}}
<script>
    $(function () {
        var $form = $('#ajaxSubmit');
        if (!$form.length) return;

        function num(v) { return parseFloat(v) || 0; }
        function kg(v) {
            return num(v).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' KG';
        }

        // Bound directly on the form: runs before the global AJAX save (bound on document)
        $form.off('submit.pvConfirm').on('submit.pvConfirm', function (e) {
            if ($form.data('pvConfirmed')) {
                $form.removeData('pvConfirmed'); // confirmed: let the normal save go on
                return true;
            }

            e.preventDefault();
            e.stopImmediatePropagation();
            e.stopPropagation();

            if (typeof window.calculateNetTotalInput === 'function') window.calculateNetTotalInput();
            var input = num($('input[name="net_total_input"]').val());
            var output = num($('input[name="net_total_output"]').val());
            var diff = Math.round((input - output) * 100) / 100;
            $('#net_difference').val(diff.toFixed(2));

            // Same rule as the server: output can't be more than input
            if (output > input) {
                if (window.toastr) toastr.error('Total input must be greater than or equal to total output (Total Output: ' + kg(output) + ')');
                return false;
            }

            var html =
                '<table class="table table-sm table-bordered mb-0 text-left" style="font-size: 14px;">' +
                    '<tr><th class="bg-light" style="width: 55%;">Total Input</th><td class="text-right font-weight-bold">' + kg(input) + '</td></tr>' +
                    '<tr><th class="bg-light">Total Output</th><td class="text-right font-weight-bold">' + kg(output) + '</td></tr>' +
                    '<tr><th class="bg-light">Difference (Input - Output)</th><td class="text-right font-weight-bold ' + (diff > 0 ? 'text-danger' : 'text-success') + '">' + kg(diff) + '</td></tr>' +
                '</table>';

            // The voucher's Machine Plan cannot be changed once it is saved
            var planSel = document.getElementById('machine_plan_setting_id');
            var planId = planSel && planSel.value ? planSel.value : '';
            if (planId) {
                var isEdit = !!$form.find('input[name="_method"][value="PUT"], input[name="_method"][value="put"]').length;
                html += '<div class="alert alert-warning text-left mt-2 mb-0 py-2" style="font-size: 13px;"><i class="ft-lock mr-1"></i>'
                    + (isEdit
                        ? 'This voucher is saved on <strong>Machine Plan #' + planId + '</strong>; the plan cannot be changed.'
                        : 'This voucher will be saved on <strong>Machine Plan #' + planId + '</strong>. Once saved, the Machine Plan cannot be changed (only job orders can).')
                    + '</div>';
            }

            if (typeof Swal === 'undefined') {
                if (window.confirm('Total Input: ' + kg(input) + '\nTotal Output: ' + kg(output) + '\nDifference: ' + kg(diff) + '\n\nSave this Production Voucher?')) {
                    $form.data('pvConfirmed', true).trigger('submit');
                }
                return false;
            }

            Swal.fire({
                title: 'Save Production Voucher?',
                html: html,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, save it',
                cancelButtonText: 'No',
                reverseButtons: true,
                focusCancel: true
            }).then(function (result) {
                if (result.isConfirmed || result.value === true) {
                    $form.data('pvConfirmed', true).trigger('submit');
                }
            });
            return false;
        });
    });
</script>
