@extends('management.finance.insurance_shared._index', [
    'title' => 'Insurance Requests',
    'createRoute' => 'insurance-request.create',
    'createLabel' => 'Create Request',
    'listRoute' => 'get.insurance-request',
    'width' => '70%',
    'columns' => ['S no.', 'Request #', 'Date', 'Type', 'Insurer', 'Assets', 'Sum Insured', 'Status', 'Action'],
])

@section('filters')
    <div class="col-md-2">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
            <option value="">All</option>
            <option value="pending">Pending</option>
            <option value="done">Policy Created</option>
        </select>
    </div>
@endsection
