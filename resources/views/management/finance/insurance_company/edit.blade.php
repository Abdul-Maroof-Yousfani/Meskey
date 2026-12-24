<form action="{{ route('insurance-company.update', $insurer->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.insurance-company') }}" />
    @include('management.finance.insurance_company._form')
    @include('management.finance.insurance_shared._form_buttons', ['label' => 'Update'])
</form>
