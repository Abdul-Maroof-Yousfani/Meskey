<form action="{{ route('category.store') }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    <input type="hidden" id="listRefresh" value="{{ route('get.category') }}" />

    <div class="row form-mar">
        <div class="col-xs-12 col-sm-12 col-md-12">
            <div class="form-group ">
                <label>Category Type</label>
                <select class="form-control select2" name="category_type">
                    <option value="">Select Category Type</option>
                    <option value="raw_finish" selected>Raw / Finish</option>
                    <option value="general_items">General Item</option>
                </select>
            </div>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-12">
            <div class="form-group ">
                <label>Parent Category <small>(Optional)</small></label>
                <select class="form-control select2" name="parent_id">
                    <option value="">Select Parent Category</option>
                    @foreach ($categories as $category)
                        <option value="{{$category->id}}" data-type="{{$category->category_type}}">{{$category->name}}</option>
                    @endforeach

                </select>
            </div>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-12">
            <div class="form-group ">
                <label>Name:</label>
                <input type="text" name="name" placeholder="Name" class="form-control" autocomplete="off" />
            </div>
        </div>

    </div>
    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Save</button>
        </div>
    </div>
</form>

<script>
    // Searchable dropdowns (Select2) for this form
    $('#ajaxSubmit select.select2').not('.select2-hidden-accessible').select2({ width: '100%' });

    // Parent Category: show only categories of the selected Category Type
    (function () {
        var $form = $('#ajaxSubmit');
        var $type = $form.find('select[name="category_type"]');
        var $parent = $form.find('select[name="parent_id"]');
        var $allOptions = $parent.find('option[value!=""]').clone();

        function filterParentsByType() {
            var type = $type.val();
            var current = $parent.val();
            $parent.find('option[value!=""]').remove();
            $allOptions.filter(function () {
                return !type || $(this).data('type') === type;
            }).clone().appendTo($parent);
            var keep = current && $parent.find('option[value="' + current + '"]').length;
            $parent.val(keep ? current : '').trigger('change.select2');
        }

        $type.on('change', filterParentsByType);
        filterParentsByType();
    })();
</script>
