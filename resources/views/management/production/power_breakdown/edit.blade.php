<form action="{{ route('power-breakdown.update', $powerBreakdown->id) }}" method="POST" id="ajaxSubmit" class="pb-form" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.power-breakdown') }}" />

    <div id="pb_sections">
        @if ($voucher)
            {!! $sectionsHtml !!}
        @else
            <div class="alert alert-warning">The Production Voucher of this record no longer exists.</div>
        @endif
    </div>

    <div class="form-group">
        <label>Remarks:</label>
        <textarea name="remarks" class="form-control" rows="2" placeholder="Remarks">{{ $powerBreakdown->remarks }}</textarea>
    </div>

    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Save</button>
            <a href="{{ route('power-breakdown.print', $powerBreakdown->id) }}" target="_blank"
                class="btn btn-info position-relative top-1 pb-print-btn d-none"><i class="ft-printer mr-1"></i>Print</a>
        </div>
    </div>
</form>

@include('management.production.power_breakdown.partials.assets')

<script>
    $(function () { pbCalcAll(); });
    // Print button only in view mode (view mode removes the submit button)
    setTimeout(function () {
        var $f = $('.pb-form').last();
        if (!$f.find('[type="submit"]').length) $f.find('.pb-print-btn').removeClass('d-none');
    }, 0);
</script>
