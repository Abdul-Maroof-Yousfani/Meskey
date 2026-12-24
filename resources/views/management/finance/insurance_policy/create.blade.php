<form action="{{ route('insurance-policy.store') }}" method="POST" id="ajaxSubmit" autocomplete="off" enctype="multipart/form-data">
    @csrf
    <input type="hidden" id="listRefresh" value="{{ route('get.insurance-policy') }}" />
    @include('management.finance.insurance_policy._form')
    @include('management.finance.insurance_shared._form_buttons', ['label' => 'Save'])
</form>
