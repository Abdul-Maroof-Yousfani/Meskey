<div class="card border mb-1 bl-security-row">
    <div class="card-body p-2">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <strong>Security #<span class="bl-sec-no">1</span></strong>
            <button type="button" class="btn btn-sm btn-outline-danger bl-remove-security" title="Remove">
                <i class="ft-x"></i>
            </button>
        </div>

        @if ($sec)
            <input type="hidden" name="securities[{{ $index }}][id]" value="{{ $sec->id }}" />
        @endif

        <div class="row">
            <div class="col-md-12">
                <div class="form-group mb-1">
                    <label>Insured Asset:<span class="text-danger">*</span></label>
                    <select name="securities[{{ $index }}][insurance_asset_id]" class="form-control bl-sec-asset">
                        <option value="">Select Insured Asset</option>
                        @foreach ($assets as $asset)
                            @php
                                $covers = $asset->activeCover;
                                $coverText = $covers->isEmpty()
                                    ? 'No active insurance'
                                    : 'Policy # ' . $covers->pluck('policy.policy_no')->implode(', ')
                                        . ' till ' . $covers->max('policy.period_to')->format('d-m-Y');
                            @endphp
                            <option value="{{ $asset->id }}" data-name="{{ $asset->name }}"
                                data-value="{{ (float) ($covers->sum('sum_insured') ?: $asset->market_value) }}"
                                {{ ($sec->insurance_asset_id ?? null) == $asset->id ? 'selected' : '' }}>
                                {{ $asset->asset_code }} - {{ $asset->name }} ({{ $coverText }})
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Only assets with an active insurance policy are listed.</small>
                </div>
            </div>

            <div class="col-md-12">
                <div class="form-group mb-1">
                    <label>Security:<span class="text-danger">*</span></label>
                    <input type="text" name="securities[{{ $index }}][description]" class="form-control bl-sec-desc"
                        maxlength="255" placeholder="e.g. Property documents, FDR, Stock pledge"
                        value="{{ $sec->description ?? '' }}" />
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group mb-1">
                    <label>Value:<span class="text-danger">*</span></label>
                    <input type="number" name="securities[{{ $index }}][value]" class="form-control bl-sec-value"
                        step="0.01" min="0" placeholder="Security Value" value="{{ $sec->value ?? '' }}" />
                </div>
            </div>

            <div class="col-md-6">
                <div class="form-group mb-1">
                    <label>Attachment:</label>
                    <input type="file" name="securities[{{ $index }}][attachment]" class="form-control"
                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" />
                    @if ($sec && $sec->attachment)
                        <small>
                            Current: <a href="{{ $sec->attachment_url }}" target="_blank">{{ $sec->attachment_name ?: 'View file' }}</a>
                            (choose a file to replace)
                        </small>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
