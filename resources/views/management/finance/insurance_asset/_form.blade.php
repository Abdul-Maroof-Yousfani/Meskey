<div class="insurance-asset-form">
    <div class="row form-mar">
        @if ($asset)
            <div class="col-md-12">
                <div class="form-group">
                    <label>Asset Code:</label>
                    <input type="text" class="form-control" value="{{ $asset->asset_code }}" disabled />
                </div>
            </div>
        @endif

        <div class="col-md-6">
            <div class="form-group">
                <label>Category:<span class="text-danger">*</span></label>
                <select name="category" class="form-control ia-category">
                    <option value="">Select Category</option>
                    @foreach ($categories as $val => $label)
                        <option value="{{ $val }}" {{ ($asset->category ?? '') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Existing record from the system (plant, machine, location, godown) --}}
        <div class="col-md-6 ia-source-wrap" style="display:none;">
            <div class="form-group">
                <label>Pick from System:</label>
                <select name="source_id" class="form-control ia-source">
                    <option value="">Not in system / enter manually</option>
                </select>
                <small class="text-muted">Records already added in Asset Setup are not shown.</small>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Asset Name:<span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control ia-name" maxlength="255"
                    placeholder="e.g. Head Office Building, Toyota Hilux" value="{{ $asset->name ?? '' }}" />
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Location:</label>
                <select name="company_location_id" class="form-control ia-location">
                    <option value="">Select Location</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" {{ ($asset->company_location_id ?? null) == $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Registration / Serial No:</label>
                <input type="text" name="registration_no" class="form-control" maxlength="100"
                    placeholder="Vehicle no, engine or serial no" value="{{ $asset->registration_no ?? '' }}" />
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Purchase Value:</label>
                <input type="number" name="purchase_value" class="form-control" step="0.01" min="0"
                    value="{{ $asset->purchase_value ?? '' }}" />
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Market Value:<span class="text-danger">*</span></label>
                <input type="number" name="market_value" class="form-control" step="0.01" min="0"
                    placeholder="Current value, base of insurance" value="{{ $asset->market_value ?? '' }}" />
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Valuation Date:</label>
                <input type="date" name="valuation_date" class="form-control"
                    value="{{ optional($asset->valuation_date ?? null)->format('Y-m-d') ?? now()->format('Y-m-d') }}" />
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Description:</label>
                <textarea name="description" class="form-control" rows="2">{{ $asset->description ?? '' }}</textarea>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Status:<span class="text-danger">*</span></label>
                <select name="status" class="form-control">
                    @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $val => $label)
                        <option value="{{ $val }}" {{ ($asset->status ?? 'active') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        const $wrap = $('.insurance-asset-form').last();
        const sources = @json($sources);
        const savedSourceId = @json($asset->source_id ?? null);
        const $source = $wrap.find('.ia-source');

        function fillSources(keepSelected) {
            const list = sources[$wrap.find('.ia-category').val()] || null;
            $wrap.find('.ia-source-wrap').toggle(!!list);
            $source.find('option:not(:first)').remove();
            (list || []).forEach(function(r) {
                $source.append($('<option>', {
                    value: r.id,
                    text: r.name,
                    'data-name': r.name,
                    'data-location': r.location_id || ''
                }));
            });
            $source.val(keepSelected && savedSourceId ? String(savedSourceId) : '');
        }

        $wrap.on('change', '.ia-category', () => fillSources(false));

        // Picking a record fills name and location
        $wrap.on('change', '.ia-source', function() {
            const $opt = $(this).find(':selected');
            if (!$opt.val()) return;
            $wrap.find('.ia-name').val($opt.data('name'));
            if ($opt.data('location')) {
                $wrap.find('.ia-location').val(String($opt.data('location')));
            }
        });

        fillSources(true);
    });
</script>
