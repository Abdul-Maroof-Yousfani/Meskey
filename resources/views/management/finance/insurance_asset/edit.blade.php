<form action="{{ route('insurance-asset.update', $asset->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
    @csrf
    @method('PUT')
    <input type="hidden" id="listRefresh" value="{{ route('get.insurance-asset') }}" />
    @include('management.finance.insurance_asset._form')
    @include('management.finance.insurance_shared._form_buttons', ['label' => 'Update'])
</form>
