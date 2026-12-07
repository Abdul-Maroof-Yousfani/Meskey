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
                    @if (session('status'))
                        <div class="alert alert-success">{{ session('status') }}</div>
                    @endif
                    @if ($errors->has('backup_zip'))
                        <div class="alert alert-danger">{{ $errors->first('backup_zip') }}</div>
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

                    @if (app()->isLocal() && $canManage)
                        <div class="card mt-3">
                            <div class="card-header">
                                <h5 class="mb-0">Replace Local Database</h5>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-danger">
                                    This replaces the current local database schema and data. Only use a trusted ZIP backup.
                                    This action is available only in the local environment.
                                </div>
                                <div class="d-flex flex-wrap mb-3" style="gap: 8px;">
                                    <button id="updateDatabaseFromLive" type="button" class="btn btn-danger"
                                        data-url="{{ route('database.update-from-live') }}" {{ $liveUpdateConfigured ? '' : 'disabled' }}>
                                        <i class="ft-refresh-cw mr-1"></i> Update from Live Server
                                    </button>
                                    <a class="btn btn-outline-primary" href="https://meskay.inplsoftwares.online/download-database-zip" target="_blank" rel="noopener noreferrer">
                                        <i class="ft-download mr-1"></i> Download from Live Project
                                    </a>
                                    <a class="btn btn-outline-secondary" href="https://meskay.inplsoftwares.online/dashboard" target="_blank" rel="noopener noreferrer">
                                        <i class="ft-external-link mr-1"></i> Open Live Dashboard
                                    </a>
                                </div>
                                @unless ($liveUpdateConfigured)
                                    <p class="small text-warning">Set LIVE_DB_BACKUP_SECRET in local .env and DB_BACKUP_SECRET on the live server to enable automatic update.</p>
                                @endunless
                                <form id="databaseRestoreForm" action="{{ route('database.restore-zip') }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <div class="form-group">
                                        <label for="restoreBackupZip">Backup ZIP</label>
                                        <input id="restoreBackupZip" class="form-control-file" type="file" name="backup_zip" accept=".zip,application/zip" required>
                                        <small class="form-text text-muted">Choose a ZIP containing exactly one SQL dump at its root (maximum upload: 1 GB).</small>
                                    </div>
                                    <div class="form-group">
                                        <label for="restoreConfirmation">Type REPLACE DATABASE to confirm</label>
                                        <input id="restoreConfirmation" class="form-control" type="text" name="confirmation" autocomplete="off" required>
                                    </div>
                                    <button id="restoreDatabaseButton" class="btn btn-danger" type="submit">
                                        <i class="ft-upload mr-1"></i> Update Database
                                    </button>
                                </form>
                                <div id="databaseRestoreProgress" class="mt-3" role="status" aria-live="polite" hidden>
                                    <div class="d-flex justify-content-between mb-1">
                                        <span id="databaseRestoreStatus">Uploading backup...</span>
                                        <span id="databaseRestorePercent">0%</span>
                                    </div>
                                    <div class="progress" style="height: 10px; overflow: hidden;">
                                        <div id="databaseRestoreBar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" aria-valuemin="0" aria-valuemax="100" style="width: 0%;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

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

            $('#databaseRestoreForm').on('submit', function(event) {
                event.preventDefault();
                const form = this;
                const $button = $('#restoreDatabaseButton');
                const $progress = $('#databaseRestoreProgress').prop('hidden', false);
                const $bar = $('#databaseRestoreBar').css('width', '0%').removeClass('is-indeterminate');
                const $status = $('#databaseRestoreStatus');
                const $percent = $('#databaseRestorePercent');

                if ($('#restoreConfirmation').val() !== 'REPLACE DATABASE') {
                    toastr.error('Type REPLACE DATABASE exactly to continue.');
                    return;
                }

                $button.prop('disabled', true);
                $status.text('Uploading backup ZIP...');
                $percent.text('0%');

                const request = new XMLHttpRequest();
                request.open('POST', form.action);
                request.setRequestHeader('Accept', 'application/json');
                request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                request.upload.addEventListener('progress', function(progressEvent) {
                    if (!progressEvent.lengthComputable) return;
                    const percent = Math.floor(progressEvent.loaded / progressEvent.total * 100);
                    $bar.css('width', percent + '%').attr('aria-valuenow', percent);
                    $percent.text(percent + '%');
                    if (percent >= 100) {
                        $status.text('Upload complete. Replacing local database...');
                        $bar.addClass('is-indeterminate');
                        $percent.text('Importing');
                    }
                });
                request.addEventListener('load', function() {
                    let response = {};
                    try { response = JSON.parse(request.responseText); } catch (error) {}
                    if (request.status >= 200 && request.status < 300 && response.success) {
                        $bar.removeClass('is-indeterminate').css('width', '100%').attr('aria-valuenow', 100);
                        $status.text(response.message || 'Database replaced successfully.');
                        $percent.text('Complete');
                        $button.prop('disabled', true).html('<i class="ft-check mr-1"></i> Database replaced');
                        return;
                    }

                    const validationMessage = response.errors && response.errors.backup_zip
                        ? response.errors.backup_zip[0]
                        : null;
                    $status.text(response.message || validationMessage || 'Database restore failed.');
                    $percent.text('Failed');
                    $bar.removeClass('is-indeterminate').addClass('bg-danger');
                    $button.prop('disabled', false);
                });
                request.addEventListener('error', function() {
                    $status.text('Could not reach the server. Check the connection and try again.');
                    $percent.text('Failed');
                    $bar.removeClass('is-indeterminate').addClass('bg-danger');
                    $button.prop('disabled', false);
                });
                request.send(new FormData(form));
            });

            $('#updateDatabaseFromLive').on('click', function() {
                const button = this;
                const $button = $(button);
                const confirmation = $('#restoreConfirmation').val();
                if (confirmation !== 'REPLACE DATABASE') {
                    toastr.error('Type REPLACE DATABASE above to confirm the live update.');
                    $('#restoreConfirmation').trigger('focus');
                    return;
                }

                Swal.fire({
                    title: 'Update local database from live?',
                    text: 'The current local data will be replaced. A private safety copy is created first.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Update database',
                    confirmButtonColor: '#c0392b'
                }).then(function(result) {
                    if (!result.isConfirmed) return;

                    const $progress = $('#databaseRestoreProgress').prop('hidden', false);
                    const $bar = $('#databaseRestoreBar').removeClass('bg-danger').addClass('is-indeterminate').css('width', '35%');
                    const $status = $('#databaseRestoreStatus');
                    const $percent = $('#databaseRestorePercent');
                    $button.prop('disabled', true);
                    $('#restoreDatabaseButton').prop('disabled', true);
                    $status.text('Connecting to live project and downloading database...');
                    $percent.text('Working');

                    const request = new XMLHttpRequest();
                    request.open('POST', $button.data('url'));
                    request.setRequestHeader('Accept', 'application/json');
                    request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                    request.addEventListener('load', function() {
                        let response = {};
                        try { response = JSON.parse(request.responseText); } catch (error) {}
                        if (request.status >= 200 && request.status < 300 && response.success) {
                            $bar.removeClass('is-indeterminate').css('width', '100%').attr('aria-valuenow', 100);
                            $status.text(response.message || 'Local database updated from live.');
                            $percent.text('Complete');
                            $button.html('<i class="ft-check mr-1"></i> Updated from Live');
                            return;
                        }

                        $status.text(response.message || 'The live database update failed.');
                        $percent.text('Failed');
                        $bar.removeClass('is-indeterminate').addClass('bg-danger');
                        $button.prop('disabled', false);
                        $('#restoreDatabaseButton').prop('disabled', false);
                    });
                    request.addEventListener('error', function() {
                        $status.text('Could not reach the local server. Try again.');
                        $percent.text('Failed');
                        $bar.removeClass('is-indeterminate').addClass('bg-danger');
                        $button.prop('disabled', false);
                        $('#restoreDatabaseButton').prop('disabled', false);
                    });
                    request.send(new URLSearchParams({
                        _token: $('#databaseRestoreForm input[name="_token"]').val(),
                        confirmation: confirmation
                    }));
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
