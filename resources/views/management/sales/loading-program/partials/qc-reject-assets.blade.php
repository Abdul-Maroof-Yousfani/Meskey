{{--
    Sales QC rejected ticket: light red highlight + "Confirm Reject" popup (remarks + attachments).
    Include in: loading-program index (list), show, edit. Status markup: partials/qc-reject-status.
--}}
<style>
    /* light red highlight for Sales QC rejected tickets */
    tr.qc-rejected-row > td,
    td.qc-rejected-cell {
        background-color: #f8d0d0 !important;
    }
    tr.qc-rejected-row > td:first-child,
    td.qc-rejected-cell.qc-rejected-first {
        box-shadow: inset 3px 0 0 #e53935;
    }
    tr.qc-rejected-row .form-control,
    tr.qc-rejected-row .select2-container .select2-selection {
        background-color: #fce4e4 !important;
    }
    .qc-reject-status { margin-top: 6px; display: flex; flex-direction: column; align-items: stretch; gap: 5px; }
    .qc-reject-status .qc-reject-badge {
        display: inline-flex; align-items: center; justify-content: center; gap: 4px;
        font-size: 0.72rem; font-weight: 600; padding: 4px 8px; border-radius: 4px; white-space: nowrap;
    }
    .qc-reject-status .qc-confirm-reject-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 5px;
        width: 100%; margin: 0; padding: 5px 10px;
        font-size: 0.75rem; font-weight: 600; line-height: 1.2; white-space: nowrap;
        color: #fff; background-color: #d32f2f; border: 1px solid #c62828; border-radius: 4px;
        box-shadow: 0 1px 3px rgba(198, 40, 40, 0.35);
        transition: background-color .15s ease, box-shadow .15s ease;
    }
    .qc-reject-status .qc-confirm-reject-btn:hover,
    .qc-reject-status .qc-confirm-reject-btn:focus {
        color: #fff; background-color: #b71c1c; border-color: #b71c1c;
        box-shadow: 0 2px 6px rgba(183, 28, 28, 0.45); outline: none;
    }
    .qc-reject-status .qc-confirm-reject-btn i { font-size: 0.85rem; }
    .qc-reject-ticket-no { display: flex; justify-content: center; margin-top: 6px; }
    .qc-reject-status .qc-reject-meta { font-size: 0.7rem; color: #b71c1c; margin-top: 3px; line-height: 1.3; white-space: normal; }
    .tkc-item.qc-rejected-item { background-color: #f8d0d0; border-left: 3px solid #e53935; }
    .swal2-container.qc-reject-swal { z-index: 100000 !important; }
    .qc-reject-swal .swal2-html-container { text-align: left; }
</style>

<script>
    window.confirmQcReject = function (btn) {
        var $btn = $(btn);
        var url = $btn.data('url');
        var ticketId = $btn.data('ticket-id');
        var ticketNo = $btn.data('ticket-no') || '';

        // bootstrap modal focus-trap ki wajah se popup ke input pe focus na rukay
        $(document).off('focusin.bs.modal focusin.modal');

        Swal.fire({
            title: 'Confirm Reject' + (ticketNo ? ' - ' + ticketNo : ''),
            html:
                '<p class="text-danger mb-2"><i class="ft-alert-triangle"></i> Sales QC of this ticket is rejected. Confirm the rejection?</p>' +
                '<div class="form-group mb-2">' +
                    '<label class="mb-1">Remarks <span class="text-danger">*</span></label>' +
                    '<textarea id="qcRejectRemarks" class="form-control" rows="3" placeholder="Enter remarks"></textarea>' +
                '</div>' +
                '<div class="form-group mb-0">' +
                    '<label class="mb-1">Attachments</label>' +
                    '<input type="file" id="qcRejectAttachments" class="form-control" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">' +
                    '<small class="text-muted">jpg, png, pdf, doc, docx - max 10MB each</small>' +
                '</div>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Confirm Reject',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#e53935',
            focusConfirm: false,
            showLoaderOnConfirm: true,
            allowOutsideClick: function () { return !Swal.isLoading(); },
            customClass: { container: 'qc-reject-swal' },
            didOpen: function () {
                var el = document.getElementById('qcRejectRemarks');
                if (el) el.focus();
            },
            preConfirm: function () {
                var remarks = $.trim($('#qcRejectRemarks').val());
                if (!remarks) {
                    Swal.showValidationMessage('Remarks are required');
                    return false;
                }

                var formData = new FormData();
                formData.append('remarks', remarks);
                var files = document.getElementById('qcRejectAttachments').files;
                for (var i = 0; i < files.length; i++) {
                    formData.append('attachments[]', files[i]);
                }

                return new Promise(function (resolve) {
                    $.ajax({
                        url: url,
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        success: function (res) { resolve(res); },
                        error: function (xhr) {
                            var msg = 'Something went wrong';
                            if (xhr.responseJSON) {
                                if (xhr.responseJSON.errors) {
                                    msg = Object.values(xhr.responseJSON.errors).map(function (e) { return e[0]; }).join('<br>');
                                } else {
                                    msg = xhr.responseJSON.error || xhr.responseJSON.message || msg;
                                }
                            }
                            Swal.showValidationMessage(msg);
                            resolve(false);
                        }
                    });
                });
            }
        }).then(function (result) {
            if (!result.isConfirmed || !result.value) return;

            // list, show aur edit - jahan bhi ye ticket dikh raha hai wahan status update
            $('.qc-reject-status[data-ticket-id="' + ticketId + '"]').replaceWith(result.value.html);

            Swal.fire({
                icon: 'success',
                title: 'Rejected',
                text: result.value.success,
                timer: 1800,
                showConfirmButton: false,
                customClass: { container: 'qc-reject-swal' }
            });
        });
    };
</script>
