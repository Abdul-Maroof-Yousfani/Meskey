 <form action="{{ route('customer.update', $customer->id) }}" method="POST" id="ajaxSubmit" autocomplete="off"
     enctype="multipart/form-data">
     @csrf
     @method('PUT')
     <input type="hidden" id="listRefresh" value="{{ route('get.customer') }}" />

     <div class="d-flex justify-content-end mb-2">
         <button type="button" class="btn btn-sm btn-outline-info" onclick="openModal(this,'{{ route('customer.audit-logs', $customer->id) }}','Audit Logs: {{ $customer->company_name ?? $customer->name }} ({{ $customer->unique_no }})', false, '55%')">
             <i class="fa fa-history mr-1"></i> Audit Logs
         </button>
     </div>
     {{-- <div class="row form-mar mb-2">
         <div class="col-12">
             <h6 class="header-heading-sepration">
                 Gate Buying Supplier
             </h6>
         </div>
         <div class="col-xs-12 col-sm-12 col-md-12">
             <div class="checkbox">
                 <input name="is_gate_buying_supplier" type="checkbox"
                     {{ $supplier->is_gate_buying_supplier == 'Yes' ? 'checked' : '' }} id="is_gate_buying_supplier"
                     value="Yes">
                 <label for="is_gate_buying_supplier"><span>Gate buying supplier</span></label>
             </div>
         </div>
     </div> --}}
     <div class="row">
         <div class="col-12">
             <h6 class="header-heading-sepration">
                 Company Detail
             </h6>
         </div>
         <div class="col-xs-12 col-sm-12 col-md-12">
             <div class="form-group ">
                 <label><span class="text-danger required-asterisk">*</span>Customer Type</label>
                 <select class="form-control" name="type">
                     <option value="">Select Customer Type</option>
                     <option {{ $customer->type == 'local' ? 'selected' : '' }} value="local" selected>Local</option>
                     <option {{ $customer->type == 'international' ? 'selected' : '' }} value="international">International</option>
                 </select>
             </div>
         </div>

         <div class="col-xs-12 col-sm-12 col-md-12">
             <div class="form-group">
                 <label><span class="text-danger required-asterisk">*</span>Company Name:</label>
                 <input type="text" name="company_name" value="{{ old('company_name', $customer->company_name) }}"
                     placeholder="Company Name" class="form-control" autocomplete="off" />
             </div>
         </div>
         <div class="col-xs-6 col-sm-6 col-md-6">
             <div class="form-group">
                 <label>NTN#: <small>(Optional)</small></label>
                 <input type="text" name="ntn" value="{{ old('ntn', $customer->ntn) }}" placeholder="NTN No"
                     class="form-control" autocomplete="off" />
             </div>
         </div>
         <div class="col-xs-6 col-sm-6 col-md-6">
             <div class="form-group">
                 <label>STN#: <small>(Optional)</small></label>
                 <input type="text" name="stn" value="{{ old('stn', $customer->stn) }}" placeholder="STN No"
                     class="form-control" />
             </div>
         </div>

         @php
             $currAcc = $customer->account;
             $hierarchyBreadcrumb = [];
             while ($currAcc) {
                 $hierarchyBreadcrumb[] = $currAcc->name . ' (' . ($currAcc->hierarchy_path ?? $currAcc->unique_no) . ')';
                 $currAcc = $currAcc->parent;
             }
             $hierarchyBreadcrumbStr = !empty($hierarchyBreadcrumb) ? implode(' > ', array_reverse($hierarchyBreadcrumb)) : '';
         @endphp
         <div class="col-xs-6 col-sm-6 col-md-6">
             <div class="form-group">
                 <label>COA Hierarchy Path:</label>
                 <input type="text" class="form-control bg-light font-weight-bold text-primary" 
                     value="{{ $customer->account->hierarchy_path ?? 'N/A' }}" readonly />
                 @if($customer->account && $customer->account->unique_no)
                     <small class="text-muted">Account Code: <strong>{{ $customer->account->unique_no }}</strong></small>
                 @endif
             </div>
         </div>
         <div class="col-xs-6 col-sm-6 col-md-6">
             <div class="form-group">
                 <label>Chart of Account Tree:</label>
                 <input type="text" class="form-control bg-light" 
                     value="{{ $hierarchyBreadcrumbStr ?: ($customer->account->name ?? 'No Linked Account') }}" readonly 
                     title="{{ $hierarchyBreadcrumbStr }}" />
                 @if($customer->account)
                     <small class="text-muted">Account Name: <strong>{{ $customer->account->name }}</strong></small>
                 @endif
             </div>
         </div>
         <div class="col-xs-12 col-sm-12 col-md-12">
             <div id="card-container" class="mb-4">
                 @if (count($customer->companyBankDetails) > 0)
                     @foreach ($customer->companyBankDetails as $index => $bank)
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
                 @else
                     {{-- <div class="clonecard border-1">
                           <div class="col-xs-2 col-sm-2 col-md-2 d-flex align-items-end">
                             <div>
                                 <button type="button" class="btn btn-warning btn-icon add-more mr-1">
                                     <i class="fa fa-plus"></i>
                                 </button>
                                 <button type="button" class="btn btn-danger btn-icon remove-card mr-1"
                                     style="display:none;">
                                     <i class="fa fa-trash"></i>
                                 </button>
                             </div>
                         </div> 
                     </div> --}}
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
                             {{ $customer->account_id == $account->id ? 'selected' : '' }}>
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
                 <input type="text" name="owner_name" value="{{ old('owner_name', $customer->owner_name) }}"
                     placeholder="Owner Name" class="form-control" autocomplete="off" />
             </div>
         </div>
         <div class="col-xs-12 col-sm-12 col-md-12">
             <div class="form-group">
                 <label>Father Name:</label>
                 <input type="text" name="father_name" value="{{ old('father_name', $customer->father_name) }}"
                     placeholder="Father Name" class="form-control" autocomplete="off" />
             </div>
         </div>
         <div class="col-xs-6 col-sm-6 col-md-6">
             <div class="form-group">
                 <label><span class="text-danger required-asterisk local-only-required">*</span>Owner Mobile No:</label>
                 <input type="text" name="owner_mobile_no" placeholder="03001234567"
                     value="{{ old('owner_mobile_no', $customer->owner_mobile_no) }}" class="form-control"
                     autocomplete="off" maxlength="11" />
                 <small class="text-muted">Enter 11 digit mobile number</small>
             </div>
         </div>
         <div class="col-xs-6 col-sm-6 col-md-6">
             <div class="form-group">
                 <label><span class="text-danger required-asterisk local-only-required">*</span>Owner CNIC:</label>
                 <input type="text" name="owner_cnic_no" placeholder="12345-1234567-1"
                     value="{{ old('owner_cnic_no', $customer->owner_cnic_no) }}" class="form-control cnic-input"
                     autocomplete="off" maxlength="15" />
                 <small class="text-muted">Format: 12345-1234567-1</small>
             </div>
         </div>
         <div class="col-xs-12 col-sm-12 col-md-12">
             <div id="card-container2" class="mb-4">
                 @if (count($customer->ownerBankDetails) > 0)
                     @foreach ($customer->ownerBankDetails as $index => $bank)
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
                 @else
                     {{-- <div class="clonecard2 border-1">
                         <div class="col-xs-2 col-sm-2 col-md-2 d-flex align-items-end">
                             <div>
                                 <button type="button" class="btn btn-warning btn-icon add-more2 mr-1">
                                     <i class="fa fa-plus"></i>
                                 </button>
                                 <button type="button" class="btn btn-danger btn-icon remove-card2 mr-1"
                                     style="display:none;">
                                     <i class="fa fa-trash"></i>
                                 </button>
                             </div>
                         </div> 
                     </div> --}}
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
                 <input type="text" name="next_to_kin" value="{{ old('next_to_kin', $customer->next_to_kin) }}"
                     placeholder="Name" class="form-control" autocomplete="off" />
             </div>
         </div>
         <div class="col-xs-6 col-sm-6 col-md-6">
             <div class="form-group">
                 <label>Mobile No:</label>
                 <input type="text" name="next_to_kin_mobile_no" placeholder="03001234567" class="form-control"
                     value="{{ old('next_to_kin_mobile_no', $customer->next_to_kin_mobile_no) }}" autocomplete="off"
                     maxlength="11" pattern="[0-9]{11}" />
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

     <div class="d-none row form-mar">
         <div class="col-12">
             <h6 class="header-heading-sepration">
                 Broker Option
             </h6>
         </div>
         <div class="col-xs-12 col-sm-12 col-md-12">
             <div class="checkbox">
                 <input name="create_as_broker" type="checkbox" id="create_as_broker" value="1"
                     {{ $customer->broker ? 'checked' : '' }}>
                 <label for="create_as_broker"><span>Create/Update this customer as a broker too</span></label>
             </div>
         </div>
     </div>

     {{-- Consignee Details Section --}}
     <div class="row form-mar mb-2">
         <div class="col-12">
             <h6 class="header-heading-sepration">
                 Consignee Details
             </h6>
         </div>
         <div class="col-xs-12 col-sm-12 col-md-12">
             <div class="checkbox">
                 <input name="has_consignee" type="checkbox" id="has_consignee" value="1"
                     {{ $customer->consignees->count() > 0 ? 'checked' : '' }}>
                 <label for="has_consignee"><span>Add Consignee(s) for this customer</span></label>
             </div>
         </div>
     </div>

     <div id="consignee-section" class="row" style="{{ $customer->consignees->count() > 0 ? '' : 'display:none;' }}">
         <div class="col-xs-12 col-sm-12 col-md-12">
             <div id="consignee-container" class="mb-4">
                 @if ($customer->consignees->count() > 0)
                     @foreach ($customer->consignees as $index => $consignee)
                         <div class="consignee-card border-1">
                             <div class="row">
                                 <div class="col-xs-6 col-sm-6 col-md-6">
                                     <div class="form-group">
                                         <label><span class="text-danger required-asterisk">*</span>Name:</label>
                                         <input type="hidden" name="consignee_id[]" value="{{ $consignee->id }}">
                                         <input type="text" name="consignee_name[]"
                                             value="{{ old('consignee_name.' . $index, $consignee->name) }}"
                                             placeholder="Consignee Name"
                                             class="form-control consignee-required" autocomplete="off" required />
                                     </div>
                                 </div>
                                 <div class="col-xs-6 col-sm-6 col-md-6">
                                     <div class="form-group">
                                         <label><span class="text-danger required-asterisk">*</span>Contact:</label>
                                         <input type="text" name="consignee_contact[]"
                                             value="{{ old('consignee_contact.' . $index, $consignee->contact) }}"
                                             placeholder="Contact Number"
                                             class="form-control consignee-required" autocomplete="off" required />
                                     </div>
                                 </div>
                                 <div class="col-xs-6 col-sm-6 col-md-6">
                                     <div class="form-group">
                                         <label><span class="text-danger required-asterisk">*</span>Contact Person:</label>
                                         <input type="text" name="consignee_contact_person[]"
                                             value="{{ old('consignee_contact_person.' . $index, $consignee->contact_person) }}"
                                             placeholder="Contact Person Name"
                                             class="form-control consignee-required" autocomplete="off" required />
                                     </div>
                                 </div>
                                 <div class="col-xs-6 col-sm-6 col-md-6">
                                     <div class="form-group">
                                         <label>Email:</label>
                                         <input type="email" name="consignee_email[]"
                                             value="{{ old('consignee_email.' . $index, $consignee->email) }}"
                                             placeholder="Email Address"
                                             class="form-control" autocomplete="off" />
                                     </div>
                                 </div>
                                 <div class="col-xs-6 col-sm-6 col-md-6">
                                     <div class="form-group">
                                         <label><span class="text-danger required-asterisk">*</span>Address:</label>
                                         <input type="text" name="consignee_address[]"
                                             value="{{ old('consignee_address.' . $index, $consignee->address) }}"
                                             placeholder="Consignee Address"
                                             class="form-control consignee-required" autocomplete="off" required />
                                     </div>
                                 </div>
                                 <div class="col-xs-2 col-sm-2 col-md-2 d-flex align-items-end">
                                     <div>
                                         @if ($index === 0)
                                             <button type="button" class="btn btn-warning btn-icon add-consignee mr-1"><i
                                                     class="fa fa-plus"></i></button>
                                         @endif
                                         <button type="button" class="btn btn-danger btn-icon remove-consignee mr-1"><i
                                                 class="fa fa-trash"></i></button>
                                     </div>
                                 </div>
                             </div>
                         </div>
                     @endforeach
                 @else
                     <div class="consignee-card border-1">
                         <div class="row">
                             <div class="col-xs-6 col-sm-6 col-md-6">
                                 <div class="form-group">
                                     <label><span class="text-danger required-asterisk">*</span>Name:</label>
                                     <input type="hidden" name="consignee_id[]" value="">
                                     <input type="text" name="consignee_name[]" placeholder="Consignee Name"
                                         class="form-control consignee-required" autocomplete="off" />
                                 </div>
                             </div>
                             <div class="col-xs-6 col-sm-6 col-md-6">
                                 <div class="form-group">
                                     <label><span class="text-danger required-asterisk">*</span>Contact:</label>
                                     <input type="text" name="consignee_contact[]" placeholder="Contact Number"
                                         class="form-control consignee-required" autocomplete="off" />
                                 </div>
                             </div>
                             <div class="col-xs-6 col-sm-6 col-md-6">
                                 <div class="form-group">
                                     <label><span class="text-danger required-asterisk">*</span>Contact Person:</label>
                                     <input type="text" name="consignee_contact_person[]" placeholder="Contact Person Name"
                                         class="form-control consignee-required" autocomplete="off" />
                                 </div>
                             </div>
                             <div class="col-xs-6 col-sm-6 col-md-6">
                                 <div class="form-group">
                                     <label>Email:</label>
                                     <input type="email" name="consignee_email[]" placeholder="Email Address"
                                         class="form-control" autocomplete="off" />
                                 </div>
                             </div>
                             <div class="col-xs-6 col-sm-6 col-md-6">
                                 <div class="form-group">
                                     <label><span class="text-danger required-asterisk">*</span>Address:</label>
                                     <input type="text" name="consignee_address[]" placeholder="Consignee Address"
                                         class="form-control consignee-required" autocomplete="off" />
                                 </div>
                             </div>
                             <div class="col-xs-2 col-sm-2 col-md-2 d-flex align-items-end">
                                 <div>
                                     <button type="button" class="btn btn-warning btn-icon add-consignee mr-1"><i
                                             class="fa fa-plus"></i></button>
                                     <button type="button" class="btn btn-danger btn-icon remove-consignee mr-1"
                                         style="display:none;"><i class="fa fa-trash"></i></button>
                                 </div>
                             </div>
                         </div>
                     </div>
                 @endif
             </div>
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
                     <option value="active" {{ old('status', $customer->status) == 'active' ? 'selected' : '' }}>
                         Active</option>
                     <option value="inactive" {{ old('status', $customer->status) == 'inactive' ? 'selected' : '' }}>
                         Inactive</option>
                 </select>
             </div>
         </div>
         <div class="col-xs-12 col-sm-12 col-md-12">
             <div class="form-group">
                 <label>Address:</label>
                 <textarea name="address" rows="2" class="form-control" placeholder="Customer Address">{{ old('address', $customer->address) }}</textarea>
             </div>
         </div>
     </div>

     <div class="row bottom-button-bar">
         <div class="col-12">
             <a href="{{ route('customer.index') }}"
                 class="btn btn-danger position-relative top-1 closebutton">Close</a>
             <button type="submit" class="btn btn-primary submitbutton">Update</button>
         </div>
     </div>
 </form>

 <script>
    // Mobile No and CNIC are optional for international customers
    function toggleLocalOnlyRequired() {
        let isInternational = $('select[name="type"]').val() === 'international';
        $('.local-only-required').toggle(!isInternational);
    }
    $(document).off('change', 'select[name="type"]').on('change', 'select[name="type"]', toggleLocalOnlyRequired);
    toggleLocalOnlyRequired();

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
             var newCard = $(`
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
            </div>
        `);
             $('#card-container').append(newCard);
         }

         if ($('#card-container2 .clonecard2').length === 0) {
             var newCard2 = $(`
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
            </div>
        `);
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
             $('.clonecard').each(function(index) {
                 $(this).find('.remove-card').toggle($('#card-container .clonecard').length > 1);
             });
         }

         function toggleRemoveButton2() {
             $('.clonecard2').each(function(index) {
                 $(this).find('.remove-card2').toggle($('#card-container2 .clonecard2').length > 1);
             });
         }

         toggleRemoveButton();
         toggleRemoveButton2();

         // Consignee Details JS
         function toggleConsigneeRequired(enable) {
             $('#consignee-section .consignee-required').each(function() {
                 if (enable) {
                     $(this).attr('required', 'required');
                 } else {
                     $(this).removeAttr('required');
                 }
             });
         }

         function toggleConsigneeRemoveBtn() {
             var count = $('#consignee-container .consignee-card').length;
             if (count === 1) {
                 $('#consignee-container .consignee-card .remove-consignee').hide();
             } else {
                 $('#consignee-container .consignee-card .remove-consignee').show();
             }
         }

         // Init required state based on checkbox
         if ($('#has_consignee').is(':checked')) {
             toggleConsigneeRequired(true);
         }
         toggleConsigneeRemoveBtn();

         $(document).off('change', '#has_consignee').on('change', '#has_consignee', function() {
             if ($(this).is(':checked')) {
                 $('#consignee-section').slideDown(200);
                 toggleConsigneeRequired(true);
             } else {
                 $('#consignee-section').slideUp(200);
                 toggleConsigneeRequired(false);
             }
         });

         $(document).off('click', '.add-consignee').on('click', '.add-consignee', function() {
             var firstCard = $('#consignee-container .consignee-card:first');
             var newCard = firstCard.clone();
             newCard.find('input').val('');
             newCard.find('.remove-consignee').show();
             // Ensure add-consignee only on first card — remove from cloned
             newCard.find('.add-consignee').remove();
             $('#consignee-container').append(newCard);
             if ($('#has_consignee').is(':checked')) {
                 newCard.find('.consignee-required').attr('required', 'required');
             }
             toggleConsigneeRemoveBtn();
         });

         $(document).off('click', '.remove-consignee').on('click', '.remove-consignee', function() {
             if ($('#consignee-container .consignee-card').length > 1) {
                 $(this).closest('.consignee-card').remove();
                 toggleConsigneeRemoveBtn();
             }
         });
     });
 </script>

