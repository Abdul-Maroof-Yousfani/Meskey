{{--
    Edit voucher: a saved voucher stays on its Machine Plan. Date, Location, Sub Location, Plant and the
    Machine Plan are shown but cannot be changed (they still submit their values); job orders stay editable.
    The server refuses a changed plan / plant / date as well (ProductionVoucherRequest::validatePlanUnchanged).
    Expects: $lockedPlanId (null = voucher has no plan: nothing is locked)
--}}
@if(!empty($lockedPlanId))
<style>
    select.pv-plan-locked + .select2-container { pointer-events: none; }
    select.pv-plan-locked + .select2-container .select2-selection { background-color: #eef1f4 !important; cursor: not-allowed; }
    select.pv-plan-locked + .select2-container .select2-selection__arrow { display: none; }
    input.pv-plan-locked[readonly] { background-color: #eef1f4; cursor: not-allowed; }
    .pv-plan-lock-note { font-size: 12px; color: #8a5a00; background: #fff4e5; border: 1px solid #f5d29a; border-radius: 8px; padding: 6px 10px; margin-bottom: 10px; }
</style>
<script>
    (function () {
        var LOCKED = '#location_id, #sub_location_id, #plant_id, #machine_plan_setting_id';
        var planId = {{ (int) $lockedPlanId }};

        function lockFields() {
            document.querySelectorAll(LOCKED).forEach(function (el) {
                el.classList.add('pv-plan-locked');
                el.setAttribute('title', 'Machine Plan #' + planId + ' is fixed once the voucher is saved');
            });
            var date = document.querySelector('input[name="prod_date"]');
            if (date) { date.readOnly = true; date.classList.add('pv-plan-locked'); }
            var card = document.getElementById('voucherPlanCard');
            if (card && !document.getElementById('pvPlanLockNote')) {
                var note = document.createElement('div');
                note.id = 'pvPlanLockNote';
                note.className = 'pv-plan-lock-note';
                note.innerHTML = '<i class="ft-lock mr-1"></i> This voucher is saved on <strong>Machine Plan #' + planId + '</strong>: '
                    + 'its date, location, plant and plan cannot be changed. Job orders can still be changed.';
                card.parentNode.insertBefore(note, card);
            }
        }

        // Keyboard / programmatic opening of a locked select2 box is refused too
        document.addEventListener('DOMContentLoaded', function () {
            var $ = window.jQuery;
            lockFields();
            $(document).off('select2:opening.pvPlanLock').on('select2:opening.pvPlanLock', LOCKED, function (e) { e.preventDefault(); });
            $(function () { setTimeout(lockFields, 0); });
        });
    })();
</script>
@endif
