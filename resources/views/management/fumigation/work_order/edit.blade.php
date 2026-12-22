@php
    $req = $workOrder->fumigationRequest;
    $ref = $req?->reference;
    $inventoryLabels = ['own' => 'Own Inventory', 'fumigation_company' => 'Fumigation Company Inventory'];
    // Saved item rows, or one empty row to start with
    $itemRows = $workOrder->items->isNotEmpty()
        ? $workOrder->items->map(fn ($i) => ['item_id' => $i->item_id, 'quantity' => $i->quantity])->all()
        : [['item_id' => null, 'quantity' => null]];
    // View button (view permission): same popup, nothing editable, no Save
    $readOnly = $readOnly ?? false;
@endphp

<form action="{{ route('fumigation.work-order.update', $workOrder->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.fumigation.work-order') }}">
    @include('management.fumigation.partials.work_order_chain')
    <fieldset @disabled($readOnly)>
    <h6 class="header-heading-sepration">Work Order Details</h6>
    <div class="row">
        <div class="col-md-3">
            <div class="form-group">
                <label>Work Order No</label>
                <input type="text" class="form-control" value="{{ $workOrder->work_order_no }}" disabled>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>Work Order Date</label>
                <input type="text" class="form-control"
                    value="{{ $workOrder->work_order_date ? $workOrder->work_order_date->format('d-m-Y') : '-' }}" disabled>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>QC No</label>
                <input type="text" class="form-control" value="{{ $req?->isArrivalTicket() ? 'Ticket: ' . ($ref->unique_no ?? '-') : ($ref->qc->qc_no ?? '-') }}" disabled>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>Job Order No</label>
                <input type="text" class="form-control" value="{{ $ref->qc->jobOrder->job_order_no ?? '-' }}" disabled>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-group">
                <label>Commodity</label>
                <input type="text" class="form-control" value="{{ $req?->commodity?->name ?? '-' }}" disabled>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>Location</label>
                <input type="text" class="form-control" value="{{ $req?->sub_location?->name ?? '-' }}" disabled>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>Sub Location</label>
                <input type="text" class="form-control" value="{{ $req?->gala?->name ?? '-' }}" disabled>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>Sugg. QTY (kgs)</label>
                <input type="text" class="form-control"
                    value="{{ $req?->qty !== null ? number_format($req->qty, 2) : '-' }}" disabled>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-group">
                <label>Fumigation By</label>
                <input type="text" class="form-control"
                    value="{{ $workOrder->fumigation_by === 'external' ? 'External' : 'Internal (Ourselves)' }}" disabled>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>Fumigation Type</label>
                <input type="text" class="form-control"
                    value="{{ $workOrder->fumigation_type ? ucfirst($workOrder->fumigation_type) : '-' }}" disabled>
            </div>
        </div>
        @if($workOrder->fumigation_by === 'external')
            <div class="col-md-3">
                <div class="form-group">
                    <label>Fumigation Company</label>
                    <input type="text" class="form-control" value="{{ $workOrder->fumigationCompany->name ?? '-' }}" disabled>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label>Inventory</label>
                    <input type="text" class="form-control"
                        value="{{ $inventoryLabels[$workOrder->inventory_owner] ?? '-' }}" disabled>
                </div>
            </div>
        @endif
        <div class="col-md-3">
            <div class="form-group">
                <label>Dosage</label>
                <input type="text" class="form-control" value="{{ $workOrder->dosage ?: '-' }}" disabled>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>MT</label>
                <input type="text" class="form-control" value="{{ $workOrder->quantity_mt ?? '-' }}" disabled>
            </div>
        </div>
        <div class="col-12">
            <div class="form-group">
                <label>Review</label>
                <textarea class="form-control" rows="2" disabled>{{ $workOrder->review }}</textarea>
            </div>
        </div>
    </div>

    <h6 class="header-heading-sepration">Status</h6>
    <div class="row">
        <div class="col-md-3">
            <div class="form-group">
                <label for="wo_status">Status</label>
                <select class="form-control" id="wo_status" name="status">
                    <option value="pending" {{ $workOrder->status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="completed" {{ $workOrder->status === 'completed' ? 'selected' : '' }}>Completed</option>
                </select>
            </div>
        </div>
    </div>

    <div id="woCompletionFields" style="display: none;">
        <h6 class="header-heading-sepration">Completion</h6>
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    <label for="completion_date">Completion Date</label>
                    <input type="date" class="form-control wo-exposure-input" id="completion_date" name="completion_date"
                        value="{{ $workOrder->completion_date ? $workOrder->completion_date->format('Y-m-d') : '' }}">
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="completion_time">Completion Time</label>
                    <input type="time" class="form-control wo-exposure-input" id="completion_time" name="completion_time"
                        value="{{ $workOrder->completion_time ? substr($workOrder->completion_time, 0, 5) : '' }}">
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-group">
                    <label for="exposure_days">Exposure Days</label>
                    <input type="number" class="form-control wo-exposure-input" id="exposure_days" name="exposure_days"
                        min="0" step="1" placeholder="0" value="{{ $workOrder->exposure_days }}">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label for="exposure_end">Exposure End Date &amp; Time</label>
                    <input type="text" class="form-control" id="exposure_end" placeholder="Auto calculated" readonly>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    <label for="completion_dosage">Dosage</label>
                    <input type="text" class="form-control" id="completion_dosage" name="dosage" maxlength="100"
                        value="{{ $workOrder->completion_dosage ?? $workOrder->dosage }}" placeholder="Enter dosage">
                </div>
            </div>
        </div>

        @if($workOrder->usesOwnItems())
        <h6 class="header-heading-sepration">Items Used</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-2" id="woItemsTable">
                <thead class="thead-light">
                    <tr>
                        <th width="5%">#</th>
                        <th width="55%">Item</th>
                        <th width="25%">Quantity</th>
                        <th width="15%" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($itemRows as $i => $row)
                    <tr class="wo-item-row">
                        <td class="wo-item-sr">{{ $i + 1 }}</td>
                        <td>
                            {{-- Saves the item id (not the name) --}}
                            <select class="form-control form-control-sm wo-item-select" name="items[{{ $i }}][item_id]">
                                <option value="">Select Item</option>
                                @foreach($items as $product)
                                    <option value="{{ $product->id }}" {{ (string) $row['item_id'] === (string) $product->id ? 'selected' : '' }}>
                                        {{ $product->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input type="number" class="form-control form-control-sm wo-item-qty" name="items[{{ $i }}][quantity]"
                                min="0" step="0.01" placeholder="0.00" value="{{ $row['quantity'] }}">
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-danger wo-item-remove" {{ count($itemRows) === 1 ? 'disabled' : '' }}>
                                <i class="ft-x"></i>
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @unless($readOnly)
            <div class="text-right mb-3">
                <button type="button" class="btn btn-sm btn-success" id="woItemAddMore">
                    <i class="ft-plus mr-1"></i> Add More
                </button>
            </div>
        @endunless
        @endif
    </div>
    </fieldset>

    @unless($readOnly)
        <div class="row">
            <div class="col-12 text-right">
                <button type="submit" class="btn btn-primary" id="saveWorkOrderStatus">Save</button>
            </div>
        </div>
    @endunless
</form>

<script>
    (function () {
        function pad(n) { return (n < 10 ? '0' : '') + n; }

        // Completion date + time + exposure days => exposure end (dd-mm-YYYY hh:mm AM/PM)
        function calcExposureEnd() {
            var date = $('#completion_date').val();
            var time = $('#completion_time').val();
            var days = parseInt($('#exposure_days').val(), 10);

            if (!date || !time || isNaN(days) || days < 0) {
                $('#exposure_end').val('');
                return;
            }

            var d = new Date(date + 'T' + time);
            if (isNaN(d.getTime())) { $('#exposure_end').val(''); return; }
            d.setDate(d.getDate() + days);

            var h = d.getHours(), ampm = h >= 12 ? 'PM' : 'AM';
            h = h % 12 || 12;
            $('#exposure_end').val(pad(d.getDate()) + '-' + pad(d.getMonth() + 1) + '-' + d.getFullYear()
                + ' ' + pad(h) + ':' + pad(d.getMinutes()) + ' ' + ampm);
        }

        function toggleCompletion() {
            $('#woCompletionFields').toggle($('#wo_status').val() === 'completed');
        }

        // Line items: renumber names (items[n][...]) and the # column after add / remove
        function reindexItems() {
            var $rows = $('#woItemsTable tbody .wo-item-row');
            $rows.each(function (i) {
                $(this).find('.wo-item-sr').text(i + 1);
                $(this).find('select, input').each(function () {
                    var name = $(this).attr('name');
                    if (name) $(this).attr('name', name.replace(/items\[\d+\]/, 'items[' + i + ']'));
                });
            });
            $rows.find('.wo-item-remove').prop('disabled', $rows.length === 1);
        }

        $('#woItemAddMore').on('click', function () {
            var $row = $('#woItemsTable tbody .wo-item-row').first().clone();
            $row.find('select').val('');
            $row.find('input').val('');
            $('#woItemsTable tbody').append($row);
            reindexItems();
        });

        $('#woItemsTable').on('click', '.wo-item-remove', function () {
            if ($('#woItemsTable tbody .wo-item-row').length > 1) {
                $(this).closest('tr').remove();
                reindexItems();
            }
        });

        $('#wo_status').on('change', toggleCompletion);
        $('.wo-exposure-input').on('input change', calcExposureEnd);
        toggleCompletion();
        calcExposureEnd();
    })();
</script>
