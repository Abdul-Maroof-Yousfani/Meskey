<form action="{{ route('power-breakdown.store') }}" method="POST" id="ajaxSubmit" class="pb-form" autocomplete="off">
    @csrf
    <input type="hidden" id="listRefresh" value="{{ route('get.power-breakdown') }}" />

    <div class="row form-mar">
        <div class="col-md-5">
            <div class="form-group">
                <label>Production Voucher: <span class="text-danger">*</span></label>
                <select name="production_voucher_id" id="pb_voucher" class="form-control select2" required>
                    <option value="">Select Production Voucher</option>
                    @foreach ($productionVouchers as $pv)
                        <option value="{{ $pv->id }}">
                            {{ $pv->prod_no }} -- {{ $pv->prod_date ? \Carbon\Carbon::parse($pv->prod_date)->format('d M Y') : '' }}
                            -- {{ number_format($pv->produced_qty_kg, 2) }} kg
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div id="pb_sections">
        <div class="pb-empty text-muted text-center py-4">Select a Production Voucher to enter the power breakdown.</div>
    </div>

    <div class="form-group">
        <label>Remarks:</label>
        <textarea name="remarks" class="form-control" rows="2" placeholder="Remarks"></textarea>
    </div>

    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Save</button>
        </div>
    </div>
</form>

@include('management.production.power_breakdown.partials.assets')

<script>
    $(function () {
        var $pv = $('#pb_voucher');
        $pv.select2({ dropdownParent: $pv.closest('.modal-sidebar, .modal').length ? $pv.closest('.modal-sidebar, .modal') : $(document.body) });

        // Voucher selected: load one section per power supply + its plant breakdowns
        $pv.on('change', function () {
            var id = $(this).val();
            var $box = $('#pb_sections');
            if (!id) {
                $box.html('<div class="pb-empty text-muted text-center py-4">Select a Production Voucher to enter the power breakdown.</div>');
                return;
            }
            $box.html('<div class="text-center py-4"><span class="spinner-border spinner-border-sm mr-1"></span> Loading...</div>');
            $.get(@json(route('power-breakdown.sections')), { production_voucher_id: id })
                .done(function (res) {
                    $box.html(res.html);
                    pbCalcAll();
                })
                .fail(function () {
                    $box.html('<div class="alert alert-danger">Could not load the voucher details. Please try again.</div>');
                });
        });
    });
</script>
