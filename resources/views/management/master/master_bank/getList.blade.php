@php
    $canManageEmployees = canAccess('manage-Bank-Employees');
    $canViewEmployees = $canManageEmployees || canAccess('View-Bank-Employees');
@endphp
{{-- Same expandable row design as the export order list --}}
<style>
    .eo-row.has-child{cursor:pointer}
    .mb-table tbody tr.eo-row.open,.mb-table tbody tr.eo-row.open:hover{background:#dbe3ff}
    .eo-row.open>td{border-top:2px solid #4a6cf7 !important;border-bottom:0 !important;font-weight:600}
    .eo-row.open>td:first-child{box-shadow:inset 4px 0 0 #4a6cf7}
    .eo-caret{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:5px;background:#eef1fe;color:#4a6cf7;font-size:11px;margin-right:4px;transition:transform .2s}
    .eo-row.open .eo-caret{transform:rotate(90deg)}
    .eo-emp-count{display:inline-flex;align-items:center;margin-top:4px;font-size:11px;font-weight:700;color:#4a6cf7}
    .mb-table tbody tr.eo-child:hover{background:transparent}
    .eo-child>td{padding:0 !important;border-top:0 !important;background:transparent}
    .mb-table tbody tr.eo-child.open>td{background:#dbe3ff;box-shadow:inset 4px 0 0 #4a6cf7;border-bottom:2px solid #4a6cf7 !important}
    .eo-child-box{margin:0 14px 14px 52px;border-left:3px solid #4a6cf7;background:#fff;border-radius:0 8px 8px 0;box-shadow:0 2px 8px rgba(30,41,59,.06);overflow:hidden;display:none}
    .eo-child-title{font-size:12px;font-weight:700;color:#4a6cf7;text-transform:uppercase;letter-spacing:.5px;padding:10px 14px 6px}
    .eo-sub-table{width:100%;margin:0}
    .eo-sub-table th{font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;padding:7px 14px;background:#f8fafc;border-bottom:1px solid #eef0f4;white-space:nowrap}
    .eo-sub-table td{font-size:13px;padding:9px 14px;border-top:1px solid #f1f3f7;vertical-align:middle}
</style>
@include('management.layouts.partials.expand-list-dark', ['p' => 'eo', 'table' => 'mb'])
<table class="table m-0 mb-table">
    <thead>
        <tr>
            <th class="col-sm-1">S no.</th>
            <th class="col-sm-3">Bank Name</th>
            <th class="col-sm-2">Short Name</th>
            <th class="col-sm-3">Description</th>
            <th class="col-sm-1">Status</th>
            <th class="col-sm-2">Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($banks) != 0)
            @foreach ($banks as $key => $row)
                @php $employees = $canViewEmployees ? $row->employees : collect(); @endphp
                <tr class="eo-row {{ $employees->isNotEmpty() ? 'has-child' : '' }}" data-child="bank-employees-{{ $row->id }}">
                    <td>{{ $banks->firstItem() + $key }}</td>
                    <td>
                        <div>{{ $row->name }}</div>
                        @if ($employees->isNotEmpty())
                            <div class="eo-emp-count"><span class="eo-caret"><i class="ft-chevron-right"></i></span>{{ $employees->count() }} {{ Str::plural('Employee', $employees->count()) }}</div>
                        @endif
                    </td>
                    <td>{{ $row->short_name ?? '-' }}</td>
                    <td>{{ $row->description ?? '-' }}</td>
                    <td>
                        @if ($row->status == 'active')
                            <span class="badge badge-success">Active</span>
                        @else
                            <span class="badge badge-danger">Inactive</span>
                        @endif
                    </td>
                    <td>
                        <a onclick="openModal(this,'{{ route('master-bank.show', $row->id) }}','Show Bank')"
                            class="info p-1 text-center position-relative" style="cursor: pointer;">
                            <i class="ft-eye font-medium-3"></i>
                        </a>
                        <a onclick="openModal(this,'{{ route('master-bank.edit', $row->id) }}','Edit Bank')"
                            class="info p-1 text-center position-relative" style="cursor: pointer;">
                            <i class="ft-edit font-medium-3"></i>
                        </a>
                        <a onclick="deletemodal('{{ route('master-bank.destroy', $row->id) }}','{{ route('get.master-bank') }}')"
                            class="danger p-1 text-center mr-2 position-relative" style="cursor: pointer;">
                            <i class="ft-x font-medium-3"></i>
                        </a>
                    </td>
                </tr>
                @if ($employees->isNotEmpty())
                    <tr class="eo-child" id="bank-employees-{{ $row->id }}">
                        <td colspan="6">
                            <div class="eo-child-box">
                                <div class="eo-child-title"><i class="ft-users mr-1"></i>Bank Employees ({{ $employees->count() }})</div>
                                <table class="eo-sub-table">
                                    <thead>
                                        <tr>
                                            <th width="6%">#</th>
                                            <th>Name</th>
                                            <th>Number</th>
                                            <th>Designation</th>
                                            @if ($canManageEmployees)
                                                <th width="12%">Action</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($employees as $employee)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $employee->name }}</td>
                                                <td>{{ $employee->phone ?: '-' }}</td>
                                                <td>{{ $employee->designation ?: '-' }}</td>
                                                @if ($canManageEmployees)
                                                <td>
                                                    <a onclick="openModal(this,'{{ route('master-bank-employee.edit', $employee->id) }}','Edit Bank Employee')"
                                                        class="info p-1 text-center position-relative" style="cursor: pointer;" title="Edit">
                                                        <i class="ft-edit font-medium-3"></i>
                                                    </a>
                                                    <a onclick="deletemodal('{{ route('master-bank-employee.destroy', $employee->id) }}','{{ route('get.master-bank') }}')"
                                                        class="danger p-1 text-center position-relative" style="cursor: pointer;" title="Delete">
                                                        <i class="ft-x font-medium-3"></i>
                                                    </a>
                                                </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </td>
                    </tr>
                @endif
            @endforeach
        @else
            <tr class="ant-table-placeholder">
                <td colspan="6" class="ant-table-cell text-center">
                    <div class="my-5">
                        <svg width="64" height="41" viewBox="0 0 64 41" xmlns="http://www.w3.org/2000/svg">
                            <g transform="translate(0 1)" fill="none" fill-rule="evenodd">
                                <ellipse fill="#f5f5f5" cx="32" cy="33" rx="32" ry="7">
                                </ellipse>
                                <g fill-rule="nonzero" stroke="#d9d9d9">
                                    <path
                                        d="M55 12.76L44.854 1.258C44.367.474 43.656 0 42.907 0H21.093c-.749 0-1.46.474-1.947 1.257L9 12.761V22h46v-9.24z">
                                    </path>
                                    <path
                                        d="M41.613 15.931c0-1.605.994-2.93 2.227-2.931H55v18.137C55 33.26 53.68 35 52.05 35h-40.1C10.32 35 9 33.259 9 31.137V13h11.16c1.233 0 2.227 1.323 2.227 2.928v.022c0 1.605 1.005 2.901 2.237 2.901h14.752c1.232 0 2.237-1.308 2.237-2.913v-.007z"
                                        fill="#fafafa"></path>
                                </g>
                            </g>
                        </svg>
                        <p class="ant-empty-description">No data</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $banks->links() }}
    </div>
</div>

<script>
    // Click a bank row to expand its employees
    $(document).off('click.eoChild').on('click.eoChild', '.eo-row.has-child', function(e) {
        if ($(e.target).closest('a, button, input, select').length) return;
        $(this).toggleClass('open');
        const opening = $(this).hasClass('open');
        const $child = $('#' + $(this).data('child'));
        if (opening) $child.addClass('open');
        $child.find('.eo-child-box').stop(true, true).slideToggle(200, function() {
            if (!opening) $child.removeClass('open');
        });
    });
</script>
