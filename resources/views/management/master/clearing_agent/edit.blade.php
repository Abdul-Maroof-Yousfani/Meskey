<form action="{{ route('clearing-agent.update', $clearingAgent->id) }}" method="POST" id="ajaxSubmit"
    autocomplete="off" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.clearing-agent') }}" />

    <div class="row">
        <div class="col-12">
            <h6 class="header-heading-sepration">
                Clearing Agent Detail
            </h6>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-8">
            <div class="form-group">
                <label><span class="text-danger required-asterisk">*</span> Clearing Agent Name:</label>
                <input type="text" name="name" value="{{ old('name', $clearingAgent->name) }}"
                    placeholder="Clearing Agent Name" class="form-control" autocomplete="off" />
            </div>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-4">
            <div class="form-group">
                <label><span class="text-danger required-asterisk">*</span> Rate:</label>
                <input type="number" name="rate" value="{{ old('rate', $clearingAgent->rate) }}"
                    placeholder="Rate" class="form-control" step="0.01" min="0" autocomplete="off" />
            </div>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-4">
            <div class="form-group">
                <label><span class="text-danger required-asterisk">*</span> Rate Type:</label>
                <select name="rate_type" class="form-control">
                    @foreach (\App\Models\Master\ClearingAgent::RATE_TYPES as $value => $label)
                        <option value="{{ $value }}" {{ old('rate_type', $clearingAgent->rate_type ?? 'per_container') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-xs-6 col-sm-6 col-md-6">
            <div class="form-group">
                <label>NTN#: <small>(Optional)</small></label>
                <input type="text" name="ntn" value="{{ old('ntn', $clearingAgent->ntn) }}" placeholder="NTN No"
                    class="form-control" autocomplete="off" />
            </div>
        </div>
        <div class="col-xs-6 col-sm-6 col-md-6">
            <div class="form-group">
                <label>STN#: <small>(Optional)</small></label>
                <input type="text" name="stn" value="{{ old('stn', $clearingAgent->stn) }}" placeholder="STN No"
                    class="form-control" />
            </div>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-12">
            <div id="card-container" class="mb-4">
                @if (count($clearingAgent->companyBankDetails) > 0)
                    @foreach ($clearingAgent->companyBankDetails as $index => $bank)
                        <div class="clonecard border-1">
                            <hr>
                            <div class="row">
                                <div class="col-xs-6 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <label>Bank Name:</label>
                                        <input type="text" name="company_bank_name[]"
                                            value="{{ old('company_bank_name.' . $index, $bank->bank_name) }}"
                                            placeholder="Bank Name" class="form-control" autocomplete="off" />
                                    </div>
                                </div>
                                <div class="col-xs-6 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <label>Branch Name:</label>
                                        <input type="text" name="company_branch_name[]"
                                            value="{{ old('company_branch_name.' . $index, $bank->branch_name) }}"
                                            placeholder="Branch Name" class="form-control" autocomplete="off" />
                                    </div>
                                </div>
                                <div class="col-xs-6 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <label>Branch Code:</label>
                                        <input type="text" name="company_branch_code[]"
                                            value="{{ old('company_branch_code.' . $index, $bank->branch_code) }}"
                                            placeholder="Branch Code" class="form-control" autocomplete="off" />
                                    </div>
                                </div>
                                <div class="col-xs-6 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <label>Account Title:</label>
                                        <input type="text" name="company_account_title[]"
                                            value="{{ old('company_account_title.' . $index, $bank->account_title) }}"
                                            placeholder="Account Title" class="form-control" autocomplete="off" />
                                    </div>
                                </div>
                                <div class="col-xs-12 col-sm-12 col-md-12">
                                    <div class="form-group">
                                        <label>Account Number:</label>
                                        <input type="text" name="company_account_number[]"
                                            value="{{ old('company_account_number.' . $index, $bank->account_number) }}"
                                            placeholder="Account number" class="form-control" autocomplete="off" />
                                    </div>
                                </div>
                                <div class="col-xs-2 col-sm-2 col-md-2 d-flex align-items-end">
                                    <div>
                                        @if ($index === 0)
                                            <button type="button" class="btn btn-warning btn-icon add-more mr-1"><i
                                                    class="fa fa-plus"></i></button>
                                        @endif
                                        <button type="button" class="btn btn-danger btn-icon remove-card mr-1"><i
                                                class="fa fa-trash"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>

    <div class="row d-none">
        <div class="col-xs-12 col-sm-12 col-md-12">
            <div class="form-group">
                <label>Link Existing Account:</label>
                <select name="account_id" class="form-control">
                    <option value="">-- Create New Account --</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}"
                            {{ $clearingAgent->account_id == $account->id ? 'selected' : '' }}>
                            {{ $account->name }} ({{ $account->unique_no }})
                        </option>
                    @endforeach
                </select>
                <small class="text-muted">Select an existing account or leave blank to keep current/new one</small>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <h6 class="header-heading-sepration">
                Owner Detail
            </h6>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-12">
            <div class="form-group">
                <label><span class="text-danger required-asterisk">*</span>Owner Name:</label>
                <input type="text" name="owner_name" value="{{ old('owner_name', $clearingAgent->owner_name) }}"
                    placeholder="Owner Name" class="form-control" autocomplete="off" />
            </div>
        </div>
        <div class="col-xs-6 col-sm-6 col-md-6">
            <div class="form-group">
                <label><span class="text-danger required-asterisk">*</span>Owner Mobile No:</label>
                <input type="text" name="owner_mobile_no" placeholder="03001234567"
                    value="{{ old('owner_mobile_no', $clearingAgent->owner_mobile_no) }}" class="form-control"
                    autocomplete="off" maxlength="11" />
                <small class="text-muted">Enter 11 digit mobile number</small>
            </div>
        </div>
        <div class="col-xs-6 col-sm-6 col-md-6">
            <div class="form-group">
                <label><span class="text-danger required-asterisk">*</span>Owner CNIC:</label>
                <input type="text" name="owner_cnic_no" placeholder="12345-1234567-1"
                    value="{{ old('owner_cnic_no', $clearingAgent->owner_cnic_no) }}" class="form-control cnic-input"
                    autocomplete="off" maxlength="15" />
                <small class="text-muted">Format: 12345-1234567-1</small>
            </div>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-12">
            <div id="card-container2" class="mb-4">
                @if (count($clearingAgent->ownerBankDetails) > 0)
                    @foreach ($clearingAgent->ownerBankDetails as $index => $bank)
                        <div class="clonecard2 border-1">
                            <hr>
                            <div class="row">
                                <div class="col-xs-6 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <label>Bank Name:</label>
                                        <input type="text" name="owner_bank_name[]"
                                            value="{{ old('owner_bank_name.' . $index, $bank->bank_name) }}"
                                            placeholder="Bank Name" class="form-control" autocomplete="off" />
                                    </div>
                                </div>
                                <div class="col-xs-6 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <label>Branch Name:</label>
                                        <input type="text" name="owner_branch_name[]"
                                            value="{{ old('owner_branch_name.' . $index, $bank->branch_name) }}"
                                            placeholder="Branch Name" class="form-control" autocomplete="off" />
                                    </div>
                                </div>
                                <div class="col-xs-6 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <label>Branch Code:</label>
                                        <input type="text" name="owner_branch_code[]"
                                            value="{{ old('owner_branch_code.' . $index, $bank->branch_code) }}"
                                            placeholder="Branch Code" class="form-control" autocomplete="off" />
                                    </div>
                                </div>
                                <div class="col-xs-6 col-sm-6 col-md-6">
                                    <div class="form-group">
                                        <label>Account Title:</label>
                                        <input type="text" name="owner_account_title[]"
                                            value="{{ old('owner_account_title.' . $index, $bank->account_title) }}"
                                            placeholder="Account Title" class="form-control" autocomplete="off" />
                                    </div>
                                </div>
                                <div class="col-xs-12 col-sm-12 col-md-12">
                                    <div class="form-group">
                                        <label>Account Number:</label>
                                        <input type="text" name="owner_account_number[]"
                                            value="{{ old('owner_account_number.' . $index, $bank->account_number) }}"
                                            placeholder="Account number" class="form-control" autocomplete="off" />
                                    </div>
                                </div>
                                <div class="col-xs-2 col-sm-2 col-md-2 d-flex align-items-end">
                                    <div>
                                        @if ($index === 0)
                                            <button type="button" class="btn btn-warning btn-icon add-more2 mr-1"><i
                                                    class="fa fa-plus"></i></button>
                                        @endif
                                        <button type="button" class="btn btn-danger btn-icon remove-card2 mr-1"><i
                                                class="fa fa-trash"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <h6 class="header-heading-sepration">
                Next Of Kin
            </h6>
        </div>
        <div class="col-xs-6 col-sm-6 col-md-6">
            <div class="form-group">
                <label>Name:</label>
                <input type="text" name="next_to_kin" value="{{ old('next_to_kin', $clearingAgent->next_to_kin) }}"
                    placeholder="Name" class="form-control" autocomplete="off" />
            </div>
        </div>
        <div class="col-xs-6 col-sm-6 col-md-6">
            <div class="form-group">
                <label>Mobile No:</label>
                <input type="text" name="next_to_kin_mobile_no" placeholder="03001234567" class="form-control"
                    value="{{ old('next_to_kin_mobile_no', $clearingAgent->next_to_kin_mobile_no) }}"
                    autocomplete="off" maxlength="11" pattern="[0-9]{11}" />
                <small class="text-muted">Enter 11 digit mobile number</small>
            </div>
        </div>
    </div>

    <div class="row form-mar">
        <div class="col-12">
            <h6 class="header-heading-sepration">
                Locations
            </h6>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-12">
            @foreach ($companyLocations as $location)
                <div class="checkbox">
                    <input name="company_location_ids[]" type="checkbox" id="location_{{ $location->id }}"
                        value="{{ $location->id }}"
                        {{ in_array($location->id, $selectedLocations) ? 'checked' : '' }}>
                    <label for="location_{{ $location->id }}"><span>{{ $location->name }}</span></label>
                </div>
            @endforeach
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <h6 class="header-heading-sepration">
                Other
            </h6>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-12">
            <div class="form-group">
                <label>Status:</label>
                <select name="status" class="form-control">
                    <option value="active" {{ old('status', $clearingAgent->status) == 'active' ? 'selected' : '' }}>
                        Active</option>
                    <option value="inactive" {{ old('status', $clearingAgent->status) == 'inactive' ? 'selected' : '' }}>
                        Inactive</option>
                </select>
            </div>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-12">
            <div class="form-group">
                <label>Address:</label>
                <textarea name="address" rows="2" class="form-control" placeholder="Clearing Agent Address">{{ old('address', $clearingAgent->address) }}</textarea>
            </div>
        </div>
    </div>

    <div class="row bottom-button-bar">
        <div class="col-12">
            <a href="{{ route('clearing-agent.index') }}"
                class="btn btn-danger position-relative top-1 closebutton">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Update</button>
        </div>
    </div>
</form>

<script>
    $(document).ready(function() {
        $(document).off('input', '.cnic-input').on('input', '.cnic-input', function() {
            let value = $(this).val().replace(/\D/g, '');
            let formattedValue = '';

            if (value.length > 0) {
                formattedValue = value.substring(0, 5);
            }
            if (value.length > 5) {
                formattedValue += '-' + value.substring(5, 12);
            }
            if (value.length > 12) {
                formattedValue += '-' + value.substring(12, 13);
            }

            $(this).val(formattedValue);
        });

        if ($('#card-container .clonecard').length === 0) {
            var newCard = `
            <div class="clonecard border-1">
                <hr>
                <div class="row">
                    <div class="col-xs-6 col-sm-6 col-md-6">
                        <div class="form-group">
                            <label>Bank Name:</label>
                            <input type="text" name="company_bank_name[]" placeholder="Bank Name" class="form-control" autocomplete="off"/>
                        </div>
                    </div>
                    <div class="col-xs-6 col-sm-6 col-md-6">
                        <div class="form-group">
                            <label>Branch Name:</label>
                            <input type="text" name="company_branch_name[]" placeholder="Branch Name" class="form-control" autocomplete="off"/>
                        </div>
                    </div>
                    <div class="col-xs-6 col-sm-6 col-md-6">
                        <div class="form-group">
                            <label>Branch Code:</label>
                            <input type="text" name="company_branch_code[]" placeholder="Branch Code" class="form-control" autocomplete="off"/>
                        </div>
                    </div>
                    <div class="col-xs-6 col-sm-6 col-md-6">
                        <div class="form-group">
                            <label>Account Title:</label>
                            <input type="text" name="company_account_title[]" placeholder="Account Title" class="form-control" autocomplete="off"/>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-12 col-md-12">
                        <div class="form-group">
                            <label>Account Number:</label>
                            <input type="text" name="company_account_number[]" placeholder="Account number" class="form-control" autocomplete="off"/>
                        </div>
                    </div>
                    <div class="col-xs-2 col-sm-2 col-md-2 d-flex align-items-end">
                        <div>
                            <button type="button" class="btn btn-warning btn-icon add-more mr-1"><i class="fa fa-plus"></i></button>
                            <button type="button" class="btn btn-danger btn-icon remove-card mr-1" style="display:none;"><i class="fa fa-trash"></i></button>
                        </div>
                    </div>
                </div>
            </div>`;
            $('#card-container').append(newCard);
        }

        if ($('#card-container2 .clonecard2').length === 0) {
            var newCard2 = `
            <div class="clonecard2 border-1">
                <hr>
                <div class="row">
                    <div class="col-xs-6 col-sm-6 col-md-6">
                        <div class="form-group">
                            <label>Bank Name:</label>
                            <input type="text" name="owner_bank_name[]" placeholder="Bank Name" class="form-control" autocomplete="off"/>
                        </div>
                    </div>
                    <div class="col-xs-6 col-sm-6 col-md-6">
                        <div class="form-group">
                            <label>Branch Name:</label>
                            <input type="text" name="owner_branch_name[]" placeholder="Branch Name" class="form-control" autocomplete="off"/>
                        </div>
                    </div>
                    <div class="col-xs-6 col-sm-6 col-md-6">
                        <div class="form-group">
                            <label>Branch Code:</label>
                            <input type="text" name="owner_branch_code[]" placeholder="Branch Code" class="form-control" autocomplete="off"/>
                        </div>
                    </div>
                    <div class="col-xs-6 col-sm-6 col-md-6">
                        <div class="form-group">
                            <label>Account Title:</label>
                            <input type="text" name="owner_account_title[]" placeholder="Account Title" class="form-control" autocomplete="off"/>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-12 col-md-12">
                        <div class="form-group">
                            <label>Account Number:</label>
                            <input type="text" name="owner_account_number[]" placeholder="Account number" class="form-control" autocomplete="off"/>
                        </div>
                    </div>
                    <div class="col-xs-2 col-sm-2 col-md-2 d-flex align-items-end">
                        <div>
                            <button type="button" class="btn btn-warning btn-icon add-more2 mr-1"><i class="fa fa-plus"></i></button>
                            <button type="button" class="btn btn-danger btn-icon remove-card2 mr-1" style="display:none;"><i class="fa fa-trash"></i></button>
                        </div>
                    </div>
                </div>
            </div>`;
            $('#card-container2').append(newCard2);
        }

        $(document).off('click', '.add-more').on('click', '.add-more', function() {
            var newCard = $('#card-container .clonecard:first').clone();
            newCard.find('input').val('');
            $('#card-container').append(newCard);
            toggleRemoveButton();
        });

        $(document).off('click', '.remove-card').on('click', '.remove-card', function() {
            if ($('#card-container .clonecard').length > 1) {
                $(this).closest('.clonecard').remove();
                toggleRemoveButton();
            }
        });

        $(document).off('click', '.add-more2').on('click', '.add-more2', function() {
            var newCard = $('#card-container2 .clonecard2:first').clone();
            newCard.find('input').val('');
            $('#card-container2').append(newCard);
            toggleRemoveButton2();
        });

        $(document).off('click', '.remove-card2').on('click', '.remove-card2', function() {
            if ($('#card-container2 .clonecard2').length > 1) {
                $(this).closest('.clonecard2').remove();
                toggleRemoveButton2();
            }
        });

        function toggleRemoveButton() {
            $('.clonecard').each(function() {
                $(this).find('.remove-card').toggle($('#card-container .clonecard').length > 1);
            });
        }

        function toggleRemoveButton2() {
            $('.clonecard2').each(function() {
                $(this).find('.remove-card2').toggle($('#card-container2 .clonecard2').length > 1);
            });
        }

        toggleRemoveButton();
        toggleRemoveButton2();
    });
</script>
