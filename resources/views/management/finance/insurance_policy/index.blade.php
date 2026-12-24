@extends('management.finance.insurance_shared._index', [
    'title' => 'Insurance Policies',
    'createRoute' => 'insurance-policy.create',
    'createLabel' => 'Create Policy',
    'listRoute' => 'get.insurance-policy',
    'width' => '80%',
    'columns' => ['S no.', 'Policy #', 'Type', 'Insurer', 'Period', 'Assets', 'Sum Insured', 'Net Premium', 'Status', 'Action'],
])

@section('filters')
    <div class="col-md-2">
        <label class="form-label">Type</label>
        <select name="insurance_type_id" class="form-control">
            <option value="">All Types</option>
            @foreach ($types as $type)
                <option value="{{ $type->id }}">{{ $type->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label">Status</label>
        <select name="cover" class="form-control">
            <option value="">All</option>
            <option value="active">Active</option>
            <option value="expiring">Expiring (30 days)</option>
            <option value="expired">Expired</option>
            <option value="cancelled">Cancelled</option>
        </select>
    </div>
@endsection
