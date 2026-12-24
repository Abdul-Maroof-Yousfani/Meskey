<form action="{{ route('insurance-claim.store') }}" method="POST" id="ajaxSubmit" autocomplete="off" enctype="multipart/form-data">
    @csrf
    <input type="hidden" id="listRefresh" value="{{ route('get.insurance-claim') }}" />
    @include('management.finance.insurance_claim._form')
    @include('management.finance.insurance_shared._form_buttons', ['label' => 'Save'])
</form>
