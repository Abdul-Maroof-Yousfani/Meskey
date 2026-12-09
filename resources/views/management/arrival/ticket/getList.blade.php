<style>
    .sticky-table tr.bg-locked :is(th, td) {
        background-color: #e9ecef !important;
    }
    .sticky-table tr.bg-locked:hover :is(th, td) {
        background-color: #dfe3e8 !important;
    }
    .layout-dark .sticky-table tr.bg-locked :is(th, td) {
        background-color: #2b3035 !important;
    }
    .layout-dark .sticky-table tr.bg-locked:hover :is(th, td) {
        background-color: #343a40 !important;
    }

    /* Stage column: clickable pill */
    .tk-stage { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; cursor: pointer; background: #eef3ff; color: #27489a !important; border: 1px solid #d5e0f7; transition: filter .15s; }
    .tk-stage:hover { filter: brightness(.95); text-decoration: none; }
    .tk-stage-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
    .tk-stage.is-current .tk-stage-dot { animation: tkStagePulse 1.4s infinite; }
    .tk-stage.is-done { background: #dcfce7; color: #15803d !important; border-color: #bbf7d0; }
    .tk-stage.is-rejected { background: #fee2e2; color: #b91c1c !important; border-color: #fecaca; }
    @keyframes tkStagePulse { 50% { opacity: .3; } }
    .layout-dark .tk-stage { background: #13263a; color: #9ccaff !important; border-color: #23406a; }
    .layout-dark .tk-stage.is-done { background: #12351f; color: #86efac !important; border-color: #1d5a33; }
    .layout-dark .tk-stage.is-rejected { background: #2a1414; color: #fca5a5 !important; border-color: #5c2020; }

    /* Mobile cards + pagination CSS: public/management/assets/css/mobile-ui.css (section 6) */

    /* Stage pill on the mobile card */
    .tkc-stage-row { margin-top: 8px; }
    .tkc-stage-row .tk-stage { font-size: 11.5px; padding: 3px 10px; }

    /* ⋮ actions menu (Master Control / Maund / Audit Logs) */
    .tk-actions-btn { width: 30px; height: 30px; padding: 0; border-radius: 8px; line-height: 1; }
    .tk-actions.is-open .tk-actions-btn { background: #eef4ff; color: #3466c2; }
    .tk-actions-menu { z-index: 1060; min-width: 220px; padding: 6px; border: 1px solid #e6ebf2; border-radius: 12px; background: #fff; box-shadow: 0 10px 30px rgba(16, 24, 40, .14); }
    .tk-actions-menu .tk-menu-title { padding: 6px 10px 8px; color: #94a3b8; font-size: 10.5px; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; }
    .tk-actions-menu .dropdown-item { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 8px; color: #334155; font-size: 13px; font-weight: 600; cursor: pointer; }
    .tk-actions-menu .dropdown-item:hover, .tk-actions-menu .dropdown-item:focus { background: #f1f5f9; color: #1e293b; }
    .tk-actions-menu .dropdown-divider { margin: 6px 4px; border-color: #eef2f7; }
    .tk-menu-icon { width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 14px; }
    .tk-menu-icon.is-danger { background: #fee2e2; color: #dc2626; }
    .tk-menu-icon.is-info { background: #e0f2fe; color: #0369a1; }
    .layout-dark .tk-actions-menu { background: #1e1e24; border-color: #33343d; }
    .layout-dark .tk-actions-menu .dropdown-item { color: #cbd5e1; }
    .layout-dark .tk-actions-menu .dropdown-item:hover { background: #26272e; color: #fff; }
    .layout-dark .tk-actions-menu .dropdown-divider { border-color: #33343d; }
</style>

{{-- ===== MOBILE: cards (wahi $tickets, koi extra query nahi) ===== --}}
<div class="tkc-list">
    @forelse ($tickets as $row)
        @include('management.arrival.ticket.partials.mobile-card', ['row' => $row])
    @empty
        <div class="tkc-empty">
            <i class="ft-inbox"></i>
            No tickets found
        </div>
    @endforelse
</div>

{{-- ===== DESKTOP: table (mobile par sirf iski pagination dikhti hai) ===== --}}
<div class="tk-table-wrap">
<x-sticky-table :items="$tickets" :leftSticky="3" :rightSticky="1" :emptyMessage="'No purchase orders found'"
    :pagination="$tickets->links()">
    @slot('head')
    <th>Ticket No. </th>
    <th>Commodity</th>
    <th>Stage</th>
    <th>Acc Of.</th>
    <th>Miller</th>
    <th>Net Weight</th>
    <th>Truck No</th>
    <th>Bilty No</th>
    <th>Station</th>
    <th>First QC</th>
    <th>Created</th>
    <th>Action</th>
    @endslot

    @slot('body')
    @foreach ($tickets as $key => $row)
        <tr class="@if ($row->first_qc_status == 'rejected') bg-red @elseif ($row->is_arrival_lock) bg-locked @endif"
            @if ($row->is_arrival_lock) title="Arrival Locked Ticket" @endif>
            <td>
                <p class="m-0">
                    #{{ $row->unique_no }}
                    @if ($row->is_arrival_lock)
                        <i class="ft-lock text-warning ml-1" title="Locked Arrival Ticket" style="font-size: 13px;"></i>
                    @endif
                    <br>
                </p>
            </td>
            <td>
                <p class="m-0">
                    {{ optional($row->product)->name ?? 'No Found' }} <br>
                </p>
            </td>
            <td>
                {{-- Current stage: click opens the tracking drawer --}}
                @php
                    [$stageLabel, $stageState] = $row->tracking_stage;
                @endphp
                <a href="javascript:;" class="tk-stage is-{{ $stageState }}" data-tip="Click to track the ticket"
                    onclick="openModal(this,'{{ route('ticket.tracking', $row->id) }}','Track Ticket: #{{ $row->unique_no }}', true)">
                    <span class="tk-stage-dot"></span>{{ $stageLabel }}
                </a>
            </td>
            <td>
                <p class="m-0">
                    {{ $row->accounts_of_name ?? 'N/A' }} <br>
                </p>
            </td>
            <td>
                <p class="m-0">
                    {{ $row->miller->name ?? 'N/A' }} <br>
                </p>
            </td>
            <td>
                <p class="m-0">
                    {{ $row->net_weight ?? 'N/A' }} <br>
                </p>
            </td>
            <td>
                <p class="m-0">
                    {{ $row->truck_no }}
                    <br>
                </p>
            </td>
            <td>
                <p class="m-0">
                    {{ $row->bilty_no }} <br>
                </p>
            </td>
            <td>
                <p class="m-0">
                    {{ $row->station_name ?? $row->station->name ?? 'N/A' }} <br>
                </p>
            </td>
            <td>
                <label
                    class="badge text-uppercase m-0 {{ $row->first_qc_status == 'rejected' ? 'badge-danger' : 'badge-primary' }}">
                    {{ $row->first_qc_status }} <br>
                </label>
            </td>
            <td>
                {!! dateFormatHtml($row->created_at) !!}
            </td>
            <td>
                <div class="d-flex gap-2 align-items-center justify-content-">

                    <a onclick="openModal(this,'{{ route('ticket.edit', $row->id) }}','View Ticket', true)"
                        class="info p-1 text-center mr-2 position-relative" title="View Ticket">
                        <i class="ft-eye font-medium-3"></i>
                    </a>
                    @if ($row->is_arrival_lock)
                    <a onclick="openModal(this,'{{ route('ticket.edit', $row->id) }}','Edit Ticket', false)"
                        class="warning p-1 text-center mr-2 position-relative" title="Edit Ticket">
                        <i class="ft-edit font-medium-3"></i>
                    </a>
                    @endif
                    @canAccess('arrival-master-control')
                    {{-- Master Control / Maund / Audit Logs in a ⋮ menu (moved to <body> while open, see script below) --}}
                    <div class="tk-actions d-inline-block mr-2">
                        <button type="button" class="btn btn-sm btn-light tk-actions-btn" aria-haspopup="true"
                            data-tip="Master Control & Audit Logs">
                            <i class="ft-more-vertical"></i>
                        </button>
                        <div class="dropdown-menu tk-actions-menu">
                            <div class="tk-menu-title">Ticket #{{ $row->unique_no }}</div>
                            <a class="dropdown-item" href="{{ route('ticket.arrival-revert', $row->id) }}">
                                <span class="tk-menu-icon is-danger"><i class="ft-sliders"></i></span> Master Control
                            </a>
                            <a class="dropdown-item" href="{{ route('ticket.arrival-revert-test', $row->id) }}">
                                <span class="tk-menu-icon is-danger"><i class="ft-sliders"></i></span> Master Control (Maund)
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="javascript:;"
                                onclick="openModal(this,'{{ route('ticket.audit-logs', $row->id) }}?section=ticket_detail','Audit Logs: #{{ $row->unique_no }}', false, '55%')">
                                <span class="tk-menu-icon is-info"><i class="fa fa-history"></i></span> Audit Logs
                            </a>
                        </div>
                    </div>
                    @endcanAccess

                    

                    @if ($row->first_qc_status == 'rejected' && $row->bilty_return_confirmation == 0)
                        <button onclick="confirmBiltyReturn({{ $row->id }})" class="badge badge-warning border-0 mr-2">
                            Confirm Bilty Return
                        </button>
                    @elseif($row->first_qc_status == 'rejected' && $row->bilty_return_confirmation == 1)
                        <button
                            onclick="openModal(this,'{{ route('ticket.get-bilty-attachments', $row->id) }}','Bilty Return Attachments', true)"
                            class="badge badge-success border-0 mr-2">
                            <i class="ft-eye font-medium-3"></i> Return Confirmed
                        </button>
                    @endif
                </div>
            </td>
        </tr>
    @endforeach
    @endslot
</x-sticky-table>
</div>

<script>
    // Mobile card ⋯ actions sheet: ab global - public/management/assets/js/mobile-card-sheet.js (footer me load)

    // ⋮ actions menu: click to open (no Bootstrap .dropdown: the theme opens .dropdown on hover).
    // While open the menu sits on <body>, so the sticky table's scroll box can't cut it.
    // The list reloads by ajax, so bind only once.
    if (!window.tkActionsReady) {
        window.tkActionsReady = true;

        window.tkActionsClose = function () {
            $('body > .tk-actions-menu').each(function () {
                var owner = $(this).data('tkOwner');
                $(this).removeClass('show').removeAttr('style');
                if (owner && document.body.contains(owner)) $(this).appendTo(owner);
                else $(this).remove(); // list reloaded
            });
            $('.tk-actions.is-open').removeClass('is-open');
        };

        // Tooltip on hover: ⋮ menu button + stage pill (made on first hover, so rows loaded later work too)
        $(document).on('mouseenter', '.tk-actions-btn, .tk-stage[data-tip]', function () {
            var $btn = $(this);
            if ($btn.closest('.tk-actions').hasClass('is-open')) return;
            if (window.matchMedia('(hover: none)').matches) return; // touch screens: no tooltip
            if (!$btn.data('bs.tooltip')) {
                $btn.tooltip({
                    title: $btn.data('tip'), placement: 'top', container: 'body', trigger: 'manual',
                    template: '<div class="tooltip tk-tip" role="tooltip"><div class="arrow"></div><div class="tooltip-inner"></div></div>'
                });
            }
            $btn.tooltip('show');
        }).on('mouseleave click', '.tk-actions-btn, .tk-stage[data-tip]', function () {
            if ($(this).data('bs.tooltip')) $(this).tooltip('hide');
        });

        $(document).on('click', '.tk-actions-btn', function (e) {
            e.preventDefault();
            if ($(this).data('bs.tooltip')) $(this).tooltip('hide');
            var owner = this.parentNode, wasOpen = $(owner).hasClass('is-open');
            tkActionsClose();
            if (wasOpen) return;

            var $menu = $(owner).children('.tk-actions-menu');
            $(owner).addClass('is-open');
            $menu.data('tkOwner', owner).appendTo('body').addClass('show');
            var r = this.getBoundingClientRect();
            var w = $menu.outerWidth(), h = $menu.outerHeight();
            var top = r.bottom + 6;
            if (top + h > window.innerHeight - 8) top = Math.max(8, r.top - h - 6); // no room below: open above
            var vw = document.documentElement.clientWidth;
            var left = Math.max(8, Math.min(r.right - w, vw - w - 8));
            $menu.css({ position: 'fixed', top: top, left: left, right: 'auto', transform: 'none' });
        });

        // Outside click closes; a menu option closes after its own click ran
        document.addEventListener('click', function (e) {
            if (!$('.tk-actions.is-open').length || $(e.target).closest('.tk-actions-btn').length) return;
            var $menu = $('body > .tk-actions-menu');
            if ($menu.length && $menu[0].contains(e.target)) {
                if ($(e.target).closest('.dropdown-item').length) setTimeout(tkActionsClose, 0);
                return;
            }
            tkActionsClose();
        }, true);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') tkActionsClose();
        });
        // Any scroll (page or the sticky table) / resize closes it
        document.addEventListener('scroll', function () {
            if ($('.tk-actions.is-open').length) tkActionsClose();
        }, true);
        $(window).on('resize', function () { tkActionsClose(); });
        $(document).ajaxComplete(function () {
            $('body > .tk-actions-menu').filter(function () { return !document.body.contains($(this).data('tkOwner')); }).remove();
            $('body > .tooltip.tk-tip').remove(); // tooltip of a row that was reloaded
        });
    }


    function confirmBiltyReturn(ticketId) {
        Swal.fire({
            title: 'Confirm Bilty Return',
            html: `
            <div class="text-left">
                <div class="mb-3">
                    <label for="biltyReturnReason" class="form-label">Reason for Return</label>
                    <textarea id="biltyReturnReason" class="form-control" placeholder="Enter reason..."></textarea>
                </div>
                <div class="mb-3">
                    <label for="biltyReturnAttachment" class="form-label">Attachment (Optional)</label>
                    <input type="file" id="biltyReturnAttachment" class="form-control">
                </div>
                <div class="mb-3">
                    <label for="weightslip" class="form-label">Weight Slip (Optional)</label>
                    <input type="file" id="weightslipattachment" class="form-control">
                </div>
                <div class="mb-3">
                    <label for="other" class="form-label">Other (Optional)</label>
                    <input type="file" id="otherattachment" class="form-control">
                </div>
            </div>
        `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Confirm Return',
            preConfirm: () => {
                return {
                    reason: document.getElementById('biltyReturnReason').value,
                    attachment: document.getElementById('biltyReturnAttachment').files[0],
                    weightslipattachment: document.getElementById('weightslipattachment').files[0],
                    otherattachment: document.getElementById('otherattachment').files[0]
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('_token', '{{ csrf_token() }}');
                formData.append('_method', 'PUT');
                formData.append('bilty_return_reason', result.value.reason);

                if (result.value.attachment) {
                    formData.append('bilty_return_attachment', result.value.attachment);
                }

                if (result.value.weightslipattachment) {
                    formData.append('weightslip_attachment', result.value.weightslipattachment);
                }

                if (result.value.otherattachment) {
                    formData.append('other_attachment', result.value.otherattachment);
                }

                $.ajax({
                    url: '/arrival/ticket/' + ticketId + '/confirm-bilty-return',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        if (response.success) {
                            Swal.fire(
                                'Confirmed!',
                                'Bilty return has been confirmed.',
                                'success'
                            ).then(() => {
                                // button wala filter laga ho to usi se refresh (auto-filter wapas na lage)
                                if (window.filterRunners && typeof window.filterRunners.filterForm === 'function') {
                                    window.filterRunners.filterForm(true);
                                } else {
                                    filterationCommon(`{{ route('get.ticket') }}`)
                                }
                            });
                        } else {
                            Swal.fire(
                                'Error!',
                                'Something went wrong.',
                                'error'
                            );
                        }
                    },
                    error: function () {
                        Swal.fire(
                            'Error!',
                            'Something went wrong.',
                            'error'
                        );
                    }
                });
            }
        });
    }
</script>
