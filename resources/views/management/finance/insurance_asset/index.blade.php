@extends('management.finance.insurance_shared._index', [
    'title' => 'Asset Setup',
    'createRoute' => 'insurance-asset.create',
    'createLabel' => 'Add Asset',
    'listRoute' => 'get.insurance-asset',
    'columns' => ['S no.', 'Code', 'Asset', 'Category', 'Location', 'Market Value', 'Insurance Cover', 'Status', 'Action'],
])

@section('filters')
    <div class="col-md-2">
        <label class="form-label">Category</label>
        <select name="category" class="form-control">
            <option value="">All Categories</option>
            @foreach ($categories as $val => $label)
                <option value="{{ $val }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label">Insurance Cover</label>
        <select name="cover" class="form-control">
            <option value="">All</option>
            <option value="insured">Insured</option>
            <option value="uninsured">Not Insured</option>
        </select>
    </div>
@endsection
