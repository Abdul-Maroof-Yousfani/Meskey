{{--
    Job Order specification lock (server enforces the same rule in JobOrderSpecLock):
      mode 'jor' -> specs frozen to the Job Order Request (read-only)
      mode 'eo'  -> specs of the Export Order; a value can be lowered but not raised
      mode null  -> free
--}}
<script>
    (function () {
        window.jobOrderSpecLock = { mode: null, source: null, specs: [] };

        function isNum(v) {
            return v !== null && v !== '' && !isNaN(v) && isFinite(v);
        }

        window.setJobOrderSpecLock = function (lock) {
            window.jobOrderSpecLock = (lock && lock.mode) ? lock : { mode: null, source: null, specs: [] };
            window.applyJobOrderSpecLock();
        };

        // Apply the lock to the rows currently shown in #productSpecs
        window.applyJobOrderSpecLock = function () {
            var lock = window.jobOrderSpecLock;
            var $box = $('#productSpecs');
            var refByType = {};
            (lock.specs || []).forEach(function (s) { refByType[String(s.product_slab_type_id)] = s; });

            $box.find('.spec-lock-note').remove();

            $box.find('tbody tr').each(function () {
                var $row = $(this);
                var typeId = String($row.find('input[name$="[product_slab_type_id]"]').val() || '');
                var $value = $row.find('.spec-value-input');
                var $type = $row.find('select[name$="[value_type]"]');

                // reset
                $value.prop('readonly', false).removeAttr('data-max').removeClass('is-invalid');
                $type.prop('disabled', false);
                $row.find('.spec-lock-hidden, .spec-lock-hint').remove();

                if (!lock.mode) return;
                var ref = refByType[typeId];

                // value type always follows the source and is not editable
                if (ref) $type.val(ref.value_type || 'min');
                $type.prop('disabled', true)
                    .after($('<input type="hidden" class="spec-lock-hidden">').attr('name', $type.attr('name')).val($type.val()));

                if (lock.mode === 'jor' || !ref || !isNum(ref.spec_value)) {
                    $value.prop('readonly', true);
                    return;
                }

                // Export Order: may lower, not raise
                $value.attr('data-max', ref.spec_value);
                $value.closest('.input-group').after(
                    $('<small class="text-muted spec-lock-hint d-block">').text('Max: ' + ref.spec_value + ' (Export Order)')
                );
            });

            // if (lock.mode) {
            //     var msg = lock.mode === 'jor'
            //         ? '<i class="ft-lock mr-1"></i>Specifications are frozen as per Job Order Request <strong></strong> and cannot be changed.'
            //         : '<i class="ft-alert-triangle mr-1"></i>Specifications are as per Export Order <strong></strong>. You can lower a value, but not increase it.';
            //     var $note = $('<div class="alert alert-info py-1 mb-2 spec-lock-note">').html(msg);
            //     $note.find('strong').text(lock.source || '');
            //     $box.prepend($note);
            // }
        };

        function specAlert(msg) {
            if (window.toastr) { toastr.clear(); toastr.warning(msg); } else { alert(msg); }
        }

        // Checked while typing (not on blur): above max or not a number -> alert and reset to the max
        function checkMax($input) {
            var max = $input.attr('data-max');
            if (max === undefined) return true;
            var val = $.trim($input.val());

            // empty / still typing ("-", ".") -> just mark, no alert yet
            if (val === '' || val === '-' || val === '.') {
                $input.addClass('is-invalid');
                return false;
            }
            if (!isNum(val)) {
                $input.val(max).removeClass('is-invalid');
                specAlert('Only numbers are allowed. Max ' + max + ' (Export Order).');
                return false;
            }
            if (parseFloat(val) > parseFloat(max)) {
                $input.val(max).removeClass('is-invalid');
                specAlert('Value cannot be more than ' + max + ' (Export Order). You can only lower it.');
                return false;
            }
            $input.removeClass('is-invalid');
            return true;
        }

        $(document).off('change.specLock');
        $(document).off('input.specLock').on('input.specLock', '#productSpecs .spec-value-input[data-max]', function () {
            checkMax($(this));
        });
    })();
</script>
