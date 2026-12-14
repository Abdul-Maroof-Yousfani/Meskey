@include('management.export.modeofterm.partials.styles')

<div class="mot-form">
    <div class="mot-form-title"><i class="ft-file-text"></i> Mode Of Term</div>

    <div class="mot-view">
        <div class="mot-view-row">
            <div class="mot-view-label">Name</div>
            <div class="mot-view-val"><strong>{{ $mode->name }}</strong></div>
        </div>
        <div class="mot-view-row">
            <div class="mot-view-label">Company</div>
            <div class="mot-view-val">{{ $companies->firstWhere('id', $mode->company_id)?->name ?? '--' }}</div>
        </div>
        <div class="mot-view-row">
            <div class="mot-view-label">Status</div>
            <div class="mot-view-val">
                <span class="mot-pill {{ $mode->status === 'active' ? 'mot-pill-on' : 'mot-pill-off' }}">
                    <span class="mot-dot"></span>{{ ucfirst($mode->status) }}
                </span>
            </div>
        </div>
        <div class="mot-view-row">
            <div class="mot-view-label">Description</div>
            <div class="mot-view-val">{{ filled($mode->description) ? $mode->description : '--' }}</div>
        </div>
        <div class="mot-view-row">
            <div class="mot-view-label">Created</div>
            <div class="mot-view-val">{{ optional($mode->created_at)->format('d M Y, h:i A') ?? '--' }}</div>
        </div>
    </div>

    <div class="row bottom-button-bar mt-3">
        <div class="col-12">
            <button type="button" class="btn btn-danger modal-sidebar-close">Close</button>
        </div>
    </div>
</div>
