<form action="{{ route('insurance-request.update', $insRequest->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.insurance-request') }}" />
    @include('management.finance.insurance_request._form')
    @include('management.finance.insurance_shared._form_buttons', ['label' => 'Update'])
</form>
