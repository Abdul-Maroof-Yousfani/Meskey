@php
    $result = $workOrder->exposure_result ?? 'success';
    $insectFound = is_null($workOrder->insect_found) ? null : ($workOrder->insect_found ? 'yes' : 'no');
    // A saved result is final (read only); only a reverted un-success result is editable again
    $locked = $workOrder->isExposureResultLocked();
    // View permission only (no manage): nothing editable, no Save
    $readOnly = $readOnly ?? false;
    // Defaults to now until an inspection is saved
    $inspectionDate = $workOrder->inspection_date ? $workOrder->inspection_date->format('Y-m-d') : now()->format('Y-m-d');
    $inspectionTime = $workOrder->inspection_time ? substr($workOrder->inspection_time, 0, 5) : now()->format('H:i');
    $lockedMessage = $workOrder->exposure_result === 'success'
        ? 'This exposure result is saved as Success (final decision) and cannot be edited.'
        : match ($workOrder->exposure_approval_status) {
            'approved' => 'This un-success exposure result is approved and cannot be edited.',
            'rejected' => 'This un-success exposure result is declined and cannot be edited.',
            default => 'This un-success exposure result is under approval and cannot be edited.',
        };
@endphp

{{-- ajaxSubmit2: #ajaxSubmit is the approval form of <x-approval-status> below --}}
<form action="{{ route('fumigation.exposure-alert.update', $workOrder->id) }}" method="POST" id="ajaxSubmit2" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.fumigation.exposure-alert') }}">
    @include('management.fumigation.partials.work_order_chain')

    @if($locked)
        <div class="alert alert-info py-2">{{ $lockedMessage }}</div>
    @endif

    <fieldset @disabled($locked || $readOnly)>
    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Work Order No</label>
                <input type="text" class="form-control" value="{{ $workOrder->work_order_no }}" disabled>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label for="ea_status">Status</label>
                <select class="form-control" id="ea_status" name="exposure_status">
                    @foreach(\App\Models\Fumigation\FumigationWorkOrder::EXPOSURE_RESULTS as $value => $label)
                        <option value="{{ $value }}" {{ $result === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label for="ea_inspection_date">Inspection Date</label>
                <input type="date" class="form-control" id="ea_inspection_date" name="inspection_date"
                    value="{{ $inspectionDate }}" max="{{ now()->format('Y-m-d') }}">
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label for="ea_inspection_time">Inspection Time</label>
                <input type="time" class="form-control" id="ea_inspection_time" name="inspection_time"
                    value="{{ $inspectionTime }}">
            </div>
        </div>
        @if($workOrder->exposure_end_at)
            <div class="col-12">
                <small class="text-muted d-block mb-2">
                    Exposure ended: {{ $workOrder->exposure_end_at->format('d-m-Y h:i A') }}
                </small>
            </div>
        @endif

        {{-- Shown only on Un-Success --}}
        <div class="col-12 ea-unsuccess-fields" style="display: none;">
            <div class="form-group">
                <label class="d-block">Have Insect Found?</label>
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" class="custom-control-input" id="ea_insect_yes" name="insect_found" value="yes"
                        {{ $insectFound === 'yes' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="ea_insect_yes">Yes</label>
                </div>
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" class="custom-control-input" id="ea_insect_no" name="insect_found" value="no"
                        {{ $insectFound === 'no' ? 'checked' : '' }}>
                    <label class="custom-control-label" for="ea_insect_no">No</label>
                </div>
            </div>
        </div>
        <div class="col-12 ea-unsuccess-fields" style="display: none;">
            <div class="form-group">
                <label for="ea_suggestion">Suggestion</label>
                <select class="form-control" id="ea_suggestion" name="suggestion">
                    <option value="">Select Suggestion</option>
                    @foreach(\App\Models\Fumigation\FumigationWorkOrder::EXPOSURE_SUGGESTIONS as $value => $label)
                        <option value="{{ $value }}" {{ $workOrder->exposure_suggestion === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-12">
            <div class="form-group">
                <label for="ea_remarks">Remarks</label>
                <textarea class="form-control" id="ea_remarks" name="remarks" rows="3" maxlength="1000"
                    placeholder="Enter remarks">{{ $workOrder->exposure_remarks }}</textarea>
            </div>
        </div>
    </div>
    </fieldset>

    @unless($locked || $readOnly)
        <div class="row">
            <div class="col-12 text-right">
                {{-- type="button": Success asks for confirmation before the form is submitted --}}
                <button type="button" class="btn btn-primary" id="saveExposureStatus">Save</button>
            </div>
        </div>
    @endunless
</form>

{{-- Approval: only for a saved un-success result --}}
@if($workOrder->exposure_result === 'un-success')
    <div class="row mt-3">
        <div class="col-12">
            <x-approval-status :model="$workOrder" :list-refresh="route('get.fumigation.exposure-alert')" />
        </div>
    </div>
@endif

<script>
    (function () {
        function toggleUnsuccessFields() {
            $('.ea-unsuccess-fields').toggle($('#ea_status').val() === 'un-success');
        }

        $('#ea_status').on('change', toggleUnsuccessFields);
        toggleUnsuccessFields();

        // Success is final: confirm before saving
        $('#saveExposureStatus').on('click', function () {
            var $form = $('#ajaxSubmit2');

            if ($('#ea_status').val() !== 'success') {
                $form.trigger('submit');
                return;
            }

            Swal.fire({
                icon: 'warning',
                title: 'Final Decision',
                text: 'Once saved as Success, this exposure result cannot be edited again. Make sure this is your final decision.',
                showCancelButton: true,
                confirmButtonText: 'Yes, save as Success',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
            }).then(function (result) {
                if (result.isConfirmed) {
                    $form.trigger('submit');
                }
            });
        });
    })();
</script>
