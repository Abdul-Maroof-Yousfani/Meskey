<div class="row bottom-button-bar">
    <div class="col-12">
        <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
        @isset($label)
            <button type="submit" class="btn btn-primary submitbutton">{{ $label }}</button>
        @endisset
    </div>
</div>
