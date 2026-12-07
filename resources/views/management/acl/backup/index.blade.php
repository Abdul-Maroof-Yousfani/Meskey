@extends('management.layouts.master')
@section('title')
    Database Backup
@endsection
@section('content')
    {{-- mobile styling: mobile-ui.css, Database Backup section (bk-*) --}}
    <div class="content-wrapper bk-page">
        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-md-5">
                    <div class="mph-sub">Access Control</div>
                    <h2 class="page-title"> Database Backup</h2>
                </div>
                @if ($canManage)
                    <div class="col-md-7 text-right hide-mobile">
                        <button type="button" class="btn btn-outline-primary backup-action"
                            data-url="{{ route('database-backup.test') }}">Test Connection</button>
                        <button type="button" class="btn btn-primary backup-action"
                            data-url="{{ route('database-backup.run') }}">Backup Now</button>
                        <button type="button" class="btn btn-outline-secondary live-db-download"
                            data-url="{{ route('database.download-zip') }}"><i class="ft-download"></i> Download Live
                            Database</button>
                    </div>
                @endif
            </div>

            <div class="row">
                <div class="col-12">
                    @if ($canManage)
                        {{-- mobile: header ke bajaye yahan, poori width --}}
                        <div class="show-mobile bk-actions">
                            <button type="button" class="btn btn-outline-primary backup-action"
                                data-url="{{ route('database-backup.test') }}">Test Connection</button>
                            <button type="button" class="btn btn-primary backup-action"
                                data-url="{{ route('database-backup.run') }}">Backup Now</button>
                            <button type="button" class="btn btn-outline-secondary live-db-download"
                                data-url="{{ route('database.download-zip') }}"><i class="ft-download"></i> Download Live
                                Database</button>
                        </div>
                    @endif
                    @if ($missing && $canManage)
                        <div class="alert alert-warning">
                            Missing settings: <strong>{{ strtoupper(implode(', ', $missing)) }}</strong>.
                            Add them in Manage Company &gt; Edit &gt; Company Settings, in the group "backup".
                        </div>
                    @endif
                    <div class="card bk-info-card">
                        <div class="card-body">
                            <div class="show-mobile tkc-grid bk-info">
                                <div>
                                    <span class="tkc-label">Automatic Backup</span>
                                    <span class="tkc-val"><span
                                            class="badge badge-{{ $settings->enabled() ? 'success' : 'secondary' }}">{{ $settings->enabled() ? 'On' : 'Off' }}</span></span>
                                </div>
                                <div>
                                    <span class="tkc-label">Time</span>
                                    <span class="tkc-val">{{ $settings->get('backup_time') }}
                                        <small>({{ config('app.timezone') }})</small></span>
                                </div>
                                @foreach (array_keys(\App\Services\Backup\BackupSettings::TYPES) as $type)
                                    <div>
                                        <span class="tkc-label">Keep {{ ucfirst($type) }}</span>
                                        <span class="tkc-val">{{ $settings->keep($type) ?? 'All (never deleted)' }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="hide-mobile">
                                Automatic backup:
                                <span
                                    class="badge badge-{{ $settings->enabled() ? 'success' : 'secondary' }}">{{ $settings->enabled() ? 'On' : 'Off' }}</span>
                                &nbsp; Time: <strong>{{ $settings->get('backup_time') }}</strong>
                                ({{ config('app.timezone') }})
                                &nbsp; Keep:
                                @foreach (array_keys(\App\Services\Backup\BackupSettings::TYPES) as $type)
                                    {{ ucfirst($type) }}
                                    <strong>{{ $settings->keep($type) ?? 'all (never deleted)' }}</strong>{{ $loop->last ? '' : ',' }}
                                @endforeach
                            </div>

                            @if ($settings->has('dropbox_refresh_token'))
                                <hr>
                                Dropbox: <span class="badge badge-success">Connected</span>
                                @if ($canManage)
                                    <button type="button" id="dropboxDisconnect"
                                        class="bk-disconnect btn btn-sm btn-outline-danger mb-0 ml-2"
                                        data-url="{{ route('database-backup.disconnect') }}">Disconnect</button>
                                @endif
                            @elseif (!$canManage)
                                <hr>
                                Dropbox: <span class="badge badge-secondary">Not connected</span>
                            @elseif ($authorizeUrl)
                                <hr>
                                <form id="dropboxConnectForm" autocomplete="off">
                                    <label>
                                        Dropbox: <strong>Not connected</strong>. To connect,
                                        <a href="{{ $authorizeUrl }}" target="_blank" rel="noopener noreferrer">open
                                            Dropbox</a>,
                                        press Allow and paste the code here:
                                    </label>
                                    <div class="d-flex bk-connect" style="max-width: 600px; gap: 8px;">
                                        <input type="text" name="code" class="form-control" placeholder="Dropbox code"
                                            required>
                                        <button type="submit" class="btn btn-primary mb-0">Connect</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <form id="filterForm" class="form">
                                <div class="row justify-content-end text-right">
                                    <div class="col-md-2 my-1">
                                        <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                        <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                        <label for="search" class="form-label">Search</label>
                                        <input type="text" class="form-control" id="search" placeholder="Search here"
                                            name="search" value="">
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="table m-0 hide-mobile">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                            <th>File</th>
                                            <th>Size</th>
                                            <th>Time Taken</th>
                                            <th>Details</th>
                                            @if ($canManage)
                                                <th>Action</th>
                                            @endif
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
            const listUrl = "{{ route('get.database-backup') }}";
            filterationCommon(listUrl);

            function post(url, data, $btn, done) {
                const label = $btn.html();
                // icon-only buttons show just the spinner
                const text = $btn.text().trim() ? ' Please wait...' : '';
                let keepLoading = false;
                $btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm" role="status"></span>' + text);
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: Object.assign({
                        _token: '{{ csrf_token() }}'
                    }, data),
                    success: function(res) {
                        toastr.success(res.success);
                        keepLoading = done(res) === true;
                    },
                    error: function(xhr) {
                        toastr.error((xhr.responseJSON && xhr.responseJSON.message) ||
                            'Something went wrong. Please try again.');
                    },
                    complete: function() {
                        if (!keepLoading) $btn.prop('disabled', false).html(label);
                    }
                });
            }

            $('.backup-action').on('click', function() {
                post($(this).data('url'), {}, $(this), function() {
                    filterationCommon(listUrl);
                });
            });

            $(document).on('click', '.live-db-download', function() {
                window.location.href = $(this).data('url');
            });

            $('#filteredData').on('click', '.backup-download', function() {
                post($(this).data('url'), {}, $(this), function(res) {
                    window.location.href = res.url;
                });
            });

            $('#dropboxConnectForm').on('submit', function(e) {
                e.preventDefault();
                post("{{ route('database-backup.connect') }}", {
                    code: this.code.value
                }, $(this).find('button'), function() {
                    setTimeout(function() {
                        window.location.reload();
                    }, 800);
                    return true; // loading stays until the page reloads
                });
            });

            $('#dropboxDisconnect').on('click', function() {
                const $btn = $(this);
                Swal.fire({
                    title: 'Disconnect Dropbox?',
                    text: 'The automatic backup will be turned off. Old backups stay in Dropbox but cannot be downloaded from here until you connect again.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Disconnect',
                    confirmButtonColor: '#d33'
                }).then(function(result) {
                    if (!result.isConfirmed) return;
                    post($btn.data('url'), {}, $btn, function() {
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                        return true;
                    });
                });
            });
        });
    </script>
@endsection
