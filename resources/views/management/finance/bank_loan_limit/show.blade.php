<div class="row form-mar">
    <div class="col-md-12">
        <div class="form-group">
            <label>Bank:</label>
            <input type="text" class="form-control" disabled
                value="{{ $limit->bank->name ?? '-' }}{{ optional($limit->bank)->short_name ? ' (' . $limit->bank->short_name . ')' : '' }}">
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Limit:</label>
            <input type="text" class="form-control" value="{{ number_format($limit->limit_amount, 2) }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <h6 class="mb-1">Securities</h6>
        <table class="table table-sm table-bordered mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Insured Asset</th>
                    <th>Security</th>
                    <th class="text-right">Value</th>
                    <th>Attachment</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($limit->securities as $i => $sec)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            @if ($sec->asset)
                                {{ $sec->asset->asset_code }} - {{ $sec->asset->name }}
                                @if ($sec->asset->activeCover->isEmpty())
                                    <span class="badge badge-danger">Not insured</span>
                                @else
                                    <br><small class="text-muted">Policy # {{ $sec->asset->activeCover->pluck('policy.policy_no')->implode(', ') }}</small>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $sec->description }}</td>
                        <td class="text-right">{{ number_format($sec->value, 2) }}</td>
                        <td>
                            @if ($sec->attachment)
                                <a href="{{ $sec->attachment_url }}" target="_blank">{{ $sec->attachment_name ?: 'View' }}</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">No securities</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3">Total</th>
                    <th class="text-right">{{ number_format($limit->securities->sum('value'), 2) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<div class="row bottom-button-bar">
    <div class="col-12">
        <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
    </div>
</div>
