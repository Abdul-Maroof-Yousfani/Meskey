<form action="{{ route('insurance-claim.update', $claim->id) }}" method="POST" id="ajaxSubmit" autocomplete="off" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.insurance-claim') }}" />
    @include('management.finance.insurance_claim._form')
    @include('management.finance.insurance_shared._form_buttons', ['label' => 'Update'])
</form>
