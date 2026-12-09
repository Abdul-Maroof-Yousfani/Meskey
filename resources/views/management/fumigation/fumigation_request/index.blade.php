@extends('management.layouts.master')
@section('title')
    Fumigation Request
@endsection
@section('content')
    <style>
        .fr-subtitle { color: #6b7a90; font-size: 13px; margin-top: 2px; }

        .fr-toolbar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }

        /* Decision tabs (radio buttons, so the common filter reloads the list on change) */
        .fr-tabs { display: inline-flex; background: #f1f4f9; border-radius: 10px; padding: 4px; gap: 4px; }
        .fr-tabs input { display: none; }
        .fr-tabs label {
            margin: 0; padding: 7px 16px; border-radius: 8px; cursor: pointer; font-weight: 600;
            font-size: 13px; color: #5b6b82; transition: all .15s; user-select: none;
        }
        .fr-tabs label:hover { color: #3466c2; }
        .fr-tabs input:checked + label { background: #fff; color: #3466c2; box-shadow: 0 1px 4px rgba(31, 63, 122, .15); }
        .fr-tabs label i { margin-right: 4px; }

        .fr-search { position: relative; min-width: 280px; }
        .fr-search i {
            position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
            color: #98a6ba; z-index: 2; pointer-events: none; line-height: 1;
        }
        /* Theme .form-control overrides the padding, so force room for the icon */
        .fr-search input.form-control { padding-left: 38px !important; border-radius: 8px; }

        .fr-legend { display: flex; gap: 16px; flex-wrap: wrap; font-size: 12px; color: #6b7a90; margin-top: 12px; }
        .fr-legend span { display: inline-flex; align-items: center; gap: 6px; }
        .fr-legend .fr-dot { width: 10px; height: 10px; border-radius: 3px; display: inline-block; }

        /* ---- Mobile ---- */
        @media (max-width: 767.98px) {
            .fr-subtitle { display: none; }
            .fr-filter-card { background: transparent !important; border: 0 !important; box-shadow: none !important; margin-bottom: 8px; }
            .fr-filter-card .card-header { padding: 0 !important; background: transparent !important; border: 0 !important; }
            .fr-toolbar { flex-direction: column; align-items: stretch; gap: 10px; }
            .fr-tabs { display: flex; width: 100%; }
            /* One line only: small text, no wrap, equal widths */
            .fr-tabs label {
                flex: 1 1 0; min-width: 0; text-align: center; padding: 7px 4px;
                font-size: 11px; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            }
            .fr-tabs label i { font-size: 11px; margin-right: 3px; }
            .fr-search { min-width: 0; width: 100%; }
            .fr-search input.form-control { height: 42px; border-radius: 12px; }
            .fr-legend { gap: 8px 14px; font-size: 11px; }
        }

        .layout-dark .fr-tabs { background: #2a2a2a; }
        .layout-dark .fr-tabs label { color: #b8c2d0; }
        .layout-dark .fr-tabs input:checked + label { background: #1a1a1a; color: #8fb4ff; }
    </style>

    <div class="content-wrapper">
        <section id="extended">
            {{-- mph-head: app-bar on mobile (layouts/partials/mobile-page-head); desktop unchanged --}}
            @include('management.layouts.partials.mobile-page-head')
            <div class="row w-100 mx-auto align-items-center mph-head mb-2">
                <div class="col-8 mph-title-col">
                    <div class="mph-sub">Fumigation</div>
                    <h2 class="page-title mb-0">Fumigation Request</h2>
                    <div class="fr-subtitle">Requests from RM QC, arrival tickets (live insects) and custom requests</div>
                </div>
                <div class="col-4 text-right mph-actions">
                    @if($canCreate)
                        <button type="button" class="btn btn-primary position-relative mph-create"
                            aria-label="Create Request" title="Create Request"
                            onclick="openModal(this,'{{ route('fumigation.request.create') }}','Create Fumigation Request',false,'60%')">
                            <i class="ft-plus mph-create-icon"></i><span class="mph-create-text"><i class="ft-plus mr-1"></i> Create Request</span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="row mt-3 mt-md-0">
                <div class="col-12">
                    {{-- Filters: tabs + search stay inline on mobile too (no filter bottom sheet) --}}
                    <div class="card fr-filter-card mb-md-0">
                        <div class="card-header pb-2">
                            <form id="filterForm" class="form" onsubmit="return false;" data-no-filter-sheet>
                                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">

                                <div class="fr-toolbar">
                                    <div class="fr-tabs" role="tablist">
                                        <input type="radio" name="decision" id="decisionGenerate" value="generate" checked>
                                        <label for="decisionGenerate"><i class="ft-clock"></i> Active</label>

                                        <input type="radio" name="decision" id="decisionNo" value="no">
                                        <label for="decisionNo"><i class="ft-x-circle"></i> Marked No</label>

                                        <input type="radio" name="decision" id="decisionAll" value="all">
                                        <label for="decisionAll"><i class="ft-list"></i> All</label>
                                    </div>

                                    <div class="fr-search">
                                        <i class="ft-search"></i>
                                        <input type="text" class="form-control" id="search" name="search" value=""
                                            placeholder="Search request, QC, ticket, commodity, location...">
                                    </div>
                                </div>

                                <div class="fr-legend">
                                    <span><i class="fr-dot" style="background:#ff586b"></i> Fumigation required</span>
                                    <span><i class="fr-dot" style="background:#f4b400"></i> Pending decision</span>
                                    <span><i class="fr-dot" style="background:#28a745"></i> Work order generated</span>
                                    <span><i class="fr-dot" style="background:#9aa5b5"></i> Marked No</span>
                                </div>
                            </form>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive pt-0" id="filteredData">
                                <table class="table m-0 hide-mobile">
                                    <thead>
                                        <tr>
                                            <th>Request</th>
                                            <th>Commodity</th>
                                            <th>Location</th>
                                            <th class="text-right">Quantity</th>
                                            <th>Status</th>
                                            <th class="text-right">Actions</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('script')
    <script>
        $(document).ready(function () {
            filterationCommon(`{{ route('get.fumigation.request') }}`)
        });

        // "No" = fumigation of the row will not be done: confirm, save, reload the list
        $(document).off('click.cdNo').on('click.cdNo', '.cd-mark-no', function () {
            var url = $(this).data('url');
            Swal.fire({
                icon: 'warning',
                title: 'Mark as No?',
                text: 'Fumigation will not be done for this row, and no work order can be generated for it.',
                showCancelButton: true,
                confirmButtonText: 'Yes, mark No',
                confirmButtonColor: '#D95000',
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $.post(url, { _token: '{{ csrf_token() }}' })
                    .done(function (res) {
                        if (res.catchError) {
                            Swal.fire({ icon: 'error', title: 'Error', text: res.catchError });
                            return;
                        }
                        Swal.fire({ icon: 'success', title: 'Saved', text: res.success, timer: 1500, showConfirmButton: false });
                        $('#filterForm input[name="decision"]:checked').trigger('change'); // reload the list with the current filter
                    })
                    .fail(function () {
                        Swal.fire({ icon: 'error', title: 'Error', text: 'Could not save. Please try again.' });
                    });
            });
        });
    </script>
@endsection
