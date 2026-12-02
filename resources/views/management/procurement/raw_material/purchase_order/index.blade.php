@extends('management.layouts.master')
@section('title')
    Purchase Orders
@endsection
@section('content')
    <div class="content-wrapper">
        <section id="extended">
            {{-- mph-head: mobile par app-bar (partials/mobile-page-head). Desktop same. --}}
            @include('management.layouts.partials.mobile-page-head')
            <div class="row w-100 mx-auto align-items-center mph-head">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 mph-title-col">
                    <div class="mph-sub">Purchase Contract</div>
                    <h2 class="page-title mb-0">Purchase Orders</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right mph-actions">
                    @canAccess("procurement-raw-purchase-order-create")
                    <button
                        onclick="openModal(this,'{{ route('raw-material.purchase-order.create') }}','Add Purchase Contract (Raw Material)')"
                        type="button" class="btn btn-primary position-relative mph-create"
                        aria-label="Create Purchase Contract/Order" title="Create Purchase Contract/Order">
                        <i class="ft-plus mph-create-icon"></i><span class="mph-create-text">Create Purchase Contract/Order</span>
                    </button>
                    @endcanAccess
                    @canAccess("procurement-raw-purchase-order-export-csv")
                    <!-- Export CSV Button (mobile: sirf icon) -->
                    <button onclick="exportCSV()" type="button" class="btn btn-success position-relative ml-2 mph-icon-btn"
                        aria-label="Export CSV" title="Export CSV">
                        <i class="ft-file mr-1"></i><span class="mph-create-text">Export CSV</span>
                    </button>
                    @endcanAccess
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            {{-- data-filter-apply: filter sirf Search (desktop) / Show results (mobile) par lagta hai,
                                 field badalne par nahi. JS: filterationCommon_withbtn (scripts.js) --}}
                            <form id="filterForm" class="form" data-filter-apply>
                                <div class="row ">
                                    <div class="col-md-12 my-1 ">
                                        <div class="row justify-content-nd text">
                                            <div class="col-md-2">
                                                <div class="form-group mb-0">
                                                    <label>Contract Date:</label>
                                                    <input type="text" name="daterange" class="form-control"
                                                        value="{{ request('daterange', \Carbon\Carbon::now()->subMonth()->format('m/d/Y') . ' - ' . \Carbon\Carbon::now()->format('m/d/Y')) }}" />
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group mb-0">
                                                    <label>Contract Expiry Date:</label>
                                                    <input type="text" name="daterange2" class="form-control"
                                                        value="{{ request('daterange2') }}" />
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group mb-0">
                                                    <label>Location:</label>
                                                    <select name="company_location_id_f" id="company_location"
                                                        class="form-control ">
                                                        <option value="">Location</option>
                                                        @foreach ($companyLocations as $location)
                                                            <option value="{{ $location->id }}"
                                                                {{ request('company_location_id_f') == $location->id ? 'selected' : '' }}>{{ $location->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="col-md-2">
                                                <div class="form-group mb-0">
                                                    <label>Commodity:</label>
                                                    @php $selectedCommodityIds = array_map('strval', (array) request('commodity_id_f', [])); @endphp
                                                    <select name="commodity_id_f[]" id="commodity_id_f" class="form-control select2 selectWithoutAjax" multiple
                                                        data-placeholder="Select Commodity">
                                                        @foreach ($commodities as $commodity)
                                                            <option value="{{ $commodity->id }}"
                                                                {{ in_array((string) $commodity->id, $selectedCommodityIds, true) ? 'selected' : '' }}>
                                                                {{ $commodity->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group mb-0">
                                                    <label>Contract Status:</label>
                                                    <select name="contract_status_f" id="contract_status_f"
                                                        class="form-control">
                                                        <option value="all"
                                                            {{ request('contract_status_f') == 'all' ? 'selected' : '' }}>
                                                            All Status</option>
                                                        <option value="pending"
                                                            {{ request('contract_status_f', 'pending') == 'pending' ? 'selected' : '' }}>
                                                            Pending</option>
                                                        <option value="closed"
                                                            {{ request('contract_status_f') == 'closed' ? 'selected' : '' }}>
                                                            Closed</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row justify-content-nd text mt-2">
                                            <div class="col-md-2">
                                                <label for="customers" class="form-label">Search</label>
                                                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                                <input type="hidden" name="per_page"
                                                    value="{{ request('per_page', 25) }}">
                                                <input type="text" class="form-control" id="search"
                                                    placeholder="Search here" name="search"
                                                    value="{{ request('search', '') }}">
                                            </div>

                                            <div class="col-md-2">
                                                <div class="form-group mb-0">
                                                    <label>Suppliers:</label>
                                                    <select name="supplier_id_f" id="supplier_id_f" class="form-control ">
                                                        <option value="">Supplier</option>
                                                        @if (request('supplier_id_f') && ($selectedSupplier = \App\Models\Master\Supplier::find(request('supplier_id_f'))))
                                                            <option value="{{ $selectedSupplier->id }}" selected>{{ $selectedSupplier->name }}</option>
                                                        @endif
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group mb-0">
                                                    <label>Decision Of:</label>
                                                    <select name="decision_of_f" id="decision_of_f" class="form-control">
                                                        <option value="">All Decision Of</option>
                                                        @foreach ($decisionofUsers as $decisionof)
                                                            <option value="{{ $decisionof->id }}"
                                                                {{ request('decision_of_f') == $decisionof->id ? 'selected' : '' }}>{{ $decisionof->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group mb-0">
                                                    <label>Sauda Type:</label>
                                                    <select name="sauda_type_id_f" id="sauda_type" class="form-control ">
                                                        <option value="">Sauda Type Name</option>
                                                        @if (request('sauda_type_id_f') && ($selectedSaudaType = \App\Models\SaudaType::find(request('sauda_type_id_f'))))
                                                            <option value="{{ $selectedSaudaType->id }}" selected>{{ $selectedSaudaType->name }}</option>
                                                        @endif
                                                    </select>
                                                </div>
                                            </div>
                                            {{-- Search: desktop par; mobile par sheet ka "Show results" yahi kaam karta hai --}}
                                            <div class="col-md-auto text-left hide-mobile d-flex align-items-end mt-2">
                                                <button type="submit" class="btn btn-primary mb-0" title="Apply filters">
                                                    <i class="ft-search mr-1"></i> Search
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="table m-0 hide-mobile">
                                    <thead>
                                        <tr>
                                            <th class="col-sm-2">Contract No</th>
                                            <th class="col-sm-3">Supplier</th>
                                            <th class="col-sm-2">Rate</th>
                                            <th class="col-sm-1">Contract Type</th>
                                            <th class="col-sm-1">Replacement</th>
                                            <th class="col-sm-1">Created</th>
                                            <th class="col-sm-1">Action</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('script')
    <script>
        // Export CSV: pehle Concise / Detail poochho
        //  Concise = pehle jaisi file; Detail = "Other Condition" ki har cheez alag column me
        function exportCSV() {
            Swal.fire({
                title: 'Export CSV',
                text: 'Which format do you want to export?',
                icon: 'question',
                showDenyButton: true,
                showCloseButton: true,
                confirmButtonText: '<i class="ft-list mr-1"></i> Concise',
                denyButtonText: '<i class="ft-grid mr-1"></i> Detail',
                confirmButtonColor: '#27489a',
                denyButtonColor: '#28a745',
            }).then(function (result) {
                if (result.isConfirmed) runExportCSV('concise');
                else if (result.isDenied) runExportCSV('detail');
            });
        }

        function runExportCSV(exportType) {
            // Show processing SweetAlert
            Swal.fire({
                title: 'Processing Export...',
                html: `
                                    <div style="margin: 20px 0;">
                                        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                                            <span class="sr-only">Loading...</span>
                                        </div>
                                        <p style="margin-top: 15px; color: #6c757d;">
                                            Please wait while we prepare your data...
                                        </p>
                                    </div>
                                `,
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                // showCancelButton: true,
                // cancelButtonText: 'Cancel',
                // cancelButtonColor: '#dc3545',
            });

            // Get filter values
            // append (not set) so multi select filters like commodity_id_f[] send every value
            const params = new URLSearchParams();
            $('#filterForm').serializeArray().forEach(item => {
                if (item.value) {
                    params.append(item.name, item.value);
                }
            });

            params.set('type', exportType);
            const queryString = params.toString();

            // Use AJAX to download file
            $.ajax({
                url: `{{ route('raw-material.purchase-order.export-csv') }}?${queryString}`,
                type: 'GET',
                xhrFields: {
                    responseType: 'blob'
                },
                success: function(response, status, xhr) {
                    // Close SweetAlert
                    Swal.close();

                    // Get filename from headers
                    const disposition = xhr.getResponseHeader('content-disposition');
                    let filename = 'purchase-orders-' + (exportType === 'detail' ? 'detail-' : '') + new Date().toISOString().split('T')[0] + '.csv';

                    if (disposition && disposition.indexOf('filename=') !== -1) {
                        filename = disposition.split('filename=')[1].replace(/["']/g, '');
                    }

                    // Auto download
                    const url = window.URL.createObjectURL(response);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = filename;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    window.URL.revokeObjectURL(url);

                    // Show success message
                    Swal.fire({
                        icon: 'success',
                        title: 'Download Complete!',
                        text: 'Your file has been downloaded successfully.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                },
                error: function(xhr, status, error) {
                    // Close SweetAlert
                    Swal.close();

                    let errorMessage = 'An error occurred while generating the export.';

                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.message) {
                            errorMessage = response.message;
                        }
                    } catch (e) {}

                    Swal.fire({
                        icon: 'error',
                        title: 'Export Failed',
                        text: errorMessage,
                        confirmButtonColor: '#dc3545',
                        confirmButtonText: 'Try Again'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            runExportCSV(exportType);
                        }
                    });
                }
            });
        }
        $(document).ready(function() {
            $('#commodity_id_f').select2({
                width: '100%',
                placeholder: 'Select Commodity',
                allowClear: true,
                closeOnSelect: false
            });

            // Filter sirf Search / Show results / Enter par (change par nahi) - scripts.js filterationCommon_withbtn
            const runListFilter = filterationCommon_withbtn(`{{ route('raw-material.get.purchase-order') }}`);
            window.filterRunners = window.filterRunners || {};
            window.filterRunners.filterForm = runListFilter; // list refresh (create / edit save ke baad)
            $('#filterForm').on('submit', function (e) {
                e.preventDefault();
                runListFilter();
            });
            runListFilter(true); // pehla load: URL wala page

            initializeDynamicSelect2('#sauda_type', 'sauda_types', 'name', 'id', true, false, true, true);

            initializeDynamicDependentSelect2(
                '#company_location',
                '#supplier_id_f',
                'company_locations',
                'name',
                'id',
                'suppliers',
                'company_location_ids',
                'name',
                true,
                false,
                true,
                true,
            );




        });
    </script>
@endsection
