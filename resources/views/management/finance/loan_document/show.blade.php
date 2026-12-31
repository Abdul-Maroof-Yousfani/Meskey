{{-- Loan > SBP Documentation: side panel for one fully settled disbursement --}}
<div class="row form-mar">
    <div class="col-md-6">
        <div class="form-group">
            <label>Disbursement:</label>
            <input type="text" class="form-control" disabled
                value="#{{ $disbursement->id }} ({{ $disbursement->disbursement_date->format('d-m-Y') }})">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label>Bank:</label>
            <input type="text" class="form-control" disabled value="{{ $disbursement->bank->name ?? '-' }}">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label>Loan Type:</label>
            <input type="text" class="form-control" disabled value="{{ $disbursement->loan_type_label }}">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label>Loan Amount:</label>
            <input type="text" class="form-control" disabled value="{{ number_format($disbursement->loan_amount, 2) }}">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label>Total Paid (Principal + Interest):</label>
            <input type="text" class="form-control" disabled
                value="{{ number_format($schedule['principal_paid_total'] + $schedule['interest_paid_total'] + $schedule['exchange_diff_total'], 2) }}">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label>Settled On:</label>
            <input type="text" class="form-control" disabled
                value="{{ \Carbon\Carbon::parse($schedule['last_date'])->format('d-m-Y') }}">
        </div>
    </div>
</div>

@if ($disbursement->isClosed())
    <div class="row form-mar">
        <div class="col-12">
            <div class="alert alert-success mb-0">
                <i class="ft-lock"></i> <strong>Loan Closed.</strong> Documents can no longer be added or removed.
            </div>
        </div>
    </div>
@endif

{{-- Uploaded documents --}}
<div class="row form-mar">
    <div class="col-12">
        <h6 class="header-heading-sepration">Uploaded Documents (<span id="loanDocCount">{{ $documents->count() }}</span>)</h6>
    </div>
    <div class="col-12">
        <div class="table-responsive">
            <table class="table table-sm m-0" id="loanDocTable">
                <thead>
                    <tr>
                        <th>Document</th>
                        <th>Size</th>
                        <th>Uploaded</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $doc)
                        @include('management.finance.loan_document._doc_row', ['doc' => $doc, 'closed' => $disbursement->isClosed()])
                    @empty
                        <tr class="loan-doc-empty">
                            <td colspan="4" class="text-center text-muted py-3">No documents uploaded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if ($disbursement->isClosed())
    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
        </div>
    </div>
@else
{{-- Upload new documents.
     Upload     -> files are saved and added to the list above, panel stays open
     Save       -> files still selected (not uploaded) are saved, panel closes
     Close Loan -> files still selected are saved, then is_close = 1 --}}
<form action="{{ route('loan-document.store', $disbursement->id) }}" method="POST" id="loanDocForm"
    enctype="multipart/form-data" autocomplete="off" onsubmit="loanDocUploadClick(); return false;">
    @csrf

    <div class="row form-mar">
        <div class="col-12">
            <h6 class="header-heading-sepration">Upload Documents</h6>
            <small class="text-muted d-block mb-2">Har row ek document hai: title likhein aur file select karein.
                "Add More" se aur rows jorein, phir "Upload" dabayein: files save ho kar upar list mein aa jayengi.
                JPG, PNG, PDF, Word, Excel. Max 10 MB each.</small>
        </div>
        <div class="col-12" id="loanDocRows">
            {{-- rows JS se banti hain (template neeche) --}}
        </div>
        <div class="col-12 d-flex flex-wrap" style="gap: 8px;">
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addLoanDocRow()">
                <i class="ft-plus"></i> Add More
            </button>
            <button type="button" class="btn btn-sm btn-primary" id="loanDocUploadBtn" onclick="loanDocUploadClick()">
                <i class="ft-upload"></i> Upload
            </button>
        </div>
    </div>

    <template id="loanDocRowTpl">
        <div class="loan-doc-row border rounded p-2 mb-2">
            <div class="d-flex align-items-center justify-content-between mb-1">
                <strong class="loan-doc-row-no small text-muted">Document 1</strong>
                <button type="button" class="btn btn-sm btn-link text-danger p-0 loan-doc-row-remove"
                    onclick="removeLoanDocRow(this)" title="Remove">
                    <i class="ft-x"></i> Remove
                </button>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group mb-1">
                        <label>Title:</label>
                        <input type="text" data-name="title" class="form-control" maxlength="255"
                            placeholder="e.g. SBP NOC, Bank Closure Letter">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group mb-1">
                        <label>File: <span class="text-danger">*</span></label>
                        <input type="file" data-name="files" class="form-control" multiple
                            accept="image/*,application/pdf,.doc,.docx,.xls,.xlsx">
                    </div>
                </div>
            </div>
        </div>
    </template>

    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
            <button type="button" class="btn btn-primary" onclick="loanDocSave(this)">
                <i class="ft-save"></i> Save
            </button>
            <button type="button" class="btn btn-success" onclick="closeLoanFromSbp(this)">
                <i class="ft-lock"></i> Close Loan
            </button>
        </div>
    </div>
</form>
@endif

<script>
    // ---- Upload rows (Add More) ----
    var loanDocRowIndex = 0;

    function addLoanDocRow() {
        var tpl = document.getElementById('loanDocRowTpl');
        var row = tpl.content.firstElementChild.cloneNode(true);
        var i = loanDocRowIndex++;
        row.querySelector('[data-name="title"]').name = 'items[' + i + '][title]';
        row.querySelector('[data-name="files"]').name = 'items[' + i + '][files][]';
        document.getElementById('loanDocRows').appendChild(row);
        renumberLoanDocRows();
    }

    function removeLoanDocRow(btn) {
        $(btn).closest('.loan-doc-row').remove();
        renumberLoanDocRows();
    }

    // Row numbers + remove button only when more than one row
    function renumberLoanDocRows() {
        var rows = document.querySelectorAll('#loanDocRows .loan-doc-row');
        rows.forEach(function(r, n) {
            r.querySelector('.loan-doc-row-no').textContent = 'Document ' + (n + 1);
            r.querySelector('.loan-doc-row-remove').style.display = rows.length > 1 ? '' : 'none';
        });
    }

    if (document.getElementById('loanDocRows')) addLoanDocRow();

    // ---- Upload / Save / Close Loan ----
    var LOAN_DOC = {
        upload: @json(route('loan-document.store', $disbursement->id)),
        close: @json(route('loan-document.close', $disbursement->id)),
        list: @json(route('get.loan-document')),
        token: $('meta[name="csrf-token"]').attr('content')
    };

    // Files picked in the rows but not uploaded yet
    function loanDocSelectedCount() {
        var n = 0;
        document.querySelectorAll('#loanDocRows input[type="file"]').forEach(function(inp) {
            n += inp.files ? inp.files.length : 0;
        });
        return n;
    }

    function loanDocShowError(xhr, fallback) {
        var res = xhr.responseJSON || {};
        if (xhr.status === 422 && res.errors) {
            var html = '<ul class="text-left mb-0">';
            Object.keys(res.errors).forEach(function(k) {
                res.errors[k].forEach(function(msg) { html += '<li>' + $('<div>').text(msg).html() + '</li>'; });
            });
            Swal.fire({ icon: 'warning', title: 'Validation Error', html: html + '</ul>' });
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: res.message || fallback });
        }
    }

    // Uploads (saves) the selected files; done() runs after (also when nothing was selected)
    function loanDocUpload(done) {
        if (!loanDocSelectedCount()) {
            if (done) done();
            return;
        }
        Swal.fire({ title: 'Uploading', text: 'Please wait...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });

        $.ajax({
            url: LOAN_DOC.upload,
            type: 'POST',
            data: new FormData(document.getElementById('loanDocForm')),
            processData: false,
            contentType: false,
            success: function(res) {
                $('#loanDocTable tbody .loan-doc-empty').remove();
                $('#loanDocTable tbody').prepend(res.html);
                $('#loanDocCount').text($('#loanDocTable tbody tr[data-doc-row]').length);
                // rows khaali karo, ek nayi row
                $('#loanDocRows').empty();
                addLoanDocRow();
                if (done) {
                    Swal.close();
                    done();
                } else {
                    Swal.fire({ icon: 'success', title: 'Uploaded', text: res.success, timer: 1600, showConfirmButton: false });
                }
            },
            error: function(xhr) {
                loanDocShowError(xhr, 'Documents could not be uploaded.');
            }
        });
    }

    function loanDocUploadClick() {
        if (!loanDocSelectedCount()) {
            Swal.fire({ icon: 'info', title: 'No file selected', text: 'Select at least one file to upload.' });
            return;
        }
        loanDocUpload();
    }

    function loanDocClosePanel(el) {
        var $modal = $(el).closest('.modal-sidebar');
        $modal.removeClass('open');
        $modal.find('.modal-tab-content').html('');
        if (typeof filterationCommon === 'function') filterationCommon(LOAN_DOC.list);
    }

    function loanDocPost(url, el, fallback) {
        Swal.fire({ title: 'Saving', text: 'Please wait...', allowOutsideClick: false, didOpen: function() { Swal.showLoading(); } });
        $.ajax({
            url: url,
            type: 'POST',
            data: { _token: LOAN_DOC.token },
            success: function(res) {
                Swal.fire({ icon: 'success', title: 'Success', text: res.success, timer: 1600, showConfirmButton: false });
                loanDocClosePanel(el);
            },
            error: function(xhr) { loanDocShowError(xhr, fallback); }
        });
    }

    // Save: files still selected (not uploaded) are saved, then the panel closes
    function loanDocSave(el) {
        loanDocUpload(function() {
            Swal.fire({ icon: 'success', title: 'Saved', text: 'Documents saved successfully.', timer: 1400, showConfirmButton: false });
            loanDocClosePanel(el);
        });
    }

    // Close Loan: files still selected are saved first, then the loan is closed
    function closeLoanFromSbp(el) {
        var pending = loanDocSelectedCount();

        Swal.fire({
            icon: 'warning',
            title: 'Close this loan?',
            html: (pending ? '<b>' + pending + ' selected file(s) will be uploaded first.</b><br><br>' : '') +
                'After closing, new documents cannot be added and existing ones cannot be deleted.',
            showCancelButton: true,
            confirmButtonText: 'Yes, Close Loan',
            confirmButtonColor: '#28a745'
        }).then(function(result) {
            if (!result.isConfirmed) return;
            loanDocUpload(function() {
                loanDocPost(LOAN_DOC.close, el, 'Loan could not be closed.');
            });
        });
    }

    function deleteLoanDocument(el, url) {
        Swal.fire({
            icon: 'warning',
            title: 'Delete document?',
            text: 'This file will be removed permanently.',
            showCancelButton: true,
            confirmButtonText: 'Delete',
            confirmButtonColor: '#D95000'
        }).then(function(result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    $(el).closest('tr').remove();
                    var left = $('#loanDocTable tbody tr[data-doc-row]').length;
                    $('#loanDocCount').text(left);
                    if (!left) {
                        $('#loanDocTable tbody').html(
                            '<tr class="loan-doc-empty"><td colspan="4" class="text-center text-muted py-3">No documents uploaded yet.</td></tr>'
                        );
                    }
                    // list ka "Documents" count bhi update ho
                    if (typeof filterationCommon === 'function') {
                        filterationCommon(@json(route('get.loan-document')));
                    }
                    Swal.fire({ icon: 'success', title: 'Deleted', text: res.success, timer: 1200, showConfirmButton: false });
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: (xhr.responseJSON && xhr.responseJSON.message) || 'Document could not be deleted.'
                    });
                }
            });
        });
    }
</script>
