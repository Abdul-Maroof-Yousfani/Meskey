<style>
    .coa-tools{display:flex;justify-content:flex-end;gap:8px;padding:0 14px 10px}
    .coa-tools button{border:0;border-radius:8px;background:#eef1fe;color:#4a6cf7;font-size:12px;font-weight:600;padding:6px 12px;cursor:pointer}
    .coa-tools button:hover{background:#dfe5fd}
    .coa-table{margin:0}
    .coa-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .coa-table tbody td{vertical-align:middle;padding:10px 14px;border-top:1px solid #f1f3f7}
    .coa-table tbody tr{transition:background .15s}
    .coa-table tbody tr:hover{background:#f8faff}
    .coa-row.has-child{cursor:pointer}
    .coa-table tbody tr.coa-level-0{background:#fbfcfe}
    .coa-level-0 .coa-name,.coa-level-0 .coa-path{font-weight:700}
    .coa-table tbody tr.coa-row.open,.coa-table tbody tr.coa-row.open:hover{background:#e8edff}
    .coa-row.open>td:first-child{box-shadow:inset 4px 0 0 #4a6cf7}
    .coa-no{display:flex;align-items:center;white-space:nowrap}
    .coa-path{font-weight:600;color:#4a6cf7}
    .coa-caret{display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;width:18px;height:18px;border-radius:5px;background:#eef1fe;color:#4a6cf7;font-size:11px;margin-right:6px;transition:transform .2s}
    .coa-caret-empty{background:transparent}
    .coa-row.open .coa-caret{transform:rotate(90deg)}
    .coa-name{color:#1e293b;font-weight:600}
    .coa-muted{font-size:11.5px;color:#94a3b8}
    .coa-count{display:inline-flex;margin-top:3px;font-size:11px;font-weight:700;color:#4a6cf7}
    .coa-tag{display:inline-block;border-radius:5px;padding:2px 8px;font-size:11.5px;font-weight:700}
    .coa-tag.debit{background:#eef1fe;color:#4a6cf7}
    .coa-tag.credit{background:#e7f8f1;color:#059669}
    .coa-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .coa-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .coa-pill.active{background:#e7f8f1;color:#059669}
    .coa-pill.inactive{background:#fdecec;color:#dc2626}
    .coa-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .coa-act a i{font-size:15px}
    .coa-act .e{background:#e7f8f1;color:#059669}.coa-act .e:hover{background:#d3f2e5}
    .coa-act .locked{background:#f1f5f9;color:#94a3b8;cursor:not-allowed}
    .coa-empty{padding:50px 0;text-align:center}
    .coa-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .coa-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .coa-empty p{color:#94a3b8;margin:0}
    #paginationLinks{padding:12px 16px 0}
</style>

@if ($accounts->count() != 0)
    <div class="coa-tools">
        <button type="button" class="coa-expand-all"><i class="ft-chevrons-down"></i> Expand All</button>
        <button type="button" class="coa-collapse-all"><i class="ft-chevrons-up"></i> Collapse All</button>
    </div>
@endif

<table class="table coa-table">
    <thead>
        <tr>
            <th width="16%">Account No.</th>
            <th width="27%">Account Name</th>
            <th width="20%">Parent</th>
            <th width="8%">Type</th>
            <th width="9%">Status</th>
            <th width="12%">Created</th>
            <th width="8%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @if ($accounts->count() != 0)
            @foreach ($accounts as $account)
                @include('management.master.account.partials.account_row', [
                    'account' => $account,
                    'level' => 0,
                    'parentKey' => null,
                ])
            @endforeach
        @else
            <tr>
                <td colspan="7">
                    <div class="coa-empty">
                        <div class="ic"><i class="ft-layers"></i></div>
                        <h6>No accounts found</h6>
                        <p>Try a different search, or create a new account.</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $accounts->links() }}
    </div>
</div>

<script>
    $(function() {
        $('[data-toggle="tooltip"]').tooltip();
    });

    // Closing a row hides its whole branch, not only the direct sub accounts
    function coaCloseBranch(key) {
        $('.coa-row[data-parent="' + key + '"]').each(function() {
            coaCloseBranch($(this).data('key'));
            $(this).removeClass('open').hide();
        });
    }

    $(document).off('click.coaRow').on('click.coaRow', '.coa-row.has-child', function(e) {
        if ($(e.target).closest('a, button, input, select').length) return;
        var $row = $(this);
        var key = $row.data('key');

        if ($row.hasClass('open')) {
            coaCloseBranch(key);
            $row.removeClass('open');
        } else {
            $('.coa-row[data-parent="' + key + '"]').show();
            $row.addClass('open');
        }
    });

    $(document).off('click.coaAll').on('click.coaAll', '.coa-expand-all, .coa-collapse-all', function() {
        if ($(this).hasClass('coa-expand-all')) {
            $('.coa-row').show();
            $('.coa-row.has-child').addClass('open');
        } else {
            $('.coa-row').removeClass('open');
            $('.coa-row:not(.coa-level-0)').hide();
        }
    });
</script>
