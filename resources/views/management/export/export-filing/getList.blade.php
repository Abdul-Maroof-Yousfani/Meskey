<style>
    .ef-table{margin:0}
    .ef-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .ef-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .ef-table tbody tr{transition:background .15s}
    .ef-table tbody tr:hover{background:#f8faff}
    .ef-table tbody tr.ef-child:hover{background:transparent}
    .ef-ref{font-weight:700;color:#4a6cf7}
    .ef-muted{font-size:11.5px;color:#94a3b8}
    .ef-buyer{display:flex;align-items:center;gap:10px}
    .ef-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .ef-name{font-weight:600;color:#1e293b}
    .ef-docs{display:inline-flex;align-items:center;gap:6px;background:#eef1fe;color:#4a6cf7;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:700;white-space:nowrap}
    .ef-caret{display:inline-flex;transition:transform .2s}
    .ef-row.has-child{cursor:pointer}
    .ef-table tbody tr.ef-row.open,.ef-table tbody tr.ef-row.open:hover{background:#dbe3ff}
    .ef-row.open>td{border-top:2px solid #4a6cf7 !important;border-bottom:0 !important;font-weight:600}
    .ef-row.open>td:first-child{box-shadow:inset 4px 0 0 #4a6cf7}
    .ef-row.open .ef-caret{transform:rotate(90deg)}
    .ef-act{display:inline-flex;gap:6px}
    .ef-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .ef-act a i{font-size:15px}
    .ef-act .v{background:#eef1fe;color:#4a6cf7}.ef-act .v:hover{background:#dfe5fd}
    .ef-act .e{background:#e7f8f1;color:#059669}.ef-act .e:hover{background:#d3f2e5}
    .ef-act .d{background:#fdecec;color:#dc2626}.ef-act .d:hover{background:#fbdada}
    .ef-child>td{padding:0 !important;border-top:0 !important;background:transparent}
    .ef-table tbody tr.ef-child.open>td{background:#dbe3ff;box-shadow:inset 4px 0 0 #4a6cf7;border-bottom:2px solid #4a6cf7 !important}
    .ef-child-box{margin:0 14px 14px 52px;border-left:3px solid #4a6cf7;background:#fff;border-radius:0 8px 8px 0;box-shadow:0 2px 8px rgba(30,41,59,.06);overflow:hidden;display:none}
    .ef-child-title{font-size:12px;font-weight:700;color:#4a6cf7;text-transform:uppercase;letter-spacing:.5px;padding:10px 14px 6px}
    .ef-remarks{font-size:12.5px;color:#475569;padding:0 14px 8px}
    .ef-sub-table{width:100%;margin:0}
    .ef-sub-table th{font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;padding:7px 14px;background:#f8fafc;border-bottom:1px solid #eef0f4;white-space:nowrap}
    .ef-sub-table td{font-size:13px;padding:9px 14px;border-top:1px solid #f1f3f7;vertical-align:middle}
    .ef-file{display:flex;align-items:center;gap:10px}
    .ef-file-ic{width:34px;height:34px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800;flex-shrink:0;letter-spacing:.3px}
    .ef-file-ic.pdf{background:#fdecec;color:#dc2626}
    .ef-file-ic.img{background:#e7f8f1;color:#059669}
    .ef-file-ic.doc{background:#eef1fe;color:#4a6cf7}
    .ef-file-ic.xls{background:#e6f6ec;color:#15803d}
    .ef-file-ic.other{background:#f1f5f9;color:#64748b}
    .ef-empty{padding:50px 0;text-align:center}
    .ef-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .ef-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .ef-empty p{color:#94a3b8;margin:0}
    #paginationLinks{padding:12px 16px 0}
</style>
@include('management.layouts.partials.expand-list-dark', ['p' => 'ef'])
<table class="table ef-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="18%">Export Order</th>
            <th width="24%">Buyer</th>
            <th width="14%">Documents</th>
            <th width="14%">Created By</th>
            <th width="14%">Created At</th>
            <th width="12%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($filings as $key => $filing)
            @php
                $buyerName = $filing->exportOrder->buyer->name ?? '-';
                $docs = $filing->documents;
            @endphp
            <tr class="ef-row {{ $docs->isNotEmpty() ? 'has-child' : '' }}" data-child="ef-child-{{ $filing->id }}">
                <td class="text-muted">{{ $filings->firstItem() + $key }}</td>
                <td>
                    <div class="ef-ref">{{ $filing->exportOrder->voucher_no ?? '-' }}</div>
                    @if ($filing->exportOrder?->contract_no)
                        <div class="ef-muted">Contract: {{ $filing->exportOrder->contract_no }}</div>
                    @endif
                </td>
                <td>
                    <div class="ef-buyer">
                        <div class="ef-av">{{ strtoupper(mb_substr($buyerName, 0, 1)) }}</div>
                        <div class="ef-name" title="{{ $buyerName }}">{{ Str::limit($buyerName, 30) }}</div>
                    </div>
                </td>
                <td>
                    <span class="ef-docs">
                        @if ($docs->isNotEmpty())
                            <span class="ef-caret"><i class="ft-chevron-right"></i></span>
                        @endif
                        <i class="ft-paperclip"></i> {{ $filing->documents_count }} {{ $filing->documents_count == 1 ? 'Document' : 'Documents' }}
                    </span>
                </td>
                <td>{{ $filing->createdBy->name ?? '-' }}</td>
                <td>
                    <div>{{ $filing->created_at?->format('d M Y') }}</div>
                    <div class="ef-muted">{{ $filing->created_at?->format('h:i A') }}</div>
                </td>
                <td class="text-center">
                    <div class="ef-act">
                        <a class="v" title="View"
                            onclick="openModal(this,'{{ route('export-filing.show', $filing->id) }}','View Filing', true)">
                            <i class="ft-eye"></i>
                        </a>
                        <a class="e" title="Edit"
                            onclick="openModal(this,'{{ route('export-filing.edit', $filing->id) }}','Edit Filing')">
                            <i class="ft-edit-2"></i>
                        </a>
                        <a class="d" title="Delete"
                            onclick="deletemodal('{{ route('export-filing.destroy', $filing->id) }}','{{ route('get.export-filing') }}')">
                            <i class="ft-trash-2"></i>
                        </a>
                    </div>
                </td>
            </tr>
            @if ($docs->isNotEmpty())
                <tr class="ef-child" id="ef-child-{{ $filing->id }}">
                    <td colspan="7">
                        <div class="ef-child-box">
                            <div class="ef-child-title"><i class="ft-paperclip mr-1"></i>Documents ({{ $docs->count() }})</div>
                            @if ($filing->remarks)
                                <div class="ef-remarks"><b>Remarks:</b> {{ $filing->remarks }}</div>
                            @endif
                            <table class="ef-sub-table">
                                <thead>
                                    <tr>
                                        <th>Document</th>
                                        <th>File</th>
                                        <th class="text-right">Size</th>
                                        <th>Uploaded</th>
                                        <th class="text-center">Open / Download</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($docs as $doc)
                                        @php
                                            $ext = strtolower(pathinfo($doc->file_name ?? $doc->file_path, PATHINFO_EXTENSION));
                                            $kind = match (true) {
                                                $ext === 'pdf' => 'pdf',
                                                in_array($ext, ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp', 'bmp']) => 'img',
                                                in_array($ext, ['doc', 'docx']) => 'doc',
                                                in_array($ext, ['xls', 'xlsx', 'csv']) => 'xls',
                                                default => 'other',
                                            };
                                            $bytes = (int) $doc->file_size;
                                            $size = $bytes >= 1048576 ? number_format($bytes / 1048576, 2) . ' MB' : ($bytes > 0 ? number_format($bytes / 1024, 1) . ' KB' : '-');
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="ef-file">
                                                    <div class="ef-file-ic {{ $kind }}">{{ strtoupper($ext ?: 'FILE') }}</div>
                                                    <div class="ef-name">{{ $doc->document_name }}</div>
                                                </div>
                                            </td>
                                            <td class="ef-muted" title="{{ $doc->file_name }}">{{ Str::limit($doc->file_name, 40) }}</td>
                                            <td class="text-right">{{ $size }}</td>
                                            <td>{{ $doc->created_at?->format('d M Y') }}</td>
                                            <td class="text-center">
                                                <div class="ef-act">
                                                    <a class="v" title="Open" href="{{ asset($doc->file_path) }}" target="_blank">
                                                        <i class="ft-external-link"></i>
                                                    </a>
                                                    <a class="e" title="Download" href="{{ asset($doc->file_path) }}" download="{{ $doc->file_name }}">
                                                        <i class="ft-download"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </td>
                </tr>
            @endif
        @empty
            <tr>
                <td colspan="7">
                    <div class="ef-empty">
                        <div class="ic"><i class="ft-folder"></i></div>
                        <h6>No filings found</h6>
                        <p>Try a different search, or create a new filing.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $filings->links() }}
    </div>
</div>

<script>
    // Click a filing row to expand its documents
    $(document).off('click.efChild').on('click.efChild', '.ef-row.has-child', function(e) {
        if ($(e.target).closest('a, button, input, select').length) return;
        $(this).toggleClass('open');
        var opening = $(this).hasClass('open');
        var $child = $('#' + $(this).data('child'));
        // Parent and child share one highlight block
        if (opening) $child.addClass('open');
        $child.find('.ef-child-box').stop(true, true).slideToggle(200, function() {
            if (!opening) $child.removeClass('open');
        });
    });
</script>
