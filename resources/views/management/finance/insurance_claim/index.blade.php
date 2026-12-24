@extends('management.finance.insurance_shared._index', [
    'title' => 'Insurance Claims',
    'createRoute' => 'insurance-claim.create',
    'createLabel' => 'Log Claim',
    'listRoute' => 'get.insurance-claim',
    'width' => '70%',
    'columns' => ['S no.', 'Claim #', 'Policy #', 'Asset', 'Incident Date', 'Claimed', 'Approved', 'Settled', 'Status', 'Action'],
])

@section('filters')
    <div class="col-md-2">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
            <option value="">All</option>
            @foreach ($statuses as $val => $label)
                <option value="{{ $val }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>
@endsection
