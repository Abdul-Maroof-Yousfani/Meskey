@extends('management.layouts.master')
@section('title')
    Accounts Ledgers
@endsection
@section('content')
    <style>
        /* Rows and summary popup of the ledger report. Night and space modes only change the colours below */
        body {
            --tx-filter-bg: darkseagreen; --tx-filter-text: inherit;
            --tx-open-bg: #e8f4fd; --tx-open-text: inherit; --tx-open-figure: #0066cc;
            --tx-close-bg: #fff3cd; --tx-close-figure: #856404;
            --tx-good-bg: #d4edda; --tx-good-line: #c3e6cb; --tx-good-text: #155724;
            --tx-bad-bg: #f8d7da; --tx-bad-line: #f5c6cb; --tx-bad-text: #721c24;
        }
        body.layout-dark {
            --tx-filter-bg: #1d4a38; --tx-filter-text: #d3f5e4;
            --tx-open-bg: #16304f; --tx-open-text: #d5e6fb; --tx-open-figure: #8ec5ff;
            --tx-close-bg: #3d3212; --tx-close-figure: #ffd76a;
            --tx-good-bg: #12352a; --tx-good-line: #2c7a5b; --tx-good-text: #9be8c4;
            --tx-bad-bg: #431b26; --tx-bad-line: #9c3a4c; --tx-bad-text: #ffb3bf;
        }
        #transactionTable thead { position: sticky; top: 0; z-index: 10; box-shadow: 0 2px 2px -1px rgba(0, 0, 0, .1); }
        #transactionTable .tx-filter th { background: var(--tx-filter-bg); color: var(--tx-filter-text); font-size: 14px; }
        #transactionTable .tx-opening td { background: var(--tx-open-bg); color: var(--tx-open-text); }
        #transactionTable tfoot { position: sticky; bottom: 0; z-index: 10; box-shadow: 0 -2px 2px -1px rgba(0, 0, 0, .1); }
        #transactionTable tfoot.tx-good td { background: var(--tx-good-bg); color: var(--tx-good-text); border-top: 3px solid var(--tx-good-line); }
        #transactionTable tfoot.tx-bad td { background: var(--tx-bad-bg); color: var(--tx-bad-text); border-top: 3px solid var(--tx-bad-line); }
        .tx-summary .tx-open { background: var(--tx-open-bg); color: var(--tx-open-text); }
        .tx-summary .tx-open span + span { color: var(--tx-open-figure); }
        .tx-summary .tx-close { background: var(--tx-close-bg); }
        .tx-summary .tx-close span + span { color: var(--tx-close-figure); }
        .tx-summary .tx-good { background: var(--tx-good-bg); color: var(--tx-good-text); }
        .tx-summary .tx-bad { background: var(--tx-bad-bg); color: var(--tx-bad-text); }
        /* The theme's hover text is dark, and links are too dim on a dark table */
        body.layout-dark #transactionTable tbody tr:not(.tx-opening):hover { background: rgba(255, 255, 255, .07); color: #fff; }
        body.layout-dark #transactionTable tbody a { color: #9dbcff; }
    </style>
    <div class="content-wrapper">
        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                    <h2 class="page-title">Accounts Ledgers</h2>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <form id="filterForm">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                            <label>Account</label>
                                            <select class="form-control selectWithoutAjax" name="account_id"
                                                id="account_id">
                                                <option value="">All Accounts</option>
                                                @foreach ($accounts as $account)
                                                    <option value="{{ $account->id }}"
                                                        {{ request('account_id') == $account->id ? 'selected' : '' }}>
                                                        {{ $account->name }} ({{ $account->hierarchy_path }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-0">
                                            <label>Date:</label>
                                            <input type="text" name="daterange" class="form-control" id="daterange"
                                                value="{{ request('daterange', \Carbon\Carbon::now()->format('m/d/Y') . ' - ' . \Carbon\Carbon::now()->format('m/d/Y')) }}" />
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
                                            <th class="col-sm-4">Name</th>
                                            <th class="col-sm-4">ParentCategory</th>
                                            <th class="col-sm-2">Action</th>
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
        $(document).ready(function() {
            filterationCommon(`{{ route('get.transactions-report') }}`)
        });
    </script>
@endsection
