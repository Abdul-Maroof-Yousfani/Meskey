@php
    // Bulk freight: rates carry quantity in MT instead of number of containers
    $isBulk = (bool) $cFreight->is_bulk;
@endphp
<div class="row">
    <!-- Summary Section -->
    <div class="col-md-12 mb-3">
        <div class="card shadow-sm">
            <div class="card-header p-2">
                <h5 class="mb-0">Request Details</h5>
            </div>
            <div class="card-body p-3">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group mb-0">
                            <label>EO No</label>
                            <input type="text" class="form-control" value="{{ $cFreight->exportOrder->voucher_no ?? '' }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-0">
                            <label>Port</label>
                            <input type="text" class="form-control" value="{{ $cFreight->exportOrder->portOfDischarge->name ?? '' }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-0">
                            <label>{{ $isBulk ? 'Req. Quantity (MT)' : 'Req. Containers' }}</label>
                            <input type="text" class="form-control" value="{{ $isBulk ? (float) $cFreight->requested_quantity : $cFreight->requested_containers }}" readonly>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-0">
                            <label>Status</label>
                            <input type="text" class="form-control" value="{{ $cFreight->status }}" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@php
    $hasApprovedRate = $cFreight->rates->where('is_approved', 1)->count() > 0;
    $approvedRate = $cFreight->rates->firstWhere('is_approved', 1);
    // Default quantity: "<Req. Containers> X <approved Container Size>", e.g. "2 X 20FT"
    $defaultQuantity = $approvedRate
        ? ($isBulk
            ? (float) $cFreight->requested_quantity . ' MT'
            : trim(($cFreight->requested_containers ?? '') . ' X ' . ($approvedRate->container_size ?? '')))
        : '';

    $inShortfall = $inShortfall ?? false;
    $currentShortfalls = $currentShortfalls ?? collect();
    $shortfallOptions = $shortfallOptions ?? collect();
    $totalShortfall = $currentShortfalls->sum('shortfall_containers');
    $coveredShortfall = $shortfallOptions->where('is_approved', 1)->sum('no_of_containers');
@endphp

    @if($inShortfall)
        <!-- Pending shortfall: who came short and the options to replace them -->
        <div class="col-md-12 mb-3">
            <div class="card shadow-sm border-danger">
                <div class="card-header p-2 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 text-danger"><i class="ft-alert-triangle"></i> Container Shortfall (Round {{ $cFreight->shortfall_round }})</h5>
                    {{-- Close Shortfall hidden for now; enable if the client asks (route + JS already in place)
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="closeShortfallBtn" style="user-select: none;">Close Shortfall</button>
                    --}}
                </div>
                <div class="card-body p-0">
                    <div class="p-2 border-bottom"><h6 class="font-weight-bold mb-0">Previously taking from</h6></div>
                    <div class="table-responsive">
                        <table class="table m-0">
                            <thead>
                                <tr>
                                    <th>Third Party</th>
                                    <th>Shipping Line</th>
                                    <th>Container Size</th>
                                    <th>Price/Amount</th>
                                    <th>Booked</th>
                                    <th>Available</th>
                                    <th>Shortfall</th>
                                    <th>Remarks</th>
                                    <th>Reported By</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($currentShortfalls as $short)
                                    <tr>
                                        <td>{{ $short->rate->third_party ?? '' }}</td>
                                        <td>{{ $short->rate->shipping_line ?? '' }}</td>
                                        <td>{{ $short->rate->container_size ?? '' }}</td>
                                        <td>{{ $short->rate->price ?? '' }}</td>
                                        <td>{{ $short->booked_containers }}</td>
                                        <td>{{ $short->available_containers }}</td>
                                        <td class="font-weight-bold text-danger">{{ $short->shortfall_containers }}</td>
                                        <td>{{ $short->remarks }}</td>
                                        <td>
                                            {{ $short->createdBy->name ?? '' }}
                                            <div class="small text-muted">{{ $short->created_at?->format('d-M-y h:i A') }}</div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="p-2 border-bottom border-top"><h6 class="font-weight-bold mb-0">Options available instead</h6></div>
                    <div class="table-responsive">
                        <table class="table m-0">
                            <thead>
                                <tr>
                                    <th>Third Party</th>
                                    <th>Shipping Line</th>
                                    <th>Container Size</th>
                                    <th>Containers</th>
                                    <th>Port</th>
                                    <th>Price/Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($shortfallOptions as $option)
                                    <tr>
                                        <td>{{ $option->third_party }}</td>
                                        <td>{{ $option->shipping_line }}</td>
                                        <td>{{ $option->container_size }}</td>
                                        <td>{{ $option->no_of_containers }}</td>
                                        <td>{{ $option->port }}</td>
                                        <td>{{ $option->price }}</td>
                                        <td>
                                            @if($option->is_approved)
                                                <span class="badge badge-success">Approved</span>
                                            @else
                                                <span class="badge badge-warning">Pending</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(!$option->is_approved)
                                                <button type="button" class="btn btn-sm btn-success approve-rate-btn mb-1" data-id="{{ $option->id }}" style="user-select: none;">Approve</button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted p-3">No options were sent.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="p-2 border-top">
                        Shortfall: <strong class="text-danger">{{ $totalShortfall }}</strong>
                        <span class="mx-2">|</span>
                        Approved from options: <strong class="{{ $coveredShortfall >= $totalShortfall ? 'text-success' : '' }}">{{ $coveredShortfall }}</strong>
                        <span class="mx-2">|</span>
                        Still short: <strong>{{ max($totalShortfall - $coveredShortfall, 0) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Rates Section (Image 2) -->
    <div class="col-md-12 mb-3">
        <div class="card shadow-sm">
            <div class="card-header p-2">
                <h5 class="mb-0">1. Freight Rates</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table m-0" id="ratesTable">
                        <thead>
                            <tr>
                                <th>Third Party</th>
                                <th>Shipping Line</th>
                                <th>Container Size</th>
                                <th>{{ $isBulk ? 'Quantity (MT)' : 'No. of Containers' }}</th>
                                <th>Port</th>
                                <th>Price/Amount</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($cFreight->rates as $rate)
                                <tr>
                                    <td>{{ $rate->third_party }}</td>
                                    <td>{{ $rate->shipping_line }}</td>
                                    <td>{{ $rate->container_size }}</td>
                                    <td>
                                        @if($isBulk)
                                            {{ $rate->quantity_mt !== null ? (float) $rate->quantity_mt : '-' }}
                                        @elseif($rate->available_containers !== null && $rate->available_containers != $rate->no_of_containers)
                                            <del class="text-muted">{{ $rate->no_of_containers }}</del> {{ $rate->available_containers }}
                                        @else
                                            {{ $rate->no_of_containers ?? '-' }}
                                        @endif
                                    </td>
                                    <td>{{ $rate->port }}</td>
                                    <td>{{ $rate->price }}</td>
                                    <td>
                                        @if($rate->is_approved)
                                            <span class="badge badge-success">Approved</span>
                                        @else
                                            <span class="badge badge-warning">Pending</span>
                                        @endif
                                        @if($rate->shortfall_round)
                                            <span class="badge badge-info">Shortfall {{ $rate->shortfall_round }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{-- During a shortfall, approve from the shortfall options above --}}
                                        @if(!$rate->is_approved && !$inShortfall)
                                            <button type="button" class="btn btn-sm btn-success approve-rate-btn mb-1" data-id="{{ $rate->id }}" style="user-select: none;">Approve</button>
                                            <button type="button" class="btn btn-sm btn-danger delete-rate-btn mb-1" data-id="{{ $rate->id }}" style="user-select: none;">Remove</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted p-3">No rates added yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(!$hasApprovedRate)
                    <div class="border-top mt-3">
                        <div class="p-2 border-bottom">
                            <h6 class="font-weight-bold mb-0">Add New Rates</h6>
                        </div>
                        <form id="addRatesForm">
                            <div class="table-responsive">
                                <table class="table m-0" id="newRatesTable">
                                    <thead>
                                        <tr>
                                            <th>Third Party</th>
                                            <th>Shipping Line <span class="text-danger">*</span></th>
                                            <th>Container Size <span class="text-danger">*</span></th>
                                            <th>{{ $isBulk ? 'Quantity (MT)' : 'No. of Containers' }} <span class="text-danger">*</span></th>
                                            <th>Port <span class="text-danger">*</span></th>
                                            <th>Price/Amount <span class="text-danger">*</span></th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><input type="text" name="rates[0][third_party]" class="form-control" placeholder="e.g. Cordellia"></td>
                                            <td><input type="text" name="rates[0][shipping_line]" class="form-control" required placeholder="e.g. NVOCC"></td>
                                            <td><input type="text" name="rates[0][container_size]" class="form-control" required placeholder="e.g. 20FT"></td>
                                            <td>
                                                @if($isBulk)
                                                    <input type="number" name="rates[0][quantity_mt]" class="form-control" required min="0.001" step="0.001" placeholder="e.g. 500">
                                                @else
                                                    <input type="number" name="rates[0][no_of_containers]" class="form-control" required min="1" step="1" placeholder="e.g. 20">
                                                @endif
                                            </td>
                                            <td><input type="text" name="rates[0][port]" class="form-control" required placeholder="e.g. Ningbo"></td>
                                            <td><input type="text" name="rates[0][price]" class="form-control" required placeholder="e.g. $25 + locals"></td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-danger remove-new-rate-row" style="user-select: none;" disabled><i class="ft-trash"></i></button>
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="7" class="border-top-0 pt-2 pb-2 px-3">
                                                <button type="button" class="btn btn-primary" id="addMoreRateRow"><i class="ft-plus"></i> Add More</button>
                                                <button type="submit" class="btn btn-success float-right">Save New Rates</button>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Booking Details Section (Image 3) -->
    <div class="col-md-12 mb-3">
        <div class="card shadow-sm">
            <div class="card-header p-2">
                <h5 class="mb-0">2. Confirm Booking Details</h5>
            </div>
            <div class="card-body p-3">
                @if(!$hasApprovedRate)
                    <div class="alert alert-warning mb-0 p-2">
                        <strong>Notice:</strong> Please approve a Freight Rate above to unlock Booking Confirmation.
                    </div>
                @elseif($inShortfall)
                    <div class="alert alert-warning mb-0 p-2">
                        <strong>Notice:</strong> Container shortfall is pending. Approve the options above to edit the booking.
                    </div>
                @else
                    <form action="{{ route('sea-freight.update', $cFreight->id) }}" method="POST" id="cFreightForm" class="form">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <!-- Row 1 -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Booking No <span class="text-danger">*</span></label>
                                    <input type="text" name="booking_no" class="form-control" value="{{ $cFreight->booking_no }}" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Bill of Lading Number</label>
                                    <input type="text" name="bl_number" class="form-control" value="{{ $cFreight->bl_number }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Quantity <span class="text-danger">*</span></label>
                                    <input type="text" name="quantity" class="form-control" value="{{ $defaultQuantity ?: $cFreight->quantity }}" required readonly>
                                </div>
                            </div>
                            
                            <!-- Row 2 -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Shipping Line <span class="text-danger">*</span></label>
                                    <input type="text" name="shipping_line" class="form-control" value="{{ $approvedRate->shipping_line ?? $cFreight->shipping_line }}" required readonly>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Through Logistic <span class="text-danger">*</span></label>
                                    @php $rateThirdParty = trim($approvedRate->third_party ?? ''); @endphp
                                    {{-- Lock only when the approved rate has a Third Party; otherwise let the user type it --}}
                                    <input type="text" name="through_logistic" class="form-control"
                                        value="{{ $rateThirdParty !== '' ? $rateThirdParty : $cFreight->through_logistic }}"
                                        required {{ $rateThirdParty !== '' ? 'readonly' : '' }}>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>T/S <span class="text-danger">*</span></label>
                                    <input type="text" name="t_s" class="form-control" value="{{ $cFreight->t_s }}" required>
                                </div>
                            </div>

                            <!-- Row 3 -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>POD (Port of Discharge)</label>
                                    <input type="text" class="form-control" value="{{ $cFreight->exportOrder->portOfDischarge->name ?? '' }}" readonly>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Return Port <span class="text-danger">*</span></label>
                                    <input type="text" name="return_port" class="form-control" value="{{ $cFreight->return_port }}" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Vessel Name <span class="text-danger">*</span></label>
                                    <input type="text" name="vessel_name" class="form-control" value="{{ $cFreight->vessel_name }}" required>
                                </div>
                            </div>
                            
                            <!-- Row 4 -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Cutoff SI <span class="text-danger">*</span></label>
                                    <input type="date" name="cutoff_si" class="form-control" value="{{ $cFreight->cutoff_si }}" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Cutoff CY <span class="text-danger">*</span></label>
                                    <input type="date" name="cutoff_cy" class="form-control" value="{{ $cFreight->cutoff_cy }}" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>ETD <span class="text-danger">*</span></label>
                                    <input type="date" name="etd" class="form-control" value="{{ $cFreight->etd }}" required>
                                </div>
                            </div>

                            <!-- Row 5 -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>ETA <span class="text-danger">*</span></label>
                                    <input type="date" name="eta" class="form-control" value="{{ $cFreight->eta }}" required>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>Remarks</label>
                                    <textarea name="remarks" class="form-control" rows="1" placeholder="Remarks">{{ $cFreight->remarks }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-2">
                            <div class="col-12 text-right">
                                <button type="button" class="btn btn-secondary modal-sidebar-close">Close</button>
                                <button type="submit" class="btn btn-success">Save Booking / Confirm</button>
                            </div>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        let rateRowIndex = 1;

        // Add More Rate Row
        $('#addMoreRateRow').click(function() {
            var newRow = `
                <tr>
                    <td><input type="text" name="rates[${rateRowIndex}][third_party]" class="form-control" placeholder="e.g. Cordellia"></td>
                    <td><input type="text" name="rates[${rateRowIndex}][shipping_line]" class="form-control" required placeholder="e.g. NVOCC"></td>
                    <td><input type="text" name="rates[${rateRowIndex}][container_size]" class="form-control" required placeholder="e.g. 20FT"></td>
                    <td>
                        @if($isBulk)
                            <input type="number" name="rates[${rateRowIndex}][quantity_mt]" class="form-control" required min="0.001" step="0.001" placeholder="e.g. 500">
                        @else
                            <input type="number" name="rates[${rateRowIndex}][no_of_containers]" class="form-control" required min="1" step="1" placeholder="e.g. 20">
                        @endif
                    </td>
                    <td><input type="text" name="rates[${rateRowIndex}][port]" class="form-control" required placeholder="e.g. Ningbo"></td>
                    <td><input type="text" name="rates[${rateRowIndex}][price]" class="form-control" required placeholder="e.g. $25 + locals"></td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger remove-new-rate-row" style="user-select: none;"><i class="ft-trash"></i></button>
                    </td>
                </tr>
            `;
            $('#newRatesTable tbody').append(newRow);
            rateRowIndex++;
            updateRemoveButtons();
        });

        // Remove New Rate Row
        $(document).on('click', '.remove-new-rate-row', function() {
            $(this).closest('tr').remove();
            updateRemoveButtons();
        });

        function updateRemoveButtons() {
            let rows = $('#newRatesTable tbody tr').length;
            if (rows > 1) {
                $('.remove-new-rate-row').prop('disabled', false);
            } else {
                $('.remove-new-rate-row').prop('disabled', true);
            }
        }

        // Save Multiple Rates via AJAX
        $('#addRatesForm').submit(function(e) {
            e.preventDefault();
            
            let $btn = $(this).find('button[type="submit"]');
            $btn.prop('disabled', true).text('Saving...');
            
            $.ajax({
                url: "{{ route('sea-freight.add-rate', $cFreight->id) }}",
                type: 'POST',
                data: $(this).serialize() + "&_token={{ csrf_token() }}",
                success: function(res) {
                    if(res.success) {
                        Swal.fire({
                            icon: "success",
                            title: "Success",
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        openModal($('<button></button>'), "{{ route('sea-freight.edit', $cFreight->id) }}", 'Add Rates & Booking', false, '90%');
                    } else {
                        Swal.fire("Error", res.message, "error");
                        $btn.prop('disabled', false).text('Save New Rates');
                    }
                },
                error: function(err) {
                    Swal.fire("Error", "Error saving rates. Check required fields.", "error");
                    $btn.prop('disabled', false).text('Save New Rates');
                }
            });
        });

        // Approve Existing Rate
        $('.approve-rate-btn').click(function() {
            var rate_id = $(this).data('id');
            var $btn = $(this);
            
            Swal.fire({
                title: 'Are you sure?',
                text: "This rate will be approved. Other approved rates stay approved.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, Approve!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $btn.prop('disabled', true).text('...');
                    $.ajax({
                        url: "{{ route('sea-freight.approve-rate', $cFreight->id) }}",
                        type: 'POST',
                        data: {
                            rate_id: rate_id,
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(res) {
                            if(res.success) {
                                Swal.fire({
                                    icon: "success",
                                    title: "Approved!",
                                    text: res.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                                // Status may change (shortfall covered), refresh the list
                                if (typeof loadFilteredData === 'function') loadFilteredData();
                                openModal($('<button></button>'), "{{ route('sea-freight.edit', $cFreight->id) }}", 'Add Rates & Booking', false, '90%');
                            } else {
                                Swal.fire("Error", res.message, "error");
                                $btn.prop('disabled', false).text('Approve');
                            }
                        },
                        error: function(err) {
                            Swal.fire("Error", "Failed to approve rate. Please try again.", "error");
                            $btn.prop('disabled', false).text('Approve');
                        }
                    });
                }
            });
        });

        // Close the pending shortfall (freight goes back to Booked)
        $('#closeShortfallBtn').click(function() {
            var $btn = $(this);
            Swal.fire({
                title: 'Close Shortfall?',
                text: "The freight will move back to Booked with the rates approved so far.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, Close'
            }).then((result) => {
                if (!result.isConfirmed) return;
                $btn.prop('disabled', true);
                $.ajax({
                    url: "{{ route('sea-freight.shortfall.close', $cFreight->id) }}",
                    type: 'POST',
                    data: { _token: "{{ csrf_token() }}" },
                    success: function(res) {
                        if (res.success) {
                            Swal.fire({ icon: "success", title: "Closed", text: res.message, timer: 1500, showConfirmButton: false });
                            if (typeof loadFilteredData === 'function') loadFilteredData();
                            openModal($('<button></button>'), "{{ route('sea-freight.edit', $cFreight->id) }}", 'Add Rates & Booking', false, '90%');
                        } else {
                            Swal.fire("Error", res.message, "error");
                            $btn.prop('disabled', false);
                        }
                    },
                    error: function() {
                        Swal.fire("Error", "Failed to close the shortfall.", "error");
                        $btn.prop('disabled', false);
                    }
                });
            });
        });

        // Delete Existing Rate
        $('.delete-rate-btn').click(function() {
            var rate_id = $(this).data('id');
            var $btn = $(this);
            
            Swal.fire({
                title: 'Remove Rate?',
                text: "Are you sure you want to remove this rate?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, Remove'
            }).then((result) => {
                if (result.isConfirmed) {
                    $btn.prop('disabled', true).text('...');
                    
                    var deleteUrl = "{{ route('sea-freight.delete-rate', ':id') }}";
                    deleteUrl = deleteUrl.replace(':id', rate_id);
                    
                    $.ajax({
                        url: deleteUrl,
                        type: 'POST',
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(res) {
                            if(res.success) {
                                Swal.fire({
                                    icon: "success",
                                    title: "Removed!",
                                    text: res.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                                openModal($('<button></button>'), "{{ route('sea-freight.edit', $cFreight->id) }}", 'Add Rates & Booking', false, '90%');
                            } else {
                                Swal.fire("Error", res.message, "error");
                                $btn.prop('disabled', false).text('Remove');
                            }
                        },
                        error: function(err) {
                            Swal.fire("Error", "Failed to remove rate.", "error");
                            $btn.prop('disabled', false).text('Remove');
                        }
                    });
                }
            });
        });
    });
</script>
