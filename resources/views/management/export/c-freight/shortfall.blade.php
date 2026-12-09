{{-- Container shortfall: approved company has fewer containers, logistics sends alternative rates. UI only for now. --}}
<form id="shortfallForm">
    <div class="row">
        <!-- Booking Summary -->
        <div class="col-md-12 mb-3">
            <div class="card shadow-sm">
                <div class="card-header p-2">
                    <h5 class="mb-0">Booking Details</h5>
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
                                <label>Booking No</label>
                                <input type="text" class="form-control" value="{{ $cFreight->booking_no }}" readonly>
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
                                <label>Req. Containers</label>
                                <input type="text" class="form-control" value="{{ $cFreight->requested_containers }}" readonly>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 1. Shortfall -->
        <div class="col-md-12 mb-3">
            <div class="card shadow-sm">
                <div class="card-header p-2">
                    <h5 class="mb-0">1. Container Shortfall</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table m-0" id="shortfallTable">
                            <thead>
                                <tr>
                                    <th style="width: 32%;">Approved Company <span class="text-danger">*</span></th>
                                    <th>Booked Containers</th>
                                    <th>Available Containers <span class="text-danger">*</span></th>
                                    <th>Shortfall</th>
                                    <th>Remarks</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6" class="border-top-0 pt-2 pb-2 px-3">
                                        <button type="button" class="btn btn-primary" id="addShortfallRow"><i class="ft-plus"></i> Add More</button>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Previously added rates -->
        <div class="col-md-12 mb-3">
            <div class="card shadow-sm">
                <div class="card-header p-2">
                    <h5 class="mb-0">2. Previously Added Rates <small class="text-muted">(tick the ones to send again)</small></h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table m-0">
                            <thead>
                                <tr>
                                    <th style="width: 40px;" class="text-center"><input type="checkbox" id="checkAllOld"></th>
                                    <th>Third Party</th>
                                    <th>Shipping Line</th>
                                    <th>Container Size</th>
                                    <th>Port</th>
                                    <th>Price/Amount</th>
                                    <th style="width: 160px;">Containers Available</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($otherRates as $rate)
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" class="old-rate-check" name="old_rates[{{ $rate->id }}][selected]" value="1">
                                        </td>
                                        <td>{{ $rate->third_party }}</td>
                                        <td>{{ $rate->shipping_line }}</td>
                                        <td>{{ $rate->container_size }}</td>
                                        <td>{{ $rate->port }}</td>
                                        <td>{{ $rate->price }}</td>
                                        <td>
                                            <input type="number" name="old_rates[{{ $rate->id }}][no_of_containers]" class="form-control form-control-sm old-rate-qty"
                                                min="1" step="1" value="{{ $rate->no_of_containers }}" disabled>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted p-3">No other rates were added earlier.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. New rates (available at port now) -->
        <div class="col-md-12 mb-3">
            <div class="card shadow-sm">
                <div class="card-header p-2">
                    <h5 class="mb-0">3. New Available Options</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table m-0" id="shortfallNewRatesTable">
                            <thead>
                                <tr>
                                    <th>Third Party</th>
                                    <th>Shipping Line <span class="text-danger">*</span></th>
                                    <th>Container Size <span class="text-danger">*</span></th>
                                    <th>No. of Containers <span class="text-danger">*</span></th>
                                    <th>Port <span class="text-danger">*</span></th>
                                    <th>Price/Amount <span class="text-danger">*</span></th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="7" class="border-top-0 pt-2 pb-2 px-3">
                                        <button type="button" class="btn btn-primary" id="addShortfallRateRow"><i class="ft-plus"></i> Add Option</button>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Totals + submit -->
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="mr-3">Shortfall: <strong id="sumShortfall">0</strong></span>
                    <span class="mr-3">Options Selected: <strong id="sumOptions">0</strong> containers</span>
                    <span id="optionsHint" class="text-muted"></span>
                </div>
                <div>
                    <button type="button" class="btn btn-secondary modal-sidebar-close">Close</button>
                    <button type="submit" class="btn btn-success">Send for Approval</button>
                </div>
            </div>
        </div>
    </div>
</form>

<template id="approvedOptionsTpl">
    <option value="">Select Approved Company</option>
    @foreach($approvedRates as $rate)
        <option value="{{ $rate->id }}" data-containers="{{ $rate->effective_containers }}">{{ $rate->third_party ? $rate->third_party . ' / ' : '' }}{{ $rate->shipping_line }} ({{ $rate->container_size }}, {{ $rate->price }})</option>
    @endforeach
</template>

<script>
    $(document).ready(function() {
        let newRowIndex = 0;
        let shortRowIndex = 0;

        // Approved company options, rendered once and reused for every shortfall row
        const approvedOptions = $('#approvedOptionsTpl').html();

        function shortfallRow(i) {
            return `
                <tr>
                    <td><select name="shortfalls[${i}][rate_id]" class="form-control short-rate" required>${approvedOptions}</select></td>
                    <td><input type="text" class="form-control short-booked" readonly></td>
                    <td><input type="number" name="shortfalls[${i}][available_containers]" class="form-control short-available" min="0" step="1" required placeholder="e.g. 50"></td>
                    <td><input type="text" class="form-control font-weight-bold text-danger short-qty" readonly></td>
                    <td><input type="text" name="shortfalls[${i}][remarks]" class="form-control" placeholder="Remarks"></td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger remove-short-row" style="user-select: none;"><i class="ft-trash"></i></button>
                    </td>
                </tr>`;
        }

        // A company can be picked in one shortfall row only
        function syncCompanyOptions() {
            let picked = $('.short-rate').map(function() { return $(this).val(); }).get().filter(Boolean);
            $('.short-rate').each(function() {
                let own = $(this).val();
                $(this).find('option[value!=""]').each(function() {
                    $(this).prop('disabled', this.value !== own && picked.includes(this.value));
                });
            });
            $('.remove-short-row').prop('disabled', $('#shortfallTable tbody tr').length <= 1);
        }

        function addShortfallRow() {
            $('#shortfallTable tbody').append(shortfallRow(shortRowIndex++));
            syncCompanyOptions();
        }

        function newRateRow(i) {
            return `
                <tr>
                    <td><input type="text" name="new_rates[${i}][third_party]" class="form-control" placeholder="e.g. Cordellia"></td>
                    <td><input type="text" name="new_rates[${i}][shipping_line]" class="form-control" required placeholder="e.g. NVOCC"></td>
                    <td><input type="text" name="new_rates[${i}][container_size]" class="form-control" required placeholder="e.g. 20FT"></td>
                    <td><input type="number" name="new_rates[${i}][no_of_containers]" class="form-control new-rate-qty" required min="1" step="1" placeholder="e.g. 20"></td>
                    <td><input type="text" name="new_rates[${i}][port]" class="form-control" required placeholder="e.g. Ningbo"></td>
                    <td><input type="text" name="new_rates[${i}][price]" class="form-control" required placeholder="e.g. $25 + locals"></td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger remove-shortfall-row" style="user-select: none;"><i class="ft-trash"></i></button>
                    </td>
                </tr>`;
        }

        // Per row: shortfall = booked containers of the company - available now; total = sum of rows
        function shortfall() {
            let total = 0;
            $('#shortfallTable tbody tr').each(function() {
                let $sel = $(this).find('.short-rate');
                let booked = parseInt($sel.find('option:selected').data('containers')) || 0;
                let available = parseInt($(this).find('.short-available').val());
                let rowShort = ($sel.val() && !isNaN(available)) ? Math.max(booked - available, 0) : '';
                $(this).find('.short-qty').val(rowShort);
                total += rowShort || 0;
            });
            return total;
        }

        function refreshTotals() {
            let short = shortfall();
            let options = 0;
            $('.old-rate-check:checked').each(function() {
                options += parseInt($(this).closest('tr').find('.old-rate-qty').val()) || 0;
            });
            $('.new-rate-qty').each(function() {
                options += parseInt($(this).val()) || 0;
            });

            $('#sumShortfall').text(short);
            $('#sumOptions').text(options);
            $('#optionsHint')
                .text(short > 0 && options < short ? '(options are less than the shortfall)' : '')
                .toggleClass('text-danger', short > 0 && options < short);
        }

        $(document).on('change', '.short-rate', function() {
            let $row = $(this).closest('tr');
            let booked = $(this).find('option:selected').data('containers');
            $row.find('.short-booked').val($(this).val() ? booked : '');
            $row.find('.short-available').attr('max', booked || null);
            syncCompanyOptions();
            refreshTotals();
        });

        $(document).on('input', '.short-available', refreshTotals);

        $('#addShortfallRow').click(addShortfallRow);

        $(document).on('click', '.remove-short-row', function() {
            $(this).closest('tr').remove();
            syncCompanyOptions();
            refreshTotals();
        });

        addShortfallRow();

        $('#checkAllOld').change(function() {
            $('.old-rate-check').prop('checked', this.checked).trigger('change');
        });

        // Containers input is only editable for ticked rates
        $(document).on('change', '.old-rate-check', function() {
            $(this).closest('tr').find('.old-rate-qty').prop('disabled', !this.checked).prop('required', this.checked);
            refreshTotals();
        });

        $(document).on('input', '.old-rate-qty, .new-rate-qty', refreshTotals);

        $('#addShortfallRateRow').click(function() {
            $('#shortfallNewRatesTable tbody').append(newRateRow(newRowIndex++));
        });

        $(document).on('click', '.remove-shortfall-row', function() {
            $(this).closest('tr').remove();
            refreshTotals();
        });

        // Save: freight moves to Pending Requests as "Pending Shortfall"
        $('#shortfallForm').submit(function(e) {
            e.preventDefault();
            let $form = $(this);
            let $btn = $form.find('button[type="submit"]');
            $btn.prop('disabled', true).text('Sending...');

            $.ajax({
                url: "{{ route('sea-freight.shortfall.store', $cFreight->id) }}",
                type: 'POST',
                data: $form.serialize() + "&_token={{ csrf_token() }}",
                success: function(res) {
                    if (res.success) {
                        Swal.fire({ icon: "success", title: "Sent", text: res.message, timer: 1500, showConfirmButton: false });
                        $form.closest('.modal-sidebar').removeClass('open').find('.modal-tab-content').html('');
                        $("body").removeClass("drawer-opened");
                        if (typeof loadFilteredData === 'function') loadFilteredData();
                    } else {
                        Swal.fire("Error", res.message, "error");
                        $btn.prop('disabled', false).text('Send for Approval');
                    }
                },
                error: function(xhr) {
                    let msg = "Error saving the shortfall.";
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        msg = Object.values(xhr.responseJSON.errors).flat().join('\n');
                    }
                    Swal.fire("Error", msg, "error");
                    $btn.prop('disabled', false).text('Send for Approval');
                }
            });
        });
    });
</script>
