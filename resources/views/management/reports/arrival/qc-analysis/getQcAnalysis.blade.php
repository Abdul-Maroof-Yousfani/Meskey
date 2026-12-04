<x-sticky-table :items="$tickets" :leftSticky="3" :rightSticky="1" :emptyMessage="'No records found'" :pagination="false">
    @slot('head')
        <th>Ticket #</th>
        <th>Entry Date</th>
        <th>QC Date</th>
        <th>Analys Time</th>
        <th>Total Inner Samples</th>
        <th>Taken By</th>
        <th>Analysis By</th>
        <th>Commodity</th>

        @foreach ($product_slab_types as $slab)
            <th>{{ $slab->name }} ({{ $slab->qc_symbol ?? '' }})</th>
        @endforeach

        @foreach ($arrival_compulsory_qc_params as $compulsory_param)
            <th>{{ $compulsory_param->name }}</th>
        @endforeach
        <th>QC Report</th>
        {{-- <th>Bilty</th>
    <th>Loading Weight</th>
    <th>Arrival Slip</th> --}}
    @endslot

    @slot('body')
        @foreach ($tickets as $row)
            @php
                $sampling = $row->lastInitialSampling;
                $firstInitialSampling = $row->firstInitialSampling;
                $innerSampleCount = (int) ($row->inner_samples_count ?? 0);

                // QC values of the last sampling, keyed by slab type id / qc param id (built in the controller)
                $rowSlabValues = $sampling ? ($slabValues[$sampling->id] ?? []) : [];
                $rowCompulsoryValues = $sampling ? ($compulsoryValues[$sampling->id] ?? []) : [];

                $qcAdvice = $sampling?->decision_making ?? '';
                if (empty($qcAdvice)) {
                    if ($row->first_qc_status == 'rejected' || $sampling?->approved_status == 'rejected') {
                        $qcAdvice = 'Rejected';
                    } elseif ($sampling?->approved_status == 'approved') {
                        $qcAdvice = 'Approved';
                    }
                }

                $qcRemarks = $sampling?->remark ?? '';
            @endphp
            <tr>
                <td>#{{ $row->unique_no ?? '' }}</td>
                <td>{{ formatDate($row->created_at) }}</td>
                <td>{{ formatDate($sampling?->created_at) }}</td>
                <td>{{ $sampling?->created_at ? formatTime($sampling->created_at) : '' }}</td>
                <td>{{ $innerSampleCount }}</td>
                <td>{{ $sampling?->takenByUser?->name ?? ($firstInitialSampling?->takenByUser?->name ?? '') }}</td>
                <td>{{ $sampling?->doneByUser?->name ?? ($sampling?->approvedByUser?->name ?? '') }}</td>
                <td>{{ $row->qcProduct?->name ?? '' }}</td>

                <!-- SLAB DEDUCTIONS -->
                @foreach ($product_slab_types as $slab)
                    @php
                        $initialValue = $rowSlabValues[$slab->id] ?? 0;
                        $slabSymbol = $slab->qc_symbol ?? '';
                    @endphp
                    <td>
                        @if ($initialValue != 0)
                            {{ $initialValue }}
                            {{-- {{ $slabSymbol }} --}}
                        @else
                            0
                        @endif
                    </td>
                @endforeach

                <!-- COMPULSORY QC DEDUCTIONS -->
                @foreach ($arrival_compulsory_qc_params as $compulsory_param)
                    @php
                        $compulsoryValue = $rowCompulsoryValues[$compulsory_param->id] ?? null;
                    @endphp
                    <td>
                        @if ($compulsoryValue !== null && $compulsoryValue !== '')
                            {{ $compulsoryValue }}
                        @else
                            {{ $compulsory_param->default_options ?? '' }}
                        @endif
                    </td>
                @endforeach
                <!-- Action Buttons -->
                <td>
                    <button class="info p-1 text-center mr-2 position-relative btn"
                        onclick="openModal(this,'{{ route('ticket.show', ['ticket' => $row->id, 'source' => 'contract']) }}','Ticket: {{ $row->unique_no }}', true, '90%')">
                        <a href="#"><i class="ft-eye font-medium-3"></i></a>
                    </button>
                </td>
                {{--
            <td>
                <button class="info p-1 text-center mr-2 position-relative btn" @disabled( !$row->freight ||
                    !$row->freight?->bilty_document
                    )
                    @if ($row->freight && $row->freight?->bilty_document) onclick="openImageModal(['{{
                    asset($row->freight->bilty_document) }}'], 'Ticket: {{ $row->unique_no }}')" @endif>
                    <a href="#"><i class="ft-eye font-medium-3"></i></a>
                </button>
            </td>
            <td>
                <button class="info p-1 text-center mr-2 position-relative btn" @disabled( !$row->freight ||
                    !$row->freight?->loading_weight_document
                    )
                    @if ($row->freight && $row->freight?->loading_weight_document) onclick="openImageModal(['{{
                    asset($row->freight->loading_weight_document) }}'], 'Ticket: {{ $row->unique_no }}')" @endif>
                    <a href="#"><i class="ft-eye font-medium-3"></i></a>
                </button>
            </td>
            <td>
                <button class="info p-1 text-center mr-2 position-relative btn" @disabled(!$row->arrivalSlip)
                    @if ($row->arrivalSlip) onclick="openModal(this,'{{ route('arrival-slip.edit', $row->arrivalSlip->id)
                    }}','Ticket: {{ $row->unique_no }}', true, '100%')" @endif>
                    <a href="#"><i class="ft-eye font-medium-3"></i></a>
                </button>
            </td> --}}
            </tr>
        @endforeach
    @endslot
</x-sticky-table>
