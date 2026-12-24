<form action="{{ route('insurance-type.update', $type->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.insurance-type') }}" />
    @include('management.finance.insurance_type._form')
    @include('management.finance.insurance_shared._form_buttons', ['label' => 'Update'])
</form>
