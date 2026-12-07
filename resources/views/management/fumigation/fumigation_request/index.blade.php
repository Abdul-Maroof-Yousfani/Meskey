@extends('management.layouts.master')
@section('title')
    Fumigation Request
@endsection
@section('content')
    <div class="content-wrapper">
        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-6">
                    <h2 class="page-title">Fumigation Request</h2>
                </div>
                @if($canCreate)
                    <div class="col-6 text-right">
                        <button type="button" class="btn btn-primary position-relative"
                            onclick="openModal(this,'{{ route('fumigation.request.create') }}','Create Fumigation Request',false,'60%')">
                            Create Request
                        </button>
                    </div>
                @endif
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <form id="filterForm" class="form">
                                <div class="row">
                                    <div class="col-md-12 my-1">
                                        <div class="row justify-content-end text-right">
                                            <div class="col-md-2 text-left">
                                                <label for="decision" class="form-label">Decision</label>
                                                <select class="form-control" id="decision" name="decision">
                                                    <option value="generate" selected>Generate</option>
                                                    <option value="no">No</option>
                                                    <option value="all">All</option>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                                <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                                <label for="search" class="form-label">Search</label>
                                                <input type="text" class="form-control" id="search"
                                                    placeholder="Search here" name="search" value="">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="table m-0">
                                    <thead>
                                        <tr>
                                            <th>QC / Request No</th>
                                            <th>Date</th>
                                            <th>Job Order</th>
                                            <th>Commodity</th>
                                            <th>Location</th>
                                            <th>Sub Location</th>
                                            <th>Gala</th>
                                            <th class="text-right">Sugg. QTY (kgs)</th>
                                            <th class="text-right">%</th>
                                            <th>Actions</th>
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
                        $('#filterForm select[name="decision"]').trigger('change'); // reload the list with the current filter
                    })
                    .fail(function () {
                        Swal.fire({ icon: 'error', title: 'Error', text: 'Could not save. Please try again.' });
                    });
            });
        });
    </script>
@endsection
