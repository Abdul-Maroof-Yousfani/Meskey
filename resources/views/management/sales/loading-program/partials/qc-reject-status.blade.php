{{--
    Sales QC rejected ticket ka status + "Confirm Reject" button.
    Use: list (getList), show, edit. Styles/JS: partials/qc-reject-assets.
    $ticket = LoadingProgramItem (salesQc loaded)
    $showButton = false -> sirf status (view page), button nahi
--}}
@if ($ticket->isSalesQcRejected())
    <div class="qc-reject-status" data-ticket-id="{{ $ticket->id }}">
        @if ($ticket->qc_reject_confirmed)
            <span class="badge badge-danger qc-reject-badge" title="Sales QC Rejected - Rejection Confirmed">
                <i class="ft-x-circle"></i> Reject Confirmed
            </span>
            <div class="qc-reject-meta">
                @if ($ticket->qcRejectConfirmedBy)
                    By {{ $ticket->qcRejectConfirmedBy->name }}
                @endif
                @if ($ticket->qc_reject_confirmed_at)
                    <br>{{ $ticket->qc_reject_confirmed_at->format('d-m-Y H:i') }}
                @endif
                @if (filled($ticket->qc_reject_remarks))
                    <br><span title="{{ $ticket->qc_reject_remarks }}">{{ \Illuminate\Support\Str::limit($ticket->qc_reject_remarks, 40) }}</span>
                @endif
                @foreach ($ticket->qc_reject_attachments ?? [] as $file)
                    <br><a href="{{ asset($file['file_path']) }}" target="_blank" onclick="event.stopPropagation()">
                        <i class="ft-paperclip"></i> {{ \Illuminate\Support\Str::limit($file['file_name'] ?? 'Attachment', 22) }}
                    </a>
                @endforeach
            </div>
        @else
            <span class="badge badge-danger qc-reject-badge" title="Sales QC of this ticket is rejected">
                <i class="ft-alert-triangle"></i> QC Rejected
            </span>
            @if ($showButton ?? true)
            @canAccess('sales-loading-program')
            <button type="button" class="btn qc-confirm-reject-btn"
                data-url="{{ route('sales.loading-program.confirm-qc-reject', $ticket->id) }}"
                data-ticket-id="{{ $ticket->id }}"
                data-ticket-no="{{ $ticket->transaction_number }}"
                onclick="event.stopPropagation(); confirmQcReject(this);">
                <i class="ft-x-circle"></i><span>Confirm Reject</span>
            </button>
            @endcanAccess
            @endif
        @endif
    </div>
@endif
