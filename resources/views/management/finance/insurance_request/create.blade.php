<form action="{{ route('insurance-request.store') }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    <input type="hidden" id="listRefresh" value="{{ route('get.insurance-request') }}" />
    @include('management.finance.insurance_request._form')
    @include('management.finance.insurance_shared._form_buttons', ['label' => 'Save'])
</form>
