<form action="{{ route('master-bank-employee.store') }}" method="POST" id="ajaxSubmit" autocomplete="off"
    class="bank-employee-form">
    @csrf
    <input type="hidden" id="listRefresh" value="{{ route('get.master-bank') }}" />

    <div class="row form-mar">
        <div class="col-md-12">
            <div class="form-group">
                <label>Bank:<span class="text-danger">*</span></label>
                <select name="master_bank_id" class="form-control select2 be-bank">
                    <option value="">Select Bank</option>
                    @foreach ($banks as $bank)
                        <option value="{{ $bank->id }}">
                            {{ $bank->name }}{{ $bank->short_name ? ' (' . $bank->short_name . ')' : '' }}
                        </option>
                    @endforeach
                </select>
                <small class="text-muted">Employees already saved for the bank are loaded below.</small>
            </div>
        </div>

        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <h6 class="mb-0">Bank Employees<span class="text-danger">*</span></h6>
                <button type="button" class="btn btn-sm btn-outline-primary be-add">
                    <i class="ft-plus"></i> Add More
                </button>
            </div>
            <div class="be-list"></div>
            <div class="be-removed"></div>
        </div>
    </div>

    {{-- Template for new rows --}}
    <template class="be-template">
        <div class="card border mb-1 be-row">
            <div class="card-body p-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong>Employee #<span class="be-no">1</span></strong>
                    <button type="button" class="btn btn-sm btn-outline-danger be-remove" title="Remove">
                        <i class="ft-x"></i>
                    </button>
                </div>
                <input type="hidden" name="employees[__INDEX__][id]" class="be-id" />
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group mb-1">
                            <label>Name:<span class="text-danger">*</span></label>
                            <input type="text" name="employees[__INDEX__][name]" class="form-control be-name"
                                maxlength="255" placeholder="Employee Name" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group mb-1">
                            <label>Number:</label>
                            <input type="text" name="employees[__INDEX__][phone]" class="form-control be-phone"
                                maxlength="30" placeholder="e.g. 0300-1234567" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group mb-1">
                            <label>Designation:</label>
                            <input type="text" name="employees[__INDEX__][designation]"
                                class="form-control be-designation" maxlength="255" placeholder="e.g. Branch Manager" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Save</button>
        </div>
    </div>
</form>

<script>
    $(document).ready(function() {
        const $form = $('.bank-employee-form').last();
        const $list = $form.find('.be-list');
        const $removed = $form.find('.be-removed');
        const template = $form.find('.be-template').html();
        const savedEmployees = @json($savedEmployees);
        let nextIndex = 0;

        $form.find('.select2').select2();

        function renumber() {
            $list.find('.be-row').each(function(i) {
                $(this).find('.be-no').text(i + 1);
            });
        }

        function addRow(emp = {}) {
            const $row = $(template.replace(/__INDEX__/g, nextIndex++).trim());
            $row.find('.be-id').val(emp.id || '');
            $row.find('.be-name').val(emp.name || '');
            $row.find('.be-phone').val(emp.phone || '');
            $row.find('.be-designation').val(emp.designation || '');
            $list.append($row);
            renumber();
        }

        // Load the bank's saved employees; keep new rows the user already typed
        $form.on('change', '.be-bank', function() {
            $removed.empty();
            const $typed = $list.find('.be-row').filter(function() {
                const hasText = ['.be-name', '.be-phone', '.be-designation']
                    .some((s) => $(this).find(s).val().trim() !== '');
                return !$(this).find('.be-id').val() && hasText;
            }).detach();

            $list.empty();
            (savedEmployees[$(this).val()] || []).forEach((emp) => addRow(emp));
            $list.append($typed);
            if (!$list.find('.be-row').length) addRow();
            renumber();
        });

        $form.on('click', '.be-add', () => addRow());
        $form.on('click', '.be-remove', function() {
            const $row = $(this).closest('.be-row');
            const id = $row.find('.be-id').val();
            if (id) {
                $removed.append($('<input>', { type: 'hidden', name: 'removed_ids[]', value: id }));
            }
            $row.remove();
            renumber();
        });

        addRow();
    });
</script>
