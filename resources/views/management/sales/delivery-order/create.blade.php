{{-- tkf-page / sl-page: mobile form UI (mobile-ui.css section 7 + 23). Desktop same. --}}
<div class="tkf-page sl-page">
<style>
    html,
    body {
        overflow-x: hidden;
    }

    .amount-info-box {
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 15px;
        background-color: #f8f9fa;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .amount-info-box .form-group {
        margin-bottom: 10px;
    }

    .amount-info-box .form-group:last-child {
        margin-bottom: 0;
    }

    .amount-info-box .form-label {
        font-weight: 600;
        font-size: 13px;
    }
</style>

<form action="{{ route('sales.delivery-order.store') }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf

    <input type="hidden" id="listRefresh" value="{{ route('sales.get.delivery-order.list') }}" />
    <input type="hidden" name="attach_to_loading_program" id="attach_to_loading_program" value="0" />

    <div class="row form-mar">
        <div class="col-md-12">
            <div class="row">
                <div class="col-12">
                    <h6 class="header-heading-sepration">Customer & Order Details</h6>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Customer:</label>
                        <select name="customer_id" id="customer_id" onchange="get_sale_orders(); get_receipt_vouchers(); get_journal_vouchers()"
                            class="form-control select2">
                            <option value="">Select Customer</option>
                            @foreach ($customers ?? [] as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Sale Orders:</label>
                        <select name="sale_order_id" id="sale_order"
                            onchange="get_so_detail(), get_so_items(), check_so_type(); validate_expiry(); get_receipt_vouchers(); get_journal_vouchers()"
                            class="form-control select2">
                            <option value="">Select SO</option>
                        </select>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">General Information</h6>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Do No:</label>
                        <input type="text" name="reference_no" id="reference_no" class="form-control" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        {{-- DO date is saving in DB as dispatch date --}}
                        <label class="form-label">Do Date:</label>
                        <input type="date" name="dispatch_date" id="dispatch_date" class="form-control"
                            value="{{ date('Y-m-d') }}" readonly>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Contract Type:</label>
                        <input type="hidden" name="sauda_type" id="sauda_type_hidden">
                        <select name="sauda_type" id="sauda_type" class="form-control select2" disabled>
                            <option value="">Select Contract Type</option>
                            <option value="pohanch">Pohanch</option>
                            <option value="x-mill">X-mill</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Delivery Date:</label>
                        <input type="date" name="delivery_date" id="delivery_date" class="form-control" readonly
                            style="background-color: #e9ecef; pointer-events: none;">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Reference Number:</label>
                        <input type="text" name="ref_no" id="ref_no" class="form-control">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="form-label">Withhold %:</label>
                        <input type="number" step="any" min="0" max="100" name="so_withhold_percentage"
                            id="so_withhold_percentage" value="10" class="form-control"
                            onkeyup="calculate_so_withhold()" onchange="calculate_so_withhold()">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="form-label">Amount to be Held:</label>
                        <input type="number" step="any" name="so_held_amount" id="so_held_amount" class="form-control"
                            readonly>
                    </div>
                </div>

                <div class="col-12 mt-3 advanced" style="display: none">
                    <h6 class="header-heading-sepration">Payment Details</h6>
                </div>
                <div class="col-md-3 advanced" style="display: none">
                    <div class="form-group">
                        <label class="form-label">Receipt Vouchers:</label>
                        <select name="receipt_vouchers[]" id="receipt_vouchers"
                            onchange="add_advance_amount(); change_withhold_amount()" class="form-control select2"
                            multiple>
                            <option value="">Select Receipt Vouchers</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-2 advanced" style="display: none">
                    <div class="form-group">
                        <label class="form-label">Advance Amount:</label>
                        <input type="number" step="any" name="advance_amount" onchange="" id="advance_amount"
                            class="form-control" readonly>
                    </div>
                </div>
                <div class="col-md-2 advanced" style="display: none">
                    <div class="form-group">
                        <label class="form-label">Withhold %:</label>
                        <input type="number" step="any" id="withhold_percentage" value="10" class="form-control"
                            onkeyup="calculate_withhold_by_percentage(this)"
                            onchange="calculate_withhold_by_percentage(this)">
                    </div>
                </div>
                <div class="col-md-2 advanced" style="display: none">
                    <div class="form-group">
                        <label class="form-label">Withhold Amount:</label>
                        <input type="number" step="any" name="withhold_amount" value="0" id="withhold_amount"
                            class="form-control" onkeyup="calculate_percentage_by_withhold(this)"
                            onchange="calculate_percentage_by_withhold(this)">
                    </div>
                </div>
                <div class="col-md-3 advanced" style="display: none">
                    <div class="form-group">
                        <label class="form-label">Withhold Vouchers (RV / JV):</label>
                        <select name="withhold_for_rv[]" id="withhold_for_rv" onchange="validate_withhold_voucher()" class="form-control select2" multiple disabled>
                        </select>
                        <small id="withhold_cover_hint" class="form-text"></small>
                    </div>
                </div>
                <div class="col-md-3 advanced" style="display: none">
                    <div class="form-group">
                        <label class="form-label">Journal Vouchers:</label>
                        <select name="journal_vouchers[]" id="journal_vouchers" onchange="add_advance_amount()" class="form-control select2" multiple>
                            <!-- Options will be populated via AJAX -->
                        </select>
                    </div>
                </div>
                <div class="col-md-2 advanced" style="display: none">
                    <div class="form-group">
                        <label class="form-label">JV Amount:</label>
                        <input type="number" step="any" name="jv_amount" id="jv_amount" class="form-control" value="0" readonly>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Location Details</h6>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Locations:</label>
                        <select name="location_id" id="locations" onchange="selectLocation(this)"
                            class="form-control select2">
                            <option value="">Select Locations</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Factory:</label>
                        <select name="arrival_id[]" id="arrivals" onchange="selectStorage(this)"
                            class="form-control select2" disabled multiple>
                            <option value="">Select Factory </option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">Section:</label>
                        <select name="storage_id[]" id="storages" class="form-control select2" disabled multiple>
                            <option value="">Select Section</option>
                        </select>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <h6 class="header-heading-sepration">Remarks</h6>
                </div>
                <div class="col-12">
                    <div class="form-group">
                        <textarea name="remarks" id="remarks" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            </div>
        </div>



        <!-- Row 3: Customer, Contract Terms, Locations -->






    </div>

    <div class="row form-mar">

        {{-- <div class="col-12 text-right mb-2">
            <button type="button" style="float: right" class="btn btn-sm btn-primary" onclick="addRow()" id="addRowBtn"
                disabled>
                <i class="fa fa-plus"></i>&nbsp; Add New Item
            </button>
        </div> --}}

        <div class="col-md-12">
            <div class="table-responsive" style="overflow-x: auto; white-space: nowrap;">
                <table class="table table-bordered" id="salesInquiryTable" style="min-width:2000px;">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Bag Type</th>
                            <th>Packing</th>
                            <th>No of Bags</th>
                            <th>Quantity (Kg)</th>
                            <th>Rate per Kg</th>
                            <th>Rate per Mond</th>
                            <th>Amount</th>
                            <th>Brand</th>
                            <th>Desc</th>
                            <th style="display: none">Pack Size</th>
                        </tr>
                    </thead>
                    <tbody id="soTableBody">

                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <input type="hidden" id="rowCount" value="0">

    <div class="row bottom-button-bar">
        <div class="col-12 text-end">
            <a type="button"
                class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton me-2">Close</a>
            <button type="submit" class="btn btn-primary submitbutton">Save</button>
        </div>
    </div>
</form>

<script>
    salesInquiryRowIndex = 1;
    so_amount = 0;
    soFactoryMap = {};
    soSectionMap = {};

    $(document).ready(function () {
        $('.select2').select2();
        $('#sauda_type').prop('disabled', true);
        getNumber();
    });

    function validate_expiry() {

        // const do_date = $("#dispatch_date").val();
        // const delivery_date = $("#delivery_date").val();

        // const dispatchDate = new Date(do_date);
        // const deliveryDate = new Date(delivery_date);

        // if(do_date > delivery_date) {
        //     Swal.fire({
        //         icon: 'error',
        //         title: 'Expired!',
        //         text: 'Dispatch date cannot be greater than delivery date.',
        //         confirmButtonText: 'OK'
        //     });
        // }
    }

    sum = 0;
    so_amount = 0;
    remaining_amount = 0;
    soFactoryMap = {};
    soSectionMap = {};

    function applySaudaType(saudaType) {
        const normalized = (saudaType || '').toLowerCase();
        $('#sauda_type').val(normalized).trigger('change');
        $('#sauda_type_hidden').val(normalized);
        $('#sauda_type').prop('disabled', true);
    }

    function updateLocations(locations) {
        const select = $("#locations").select2({ data: locations });
        const current = select.val();
        select.empty();
        select.append('<option value="">Select Locations</option>');

        (locations || []).forEach(loc => {
            select.append(`<option value="${loc.id}">${loc.text}</option>`);
        });

        if (current && locations.find?.(l => String(l.id) === String(current))) {
            select.val(current);
        } else {
            select.val('');
        }

        select.prop('disabled', false).trigger('change');
        select.select2();

        // Reset dependent dropdowns
        $("#arrivals").empty().append('<option value=\"\">Select Factory</option>').prop('disabled', true).trigger('change.select2');
        $("#storages").empty().append('<option value=\"\">Select Section</option>').prop('disabled', true).trigger('change.select2');
    }

    function check_so_type() {
        const type = $("#sale_order").find("option:selected").data("type");
        if (type == 10) {
            $(".advanced").css("display", "block");
        } else {
            $(".advanced").css("display", "none");
        }
    }

    function selectLocation(el) {
        const company = $(el).val();
        const allowedFactories = soFactoryMap[String(company)] || [];

        if (!company) {
            $("#arrivals").prop("disabled", true);
            $("#arrivals").empty();
            $("#storages").prop("disabled", true);
            $("#storages").empty();
            return;
        }

        // Prefer SO-selected factories; fallback to all factories for the location
        if (allowedFactories.length > 0) {
            $("#arrivals").prop("disabled", false).empty();
            allowedFactories.forEach(loc => {
                $("#arrivals").append(`<option value="${loc.id}">${loc.text}</option>`);
            });

            // Auto-select ALL factories
            const allFactoryIds = allowedFactories.map(loc => String(loc.id));
            $("#arrivals").val(allFactoryIds).trigger('change.select2');

            // Populate and select all sections for all selected factories
            selectAllStorages(allFactoryIds);
        } else {
            $("#arrivals").prop("disabled", false);
            $.ajax({
                url: "{{ route('sales.get.arrival-locations') }}",
                method: "GET",
                data: {
                    location_id: company
                },
                dataType: "json",
                success: function (res) {
                    $("#arrivals").empty();

                    res.forEach(loc => {
                        $("#arrivals").append(`
                        <option value="${loc.id}" >
                            ${loc.text}
                        </option>
                    `);
                    });

                    // Auto-select ALL factories
                    const allFactoryIds = res.map(loc => String(loc.id));
                    $("#arrivals").val(allFactoryIds).trigger('change.select2');

                    // Clear sections as no mapping exists
                    $("#storages").empty().prop("disabled", true).trigger('change.select2');
                },
                error: function (error) {

                }
            });
        }
    }

    // Function to populate and select all sections for all selected factories (using SO mapping)
    function selectAllStorages(factoryIds) {
        $("#storages").prop("disabled", false).empty();

        let allSections = [];
        factoryIds.forEach(factoryId => {
            const sections = soSectionMap[String(factoryId)] || [];
            sections.forEach(section => {
                // Avoid duplicates
                if (!allSections.find(s => s.id === section.id)) {
                    allSections.push(section);
                }
            });
        });

        if (allSections.length > 0) {
            allSections.forEach(section => {
                $("#storages").append(`<option value="${section.id}">${section.text}</option>`);
            });

            // Auto-select ALL sections
            const allSectionIds = allSections.map(s => String(s.id));
            $("#storages").val(allSectionIds).trigger('change.select2');
        } else {
            // No sections in mapping, clear list and disable
            $("#storages").empty().prop("disabled", true).trigger('change.select2');
        }
    }

    function selectStorage(el) {
        const arrivals = $(el).val(); // This is now an array since it's multiple select

        if (!arrivals || arrivals.length === 0) {
            $("#storages").prop("disabled", true);
            $("#storages").empty();
            return;
        }

        // Convert to array if single value
        const factoryIds = Array.isArray(arrivals) ? arrivals : [arrivals];

        // We strictly use mapping data, no server fallback
        selectAllStorages(factoryIds);
    }

    function add_advance_amount() {
        let selectedAmounts = $("#receipt_vouchers option:selected")
            .map(function () {
                return $(this).data("amount");
            }).get();

        let selectedJVAmounts = $("#journal_vouchers option:selected")
            .map(function() {
                return $(this).data("amount");
            }).get();

        let sum = 0;
        let rv_sum = 0;
        let jv_sum = 0;
        
        selectedAmounts.forEach(selectedAmount => {
            rv_sum += parseFloat(selectedAmount);
            sum += parseFloat(selectedAmount);
        });

        selectedJVAmounts.forEach(selectedAmount => {
            jv_sum += parseFloat(selectedAmount);
            sum += parseFloat(selectedAmount);
        });

        if (sum > 0) {
            $("#advance_amount").val(rv_sum > 0 ? Math.round(rv_sum) : "");
            $("#jv_amount").val(jv_sum > 0 ? Math.round(jv_sum) : "");
            
            calculate_withhold_by_percentage(document.getElementById('withhold_percentage'));
        } else {
            $("#advance_amount").val("");
            $("#jv_amount").val("");
            $("#withhold_amount").val("0");
            $("#withhold_percentage").val("10");
        }

        update_delivery_date_min();
        change_withhold_amount();
    }

    function calculate_withhold_by_percentage(el) {
        let percentage = parseFloat($(el).val()) || 0;
        if (percentage > 100) percentage = 100;
        if (percentage < 0) percentage = 0;
        $(el).val(percentage);

        let totalAmount = parseFloat(so_amount) || 0;
        if (totalAmount === 0) {
            let do_amount = 0;
            $(".amount").each(function () {
                do_amount += parseFloat($(this).val()) || 0;
            });
            totalAmount = do_amount;
        }

        const withhold = (totalAmount * (percentage / 100)).toFixed(0);
        $("#withhold_amount").val(withhold);
        
        change_withhold_amount();
    }

    function calculate_percentage_by_withhold(el) {
        let withhold = parseFloat($(el).val()) || 0;
        
        let totalAmount = parseFloat(so_amount) || 0;
        if (totalAmount === 0) {
            let do_amount = 0;
            $(".amount").each(function () {
                do_amount += parseFloat($(this).val()) || 0;
            });
            totalAmount = do_amount;
        }

        if (totalAmount > 0) {
            if (withhold > totalAmount) {
                withhold = totalAmount;
                $(el).val(totalAmount);
            }
            if (withhold < 0) {
                withhold = 0;
                $(el).val(0);
            }
            const percentage = (withhold / totalAmount) * 100;
            $("#withhold_percentage").val(percentage.toFixed(2));
        } else {
            $(el).val(0);
            $("#withhold_percentage").val(0);
        }
        change_withhold_amount();
    }

    function update_delivery_date_min() {
        let maxDate = "";
        $("#receipt_vouchers option:selected").each(function () {
            let date = $(this).data("date");
            if (date && (!maxDate || date > maxDate)) {
                maxDate = date;
            }
        });

        if (maxDate) {
            $("#delivery_date").attr("min", maxDate);
            if ($("#delivery_date").val() && $("#delivery_date").val() < maxDate) {
                $("#delivery_date").val(maxDate);
                Swal.fire({
                    icon: 'info',
                    title: 'Delivery Date Adjusted',
                    text: 'Delivery date cannot be before the latest receipt voucher date (' + maxDate + ').',
                    confirmButtonText: 'OK'
                });
            }
        } else {
            // $("#delivery_date").removeAttr("min");
        }
    }

    function change_withhold_amount() {
        const withhold = parseFloat($("#withhold_amount").val()) || 0;
        const advance = parseFloat($("#advance_amount").val()) || 0;
        const jv_amount = parseFloat($("#jv_amount").val()) || 0;

        let totalAmount = parseFloat(so_amount) || 0;
        if (totalAmount === 0) {
            let do_amount = 0;
            $(".amount").each(function () {
                do_amount += parseFloat($(this).val()) || 0;
            });
            totalAmount = do_amount;
        }

        const qtyBalance = parseFloat($("#qty_0").data("qty-balance"));
        let rate = $("#rate_0").val() || $("#rate_per_mond_0").val() || 0;
        let bag_size = $("#bag_size_0").val() || 0;

        if (advance === 0 && jv_amount === 0 && withhold === 0) {
            if (!isNaN(qtyBalance) && rate > 0) {
                $("#qty_0").val(qtyBalance);
                $("#qty_0").prop("readonly", false);
                $("#amount_0").val((parseFloat(rate) * parseFloat(qtyBalance)).toFixed(0));

                if (bag_size > 0) {
                    const no_of_bags = Math.round(parseFloat(qtyBalance) / parseFloat(bag_size));
                    $("#no_of_bags_0").val(isNaN(no_of_bags) ? 0 : no_of_bags);
                }
            }
        } else {
            let remaining_amount = (advance + jv_amount) - withhold;
            if (remaining_amount < 0) remaining_amount = 0;

            if (rate > 0) {
                let qtyVal = remaining_amount / rate;
                
                if (!isNaN(qtyBalance) && qtyVal > qtyBalance) {
                    qtyVal = qtyBalance;
                }

                // Hamesha neeche round (27384.95 -> 27384) taake amount advance se zyada na ho.
                // Pehle 6 decimal pe round taake 199.99999999 jaisa float error 199 na ban jaye.
                qtyVal = Math.floor(Math.round(qtyVal * 1e6) / 1e6);

                $("#qty_0").val(qtyVal);
                $("#qty_0").prop("readonly", true);
                $("#amount_0").val((parseFloat(rate) * parseFloat(qtyVal)).toFixed(0));

                if (bag_size > 0) {
                    const no_of_bags = Math.round(parseFloat(qtyVal) / parseFloat(bag_size));
                    $("#no_of_bags_0").val(isNaN(no_of_bags) ? 0 : no_of_bags);
                }
            }
        }

        const receipt_vouchers = $("#receipt_vouchers");
        const journal_vouchers = $("#journal_vouchers");
        let withholdSelect = $("#withhold_for_rv");
        let currentWithholdVals = withholdSelect.val() || [];

        withholdSelect.empty();

        // Get selected receipt vouchers and add them to withhold_for_rv
        $("#receipt_vouchers option:selected").each(function () {
            const val = $(this).val();
            const text = $(this).text();
            const amount = parseFloat($(this).data('amount')) || 0;

            if (val) {
                withholdSelect.append(
                    `<option value="${val}" data-amount="${amount}">RV: ${text}</option>`
                );
            }
        });

        // Get selected journal vouchers and add them to withhold_for_rv
        $("#journal_vouchers option:selected").each(function () {
            const val = $(this).val();
            const text = $(this).text();
            const amount = parseFloat($(this).data('amount')) || 0;

            if (val) {
                withholdSelect.append(
                    `<option value="${val}" data-amount="${amount}">JV: ${text}</option>`
                );
            }
        });

        // Keep the vouchers picked before that are still in the list
        withholdSelect.val(currentWithholdVals.filter(v => withholdSelect.find(`option[value="${v}"]`).length > 0));

        const hasSelectedVouchers = (receipt_vouchers.val() && receipt_vouchers.val().length > 0) ||
                                    (journal_vouchers.val() && journal_vouchers.val().length > 0);

        if (withhold > 0 && hasSelectedVouchers) {
            withholdSelect.prop("disabled", false);
        } else {
            withholdSelect.prop("disabled", true);
            withholdSelect.val(null);
        }

        withholdSelect.trigger('change.select2');
        validate_withhold_voucher();
    }

    // Withhold is split over the picked vouchers in list order: each one gives up to its balance
    function withhold_cover() {
        const withhold = parseFloat($("#withhold_amount").val()) || 0;
        let covered = 0;
        $("#withhold_for_rv option:selected").each(function () {
            covered += parseFloat($(this).data("amount")) || 0;
        });
        return { withhold: withhold, covered: Math.min(covered, withhold) };
    }

    function validate_withhold_voucher() {
        const hint = $("#withhold_cover_hint");
        const { withhold, covered } = withhold_cover();

        if ($("#withhold_for_rv").prop("disabled") || withhold <= 0) {
            hint.text("").removeClass("text-danger text-success");
            return true;
        }

        const ok = covered + 0.01 >= withhold;
        hint.text("Covered: " + covered.toLocaleString() + " / " + withhold.toLocaleString() + (ok ? "" : " (select more vouchers)"))
            .toggleClass("text-danger", !ok)
            .toggleClass("text-success", ok);
        return ok;
    }

    function addRow() {
        let index = salesInquiryRowIndex++;
        let row = `
        <tr id="row_${index}">
            <td>
                <select name="item_id[]" id="item_id_${index}" class="form-control select2">
                    <option value="">Select Item</option>
                    @foreach ($items ?? [] as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                    @endforeach
                </select>
            </td>
            <td>
                <input type="number" name="qty[]" id="qty_${index}" onkeyup="calc(this)" class="form-control qty" step="0.01" min="0">
            </td>
            <td>
                <input type="number" name="rate[]" id="rate_${index}" onkeyup="calc(this)" class="form-control rate" step="0.01" min="0">
            </td>
            <td>
                <input type="text" name="amount[]" id="amount_${index}" class="form-control amount" readonly>
            </td>
            <td>
                <button type="button" class="btn btn-danger btn-sm removeRowBtn" onclick="removeRow(${index})" style="width:60px;">
                    <i class="fa fa-trash"></i>
                </button>
            </td>
        </tr>
    `;
        $('#salesInquiryBody').append(row);
        $(`#item_id_${index}`).select2();
        $('#row_0 .removeRowBtn').prop('disabled', true);
        $('.removeRowBtn').not('#row_0 .removeRowBtn').prop('disabled', false);
    }

    function removeRow(index) {
        $('#row_' + index).remove();
        if ($('#salesInquiryBody tr').length === 1) {
            $('#row_0 .removeRowBtn').prop('disabled', true);
        }
    }

    function calc(el) {
        const element = $(el).closest("tr");
        const bag_size = $(element).find(".bag_size");
        const no_of_bags = $(element).find(".no_of_bags");
        const qty = $(element).find(".qty");
        const rate = $(element).find(".rate");
        const amount = $(element).find(".amount");

        const balance = parseFloat(no_of_bags.data("balance")) || parseFloat($(element).find(".allowed_value").val()) || null;

        // Calculate no_of_bags from bag_size * qty
        if (bag_size.val() && qty.val()) {
            let bagsResult = Math.round(parseFloat(bag_size.val()) * parseFloat(qty.val()));

            if (balance && bagsResult > balance) {
                // Swal.fire({
                //     icon: 'warning',
                //     title: 'Limit Exceeded',
                //     text: 'No of bags cannot exceed available balance (' + balance + ').',
                // });
                // bagsResult = balance;
                // adjust qty to match the capped bags
                // const limitedQty = parseFloat(bagsResult) / parseFloat(bag_size.val() || 1);
                // qty.val(limitedQty.toFixed(2));
            }

            no_of_bags.val(bagsResult);
        } else {
            no_of_bags.val('');
        }

        // Calculate amount from qty * rate
        const qtyVal = parseFloat(qty.val()) || 0;
        const rateVal = parseFloat(rate.val()) || 0;
        amount.val((qtyVal * rateVal).toFixed(0));

        calculate_so_withhold();
    }

    function validateBagsBeforeSubmit() {
        let valid = true;
        $("#soTableBody tr").each(function () {
            const row = $(this);
            const no_of_bags = row.find(".no_of_bags");
            const bag_size = row.find(".bag_size");
            const qty = row.find(".qty");
            const balance = parseFloat(no_of_bags.data("balance")) || parseFloat(row.find(".allowed_value").val()) || null;

            if (balance) {
                // Ensure latest calc
                if (bag_size.val() && qty.val()) {
                    const bagsResult = Math.round(parseFloat(bag_size.val()) * parseFloat(qty.val()));
                    if (bagsResult > balance) {
                        // valid = false;
                        // Swal.fire({
                        //     icon: 'warning',
                        //     title: 'Limit Exceeded',
                        //     text: 'No of bags cannot exceed available balance (' + balance + ').',
                        // });
                        // return false; // break .each
                    }
                }
            }
        });
        return valid;
    }

    $("#ajaxSubmit").on("submit", function (e) {
        if (!validateBagsBeforeSubmit()) {
            e.preventDefault();
        }
        if (!validate_withhold_voucher()) {
            e.preventDefault();
            e.stopPropagation();
            const { withhold, covered } = withhold_cover();
            Swal.fire({
                icon: 'error',
                title: 'Withhold Not Covered',
                text: 'Selected withhold vouchers cover only ' + covered.toLocaleString() + ' of ' + withhold.toLocaleString() + '. Please select more vouchers.',
                confirmButtonText: 'OK'
            });
            return;
        }
        ask_loading_program_attach(this, e);
    });

    // false: no popup, the DO is attached automatically (same as "Yes"). Set true to ask the user again.
    var SHOW_LOADING_PROGRAM_POPUP = false;

    // SO already has loading programs: ask before saving if this DO should be attached to them too.
    // Asked once per SO and location, so a retry after a validation error does not ask again.
    var loadingProgramAskedFor = null;

    function ask_loading_program_attach(form, e) {
        const formData = new FormData(form);
        const saleOrderId = formData.get('sale_order_id');
        const locationId = formData.get('location_id');
        const key = saleOrderId + '-' + locationId;
        if (!saleOrderId || !locationId || loadingProgramAskedFor === key) return;

        e.preventDefault();
        e.stopImmediatePropagation();
        if (loadingProgramAskedFor === 'checking') return;
        loadingProgramAskedFor = 'checking';

        const save = (attach) => {
            loadingProgramAskedFor = key;
            $('#attach_to_loading_program').val(attach ? 1 : 0);
            $(form).trigger('submit');
        };
        const escapeHtml = (text) => $('<div>').text(text || '-').html();

        $.get("{{ route('sales.get.delivery-order.soLoadingPrograms') }}", {
            sale_order_id: saleOrderId,
            location_id: locationId
        }).done(function (res) {
            if (!res.trucks.length) return save(false);
            if (!SHOW_LOADING_PROGRAM_POPUP) return save(true);

            const rows = res.trucks.map((t, i) => `
                <tr>
                    <td>${i + 1}</td>
                    <td>${escapeHtml(t.ticket_no)}</td>
                    <td><b>${escapeHtml(t.truck_no)}</b></td>
                    <td>${escapeHtml(t.factory)}</td>
                    <td>${escapeHtml(t.gala)}</td>
                    <td>${t.delivery_orders.map(escapeHtml).join('<br>') || '-'}</td>
                </tr>`).join('');
            Swal.fire({
                icon: 'question',
                title: 'Attach to Loading Program?',
                width: 'min(900px, 96vw)',
                html: `
                    <p>This Sale Order already has ${res.loading_programs} Loading Program(s) with ${res.trucks.length} open truck(s).</p>
                    <div class="table-responsive" style="max-height: 45vh; overflow-y: auto;">
                        <table class="table table-bordered table-sm text-left mb-0" style="font-size: 13px;">
                            <thead class="thead-light">
                                <tr>
                                    <th>#</th>
                                    <th>Ticket No</th>
                                    <th>Truck No</th>
                                    <th>Factory</th>
                                    <th>Gala</th>
                                    <th>Delivery Orders</th>
                                </tr>
                            </thead>
                            <tbody>${rows}</tbody>
                        </table>
                    </div>
                    <p class="mt-2 mb-0">Do you want to attach this Delivery Order to these trucks too? It will be attached once it is approved.</p>`,
                showCancelButton: true,
                confirmButtonText: 'Yes, attach',
                cancelButtonText: 'No',
                allowOutsideClick: false,
                allowEscapeKey: false
            }).then((result) => save(result.isConfirmed === true));
        }).fail(() => save(!SHOW_LOADING_PROGRAM_POPUP)); // the check must not block saving the DO
    }

    function get_sale_orders() {
        const customer_id = $("#customer_id").val();


        if (!customer_id) {
            $("#sale_order").empty().append('<option value="" selected>Select Sale Order</option>').trigger('change');
            return;
        }

        $.ajax({
            url: "{{ route('sales.get.delivery-order.getSoAgainstCustomer') }}",
            method: "GET",
            data: {
                customer_id: customer_id
            },
            dataType: "json",
            success: function (res) {
                const data = res.processedData;
                const rawData = res.rawData;

                $("#sale_order").empty();

                // Add default "Select Sale Order" option first
                $("#sale_order").append('<option value="" selected>Select Sale Order</option>');

                data.forEach(item => {
                    $("#sale_order").append(`
                        <option value="${item.id}" 
                                data-type="${item.type}">
                            ${item.text}
                        </option>
                    `);
                });

                $("#sale_order").select2();
            },
            error: function (error) {

            }
        });
    }

    function get_inquiry_data() {
        const inquiry_id = $("#inquiry_id").val();

        $.ajax({
            url: "{{ route('sales.get-sale-inquiry-data') }}",
            method: "GET",
            data: {
                inquiry_id: inquiry_id
            },
            dataType: "html",
            success: function (res) {
                $("#alesInquiryBody").empty();
                $("#salesInquiryBody").html(res);
            },
            error: function (error) {
                console.log(error);
            }
        });

    }

    function getNumber() {
        $.ajax({
            url: "{{ route('sales.get.delivery-order.getnumber') }}",
            method: "GET",
            data: {
                contract_date: $("#dispatch_date").val()
            },
            dataType: "json",
            success: function (res) {
                $("#reference_no").val(res.so_no)
            },
            error: function (error) {
                // Handle errors here
                $('.loader-container').hide();
                console.error("Error:", error);
            }
        });
    }


    function calculate_percentage(el) {
        const percentage = parseFloat($(el).val()) || 0;
        const unused_amount = $("#unused_amount").val();
        const err_message = $(".advance-amount-err-message");

        if (!percentage) {
            $("#advance_amount").val("");
            $("#advance_amount").prop("disabled", false);
            return;
        }
        const so_amount = parseFloat($("#so_amount").val()) || 0;


        const result = (so_amount * percentage) / 100;

        if (result > unused_amount) {
            $(".submitbutton").prop("disabled", true);
            $("#advance_amount").addClass("is-invalid");
            err_message.css("display", "block");
        } else {
            $(".submitbutton").prop("disabled", false);
            $("#advance_amount").removeClass("is-invalid");
            err_message.css("display", "none");
        }

        $("#advance_amount").prop("disabled", true);
        $("#advance_amount").val(result.toFixed(0));
        $("#withhold_amount").val((result * 0.1).toFixed(0));
    }

    function manualChecking() {
        const advance_amount = $("#advance_amount").val();
        const unused_amount = $("#unused_amount").val();
        const err_message = $(".advance-amount-err-message");

        if (parseFloat(advance_amount) > parseFloat(unused_amount)) {
            $(".submitbutton").prop("disabled", true);
            $("#advance_amount").addClass("is-invalid");
            err_message.css("display", "block");
        } else {
            $(".submitbutton").prop("disabled", false);
            $("#advance_amount").removeClass("is-invalid");
            err_message.css("display", "none");
        }
    }


    function get_so_detail() {
        const soId = $("#sale_order").val();
        if (!soId) {
            applySaudaType('');
            updateLocations([]);
            soFactoryMap = {};
            soSectionMap = {};
            $("#delivery_date").val('').prop("readonly", true);
            return;
        }

        $.ajax({
            url: "{{ route('sales.get.delivery-order.details') }}",
            method: "GET",
            data: {
                so_id: soId,
            },
            dataType: "json",
            success: function (res) {
                // $("#amount_received").val(res.amount_received)
                // $("#so_amount").val(res.so_amount)
                // $("#unused_amount").val(res.unused_amount)

                applySaudaType(res.sauda_type);
                updateLocations(res.locations || []);
                soFactoryMap = res.factory_map || {};
                soSectionMap = res.section_map || {};

                // $("#payment_term_id").val(res.payment_term_id);
                // $("#payment_term_id").trigger("change");

                so_amount = res.so_amount;
                setTimeout(calculate_so_withhold, 500);

                $("#delivery_date").val(res.delivery_date);
                $("#delivery_date").prop("readonly", true);

                if (res.remarks !== null && res.remarks !== undefined) {
                    $("#remarks").val(res.remarks);
                }

                validate_expiry();

                calculate_so_withhold();

                // $("#locations").val(res.locations).trigger("change");

            },
            error: function (error) {
                // Handle errors here
                $('.loader-container').hide();
                console.error("Error:", error);
            }
        });
    }

    // get.delivery-order.getRvAgainstSo

    function get_receipt_vouchers() {
        const customer_id = $("#customer_id").val();
        const sale_order_id = $("#sale_order").val();

        if (!customer_id) {
            let select = $("#receipt_vouchers");
            select.empty();
            select.append(
                `<option value='' data-amount="0">Select Receipt Voucher</option>`
            );
            select.trigger('change.select2');
            add_advance_amount();
            return;
        }

        $.ajax({
            url: "{{ route('sales.get.delivery-order.getRvAgainstSo') }}",
            method: "GET",
            data: {
                customer_id: customer_id,
                sale_order_id: sale_order_id
            },
            dataType: "json",
            success: function (res) {
                // Populate receipt_vouchers dropdown
                let select = $("#receipt_vouchers");
                let selectedValues = select.val() || [];
                select.empty();
                select.append(
                    `<option value='' data-amount="0">Select Receipt Voucher</option>`
                );

                res.forEach(item => {
                    select.append(
                        `<option value="${item.id}"
                                data-amount="${item.amount}"
                                data-date="${item.date}">
                            ${item.text}
                        </option>`
                    );
                });

                select.val(selectedValues).trigger('change.select2');
                add_advance_amount();

                if (res.length > 0) {
                    // $(".advanced").show();
                }

                change_withhold_amount();
            },
            error: function (error) {
                // Handle errors here
                $('.loader-container').hide();
                console.error("Error:", error);
            }
        });
    }

    function get_journal_vouchers() {
        const customer_id = $("#customer_id").val();
        const sale_order_id = $("#sale_order").val();
        let selectJv = $("#journal_vouchers");

        if (!customer_id || !sale_order_id) {
            selectJv.empty();
            selectJv.trigger('change.select2');
            add_advance_amount();
            return;
        }

        $.ajax({
            url: "{{ route('sales.get.delivery-order.getJvAgainstCustomer') }}",
            method: "GET",
            data: {
                customer_id: customer_id,
                sale_order_id: sale_order_id
            },
            dataType: "json",
            success: function (res) {
                let selectedValuesJv = selectJv.val() || [];
                selectJv.empty();

                res.forEach(item => {
                    selectJv.append(
                        `<option value="${item.id}"
                                data-amount="${item.amount}">
                            ${item.text}
                        </option>`
                    );
                });

                selectJv.val(selectedValuesJv).trigger('change.select2');
                add_advance_amount();
            },
            error: function (error) {
                console.error("Error fetching JVs:", error);
            }
        });
    }

    function get_so_items() {
        const soId = $("#sale_order").val();
        if (!soId) {
            $('#soTableBody').empty();
            return;
        }

        $.ajax({
            url: "{{ route('sales.get.delivery-order.getSoItems') }}",
            method: "GET",
            data: {
                so_id: soId,
            },
            dataType: "html",
            success: function (res) {
                $('#soTableBody').empty();
                console.log(res);
                $('#soTableBody').html(res);
                $("#locations").val("");
                $("#locations").trigger("change");

                setTimeout(calculate_so_withhold, 500);
            },
            error: function (error) {
                // Handle errors here
                $('.loader-container').hide();
                console.error("Error:", error);
            }
        });
    }

    function calculate_so_withhold() {
        let percentage = parseFloat($("#so_withhold_percentage").val());
        if (isNaN(percentage)) percentage = 0;

        if (percentage < 0) {
            percentage = 0;
            $("#so_withhold_percentage").val(0);
        } else if (percentage > 100) {
            percentage = 100;
            $("#so_withhold_percentage").val(100);
        }

        let do_amount = 0;
        $(".amount").each(function () {
            do_amount += parseFloat($(this).val()) || 0;
        });

        const heldAmount = (so_amount * (percentage / 100)).toFixed(2);
        $("#so_held_amount").val(heldAmount);
    }

    function calculate_so_percentage() {
        let held = parseFloat($("#so_held_amount").val()) || 0;

        let do_amount = 0;
        $(".amount").each(function () {
            do_amount += parseFloat($(this).val()) || 0;
        });

        if (do_amount > 0) {
            if (held > do_amount) {
                held = do_amount;
                $("#so_held_amount").val(do_amount);
            }
            if (held < 0) {
                held = 0;
                $("#so_held_amount").val(0);
            }
            const percentage = (held / so_amount) * 100;
            $("#so_withhold_percentage").val(percentage.toFixed(2));
        } else {
            $("#so_held_amount").val(0);
            $("#so_withhold_percentage").val(0);
        }
    }

    $('.select2').on('select2:open', function (e) {
        // Remove all Select2 scroll blockers from window & parents
        $(document).off('scroll.select2');
        $(window).off('scroll.select2');
        $('*').off('scroll.select2');           // aggressive but often works
    });
</script>
</div>

@include('management.sales.delivery-order.partials.withhold-check')
