<form action="{{ route('fumigation.request.store') }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    <input type="hidden" id="listRefresh" value="{{ route('get.fumigation.request') }}">

    <div class="row form-mar">
        <div class="col-md-6">
            <div class="form-group">
                <label>Request No</label>
                <input type="text" class="form-control" id="fr_request_no" value="{{ $requestNo }}" disabled>
                <small class="text-muted">Final number is assigned on save.</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label for="fr_request_date">Request Date</label>
                <input type="date" class="form-control" id="fr_request_date" name="request_date" value="{{ $requestDate }}">
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-group">
                <label for="fr_company_location">Location</label>
                <select class="form-control select2" id="fr_company_location" name="company_location_id">
                    <option value="">Select Location</option>
                    @foreach($companyLocations as $location)
                        <option value="{{ $location->id }}" {{ $companyLocations->count() === 1 ? 'selected' : '' }}>
                            {{ $location->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label for="fr_sub_location">Sub Location</label>
                <select class="form-control select2" id="fr_sub_location" name="arrival_location_id">
                    <option value="">Select Sub Location</option>
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label for="fr_gala">Gala</label>
                <select class="form-control select2" id="fr_gala" name="arrival_sub_location_id">
                    <option value="">Select Gala</option>
                </select>
            </div>
        </div>

        <div class="col-md-8">
            <div class="form-group">
                <label for="fr_commodity">Commodity</label>
                <select class="form-control select2" id="fr_commodity" name="product_id">
                    <option value="">Select Commodity</option>
                    @foreach($commodities as $commodity)
                        <option value="{{ $commodity->id }}">{{ $commodity->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label for="fr_quantity_mt">QTY (MT)</label>
                <input type="number" class="form-control" id="fr_quantity_mt" name="quantity_mt"
                    min="0" step="0.01" placeholder="0.00">
            </div>
        </div>

        <div class="col-12">
            <div class="form-group">
                <label for="fr_remarks">Remarks</label>
                <textarea class="form-control" id="fr_remarks" name="remarks" rows="3" maxlength="1000"
                    placeholder="Enter remarks"></textarea>
            </div>
        </div>
    </div>

    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Generate Request</button>
        </div>
    </div>
</form>

<script>
    (function () {
        $('.select2').select2();

        var optionsUrl = @json(route('fumigation.request.location-options'));
        var galas = [];

        function fillSelect($select, items, placeholder) {
            $select.empty().append(new Option(placeholder, ''));
            items.forEach(function (item) { $select.append(new Option(item.name, item.id)); });
            $select.val('').trigger('change');
        }

        // Location -> its sub locations and galas
        $('#fr_company_location').on('change', function () {
            var id = $(this).val();
            galas = [];
            fillSelect($('#fr_sub_location'), [], 'Select Sub Location');
            fillSelect($('#fr_gala'), [], 'Select Gala');
            if (!id) return;

            $.get(optionsUrl, { company_location_id: id }).done(function (res) {
                galas = res.galas || [];
                fillSelect($('#fr_sub_location'), res.sub_locations || [], 'Select Sub Location');
            });
        });

        // Sub location -> only its galas
        $('#fr_sub_location').on('change', function () {
            var id = String($(this).val() || '');
            fillSelect($('#fr_gala'), galas.filter(function (g) { return String(g.arrival_location_id) === id; }), 'Select Gala');
        });

        // The number depends on the date; the final one is made on save
        $('#fr_request_date').on('change', function () {
            $('#fr_request_no').val('Assigned on save');
        });

        if ($('#fr_company_location').val()) {
            $('#fr_company_location').trigger('change');
        }
    })();
</script>
