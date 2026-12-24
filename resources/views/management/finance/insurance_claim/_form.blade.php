@php
    $date = fn ($field, $default = '') => optional($claim->$field ?? null)->format('Y-m-d') ?? $default;
    $val = fn ($field) => $claim->$field ?? '';
@endphp
<div class="insurance-claim-form">
    <div class="row form-mar">
        @if ($claim)
            <div class="col-md-4">
                <div class="form-group">
                    <label>Claim No:</label>
                    <input type="text" class="form-control" value="{{ $claim->claim_no }}" disabled />
                </div>
            </div>
        @endif

        <div class="col-md-{{ $claim ? 4 : 6 }}">
            <div class="form-group">
                <label>Policy:<span class="text-danger">*</span></label>
                <select name="insurance_policy_id" class="form-control select2 ic-policy">
                    <option value="">Select Policy</option>
                    @foreach ($policies as $p)
                        <option value="{{ $p->id }}" {{ ($claim->insurance_policy_id ?? null) == $p->id ? 'selected' : '' }}>
                            {{ $p->policy_no }} - {{ $p->insurer->name ?? '' }}
                            ({{ $p->period_from->format('d-m-Y') }} to {{ $p->period_to->format('d-m-Y') }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-{{ $claim ? 4 : 6 }}">
            <div class="form-group">
                <label>Asset:<span class="text-danger">*</span></label>
                <select name="insurance_asset_id" class="form-control ic-asset">
                    <option value="">Select policy first</option>
                </select>
                <small class="text-muted ic-sum-insured"></small>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-group">
                <label>Incident Date:<span class="text-danger">*</span></label>
                <input type="date" name="incident_date" class="form-control" value="{{ $date('incident_date') }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Intimation Date:<span class="text-danger">*</span></label>
                <input type="date" name="intimation_date" class="form-control" value="{{ $date('intimation_date', now()->format('Y-m-d')) }}" />
                <small class="text-muted">Date the insurer was informed.</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Claim Amount:<span class="text-danger">*</span></label>
                <input type="number" name="claim_amount" class="form-control" step="0.01" min="0" value="{{ $val('claim_amount') }}" />
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Loss Description:<span class="text-danger">*</span></label>
                <textarea name="loss_description" class="form-control" rows="3"
                    placeholder="What happened, cause and extent of damage">{{ $val('loss_description') }}</textarea>
            </div>
        </div>

        <div class="col-md-12"><h6 class="mb-1 border-bottom pb-1">Survey &amp; Settlement</h6></div>

        <div class="col-md-4">
            <div class="form-group">
                <label>Status:<span class="text-danger">*</span></label>
                <select name="status" class="form-control">
                    @foreach ($statuses as $v => $label)
                        <option value="{{ $v }}" {{ ($claim->status ?? 'intimated') === $v ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Insurer Claim Ref:</label>
                <input type="text" name="insurer_claim_ref" class="form-control" maxlength="100" value="{{ $val('insurer_claim_ref') }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Surveyor:</label>
                <input type="text" name="surveyor_name" class="form-control" maxlength="255" value="{{ $val('surveyor_name') }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Survey Date:</label>
                <input type="date" name="survey_date" class="form-control" value="{{ $date('survey_date') }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Approved Amount:</label>
                <input type="number" name="approved_amount" class="form-control" step="0.01" min="0" value="{{ $val('approved_amount') }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Settled Amount:</label>
                <input type="number" name="settled_amount" class="form-control" step="0.01" min="0" value="{{ $val('settled_amount') }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Settlement Date:</label>
                <input type="date" name="settlement_date" class="form-control" value="{{ $date('settlement_date') }}" />
            </div>
        </div>
        <div class="col-md-8">
            <div class="form-group">
                <label>Documents (survey report, photos, letters):</label>
                <input type="file" name="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" />
                @if ($claim && $claim->attachment)
                    <small>Current: <a href="{{ $claim->attachment_url }}" target="_blank">{{ $claim->attachment_name ?: 'View file' }}</a> (choose a file to replace)</small>
                @endif
            </div>
        </div>
        <div class="col-md-12">
            <div class="form-group">
                <label>Remarks:</label>
                <textarea name="remarks" class="form-control" rows="2">{{ $val('remarks') }}</textarea>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        const $wrap = $('.insurance-claim-form').last();
        const policyAssets = @json($policyAssets);
        const savedAssetId = @json($claim->insurance_asset_id ?? null);
        const $asset = $wrap.find('.ic-asset');

        $wrap.find('.select2').select2();

        // Only assets covered by the selected policy
        function fillAssets(keep) {
            const list = policyAssets[$wrap.find('.ic-policy').val()] || [];
            $asset.find('option').remove();
            $asset.append($('<option>', { value: '', text: list.length ? 'Select Asset' : 'Select policy first' }));
            list.forEach(a => $asset.append($('<option>', { value: a.id, text: a.name, 'data-sum': a.sum_insured })));
            $asset.val(keep && savedAssetId ? String(savedAssetId) : '');
            showSum();
        }

        function showSum() {
            const sum = $asset.find(':selected').data('sum');
            $wrap.find('.ic-sum-insured').text(sum ? 'Sum insured: ' + Number(sum).toLocaleString('en-US', { minimumFractionDigits: 2 }) : '');
        }

        $wrap.on('change', '.ic-policy', () => fillAssets(false));
        $wrap.on('change', '.ic-asset', showSum);
        fillAssets(true);
    });
</script>
