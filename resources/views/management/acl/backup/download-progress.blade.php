@extends('management.layouts.master')
@section('title')
    Database Download
@endsection
@section('content')
    <div class="content-wrapper db-download-page">
        <section class="container-fluid py-3">
            <div class="row justify-content-center">
                <div class="col-12 col-md-9 col-lg-7 col-xl-6">
                    <div class="db-download-panel">
                        <div class="db-download-heading">
                            <span class="db-download-icon"><i class="ft-database"></i></span>
                            <div>
                                <div class="db-download-eyebrow">Database tools</div>
                                <h2 class="db-download-title">Download live database</h2>
                            </div>
                        </div>

                        <p id="downloadStatus" class="db-download-status" role="status" aria-live="polite">Preparing database archive...</p>

                        <div class="progress db-download-track" aria-label="Database download progress">
                            <div id="downloadProgressBar"
                                class="progress-bar progress-bar-striped progress-bar-animated is-indeterminate"
                                role="progressbar" aria-valuemin="0" aria-valuemax="100"
                                aria-valuetext="Preparing database archive" style="width: 35%;"></div>
                        </div>

                        <div class="db-download-meta">
                            <small id="downloadProgressDetail">Preparing...</small>
                            <strong id="downloadProgressPercent">--</strong>
                        </div>

                        <div class="db-download-actions">
                            <button id="stopDatabaseDownload" type="button" class="btn btn-outline-secondary">
                                <i class="ft-square mr-1"></i> Stop
                            </button>
                            <button id="retryDatabaseDownload" type="button" class="btn btn-primary" hidden>
                                <i class="ft-refresh-cw mr-1"></i> Download again
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
    <style>
        .db-download-page { min-height: 60vh; }
        .db-download-panel {
            padding: 28px;
            background: #fff;
            border: 1px solid #e3e7ed;
            border-top: 3px solid #3159a8;
            border-radius: 6px;
            box-shadow: 0 8px 24px rgba(28, 43, 68, .08);
        }
        .db-download-heading { display: flex; align-items: center; gap: 14px; margin-bottom: 24px; }
        .db-download-icon {
            display: grid;
            place-items: center;
            flex: 0 0 46px;
            width: 46px;
            height: 46px;
            color: #3159a8;
            background: #edf2fb;
            border-radius: 5px;
            font-size: 21px;
        }
        .db-download-eyebrow { color: #68758a; font-size: 12px; font-weight: 600; }
        .db-download-title { margin: 2px 0 0; color: #202b3c; font-size: 21px; font-weight: 600; }
        .db-download-status { min-height: 24px; margin-bottom: 12px; color: #354258; }
        .db-download-track { height: 12px; overflow: hidden; background: #e9edf3; border-radius: 2px; }
        .db-download-meta { display: flex; justify-content: space-between; gap: 12px; margin-top: 9px; color: #68758a; }
        .db-download-meta strong { color: #354258; }
        .db-download-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 24px; }
        #downloadProgressBar.is-indeterminate {
            animation: database-download-progress 1.4s ease-in-out infinite;
        }

        @keyframes database-download-progress {
            0% {
                transform: translateX(-110%);
            }

            100% {
                transform: translateX(300%);
            }
        }
        @media (max-width: 575px) {
            .db-download-panel { padding: 20px 16px; }
            .db-download-title { font-size: 18px; }
            .db-download-actions > button { flex: 1 1 100%; }
        }
    </style>
@endsection
@section('script')
    <script>
        $(document).ready(function() {
            const downloadUrl = @json($downloadUrl);
            const dashboardUrl = @json($dashboardUrl);
            const progressBar = $('#downloadProgressBar');
            let activeRequest = null;
            let retryTimer = null;
            let stopped = false;

            function setIndeterminate(message, detail) {
                progressBar.addClass('is-indeterminate').css('width', '35%')
                    .removeAttr('aria-valuenow').attr('aria-valuetext', message);
                $('#downloadStatus').text(message);
                $('#downloadProgressDetail').text(detail);
                $('#downloadProgressPercent').text('--');
            }

            function showRetry(message, detail) {
                setIndeterminate(message, detail);
                $('#stopDatabaseDownload').prop('hidden', true);
                $('#retryDatabaseDownload').prop('hidden', false);
            }

            function startDownload() {
                if (retryTimer) {
                    window.clearTimeout(retryTimer);
                    retryTimer = null;
                }
                stopped = false;
                $('#retryDatabaseDownload').prop('hidden', true);
                $('#stopDatabaseDownload').prop('hidden', false);
                setIndeterminate('Preparing database archive...', 'Waiting for the server');

                activeRequest = $.ajax({
                    url: downloadUrl,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    cache: false,
                    xhrFields: {
                        responseType: 'blob'
                    },
                    xhr: function() {
                        const request = $.ajaxSettings.xhr();
                        request.addEventListener('progress', function(event) {
                            if (!event.lengthComputable || event.total <= 0) {
                                return;
                            }

                            const percent = Math.min(100, Math.floor(event.loaded / event
                                .total * 100));
                            progressBar.removeClass('is-indeterminate').css('width', percent +
                                    '%')
                                .attr('aria-valuenow', percent).attr('aria-valuetext', percent +
                                    '% downloaded');
                            $('#downloadStatus').text('Downloading database archive...');
                            $('#downloadProgressDetail').text('Transferred ' + (event.loaded /
                                1048576).toFixed(2) + ' MB');
                            $('#downloadProgressPercent').text(percent + '%');
                        });
                        return request;
                    }
                }).done(function(blob, textStatus, response) {
                    const contentType = response.getResponseHeader('Content-Type') || '';
                    if (!(blob instanceof Blob) || blob.size === 0 || !contentType.toLowerCase().includes('application/zip')) {
                        showRetry('The server did not return a valid database ZIP.', 'Retry the download when you are ready.');
                        return;
                    }

                    activeRequest = null;
                    progressBar.removeClass('is-indeterminate').css('width', '100%').attr('aria-valuenow',
                        100);
                    $('#downloadStatus').text('Download complete. Starting file download...');
                    $('#downloadProgressPercent').text('100%');

                    const disposition = response.getResponseHeader('Content-Disposition') || '';
                    const filenameMatch = disposition.match(
                        /filename\*=UTF-8''([^;]+)|filename="?([^";]+)"?/i);
                    let filename = 'database-backup.zip';
                    if (filenameMatch) {
                        try {
                            filename = decodeURIComponent(filenameMatch[1] || filenameMatch[2]);
                        } catch (error) {
                            filename = filenameMatch[2] || filename;
                        }
                    }

                    const objectUrl = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = objectUrl;
                    link.download = filename;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    $('#downloadStatus').text('Database ZIP downloaded. Redirecting to dashboard...');
                    $('#stopDatabaseDownload').prop('hidden', true);
                    window.setTimeout(function() {
                        URL.revokeObjectURL(objectUrl);
                        window.location.replace(dashboardUrl);
                    }, 1500);
                }).fail(function(response) {
                    if (stopped || response.statusText === 'abort') {
                        return;
                    }

                    const body = response.response;
                    const parseBody = body instanceof Blob ?
                        body.text().then(function(text) {
                            try {
                                return JSON.parse(text);
                            } catch (error) {
                                return {};
                            }
                        }) :
                        Promise.resolve(response.responseJSON || {});

                    parseBody.then(function(payload) {
                        if (response.status === 429 && payload.status === 'busy') {
                            const retryAfter = parseInt(response.getResponseHeader('Retry-After'),
                                10) || 5;
                            setIndeterminate(
                                'Another backup is in progress. Retrying automatically...',
                                'Retrying in ' + retryAfter + ' seconds');
                            retryTimer = window.setTimeout(startDownload, retryAfter * 1000);
                            return;
                        }

                        showRetry(payload.message || 'The database download failed.',
                            'Retry the download when you are ready.');
                    });
                });
            }

            $('#stopDatabaseDownload').on('click', function() {
                stopped = true;
                if (retryTimer) {
                    window.clearTimeout(retryTimer);
                    retryTimer = null;
                }
                if (activeRequest) {
                    activeRequest.abort();
                    activeRequest = null;
                }
                showRetry('Download stopped.', 'You can start it again whenever you are ready.');
            });

            $('#retryDatabaseDownload').on('click', startDownload);
            startDownload();
        });
    </script>
@endsection
