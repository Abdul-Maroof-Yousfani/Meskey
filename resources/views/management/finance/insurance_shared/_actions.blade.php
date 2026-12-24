{{-- Show / edit / delete icons; $route = resource name, $title = record label, $width = drawer width, $editable = false hides edit --}}
<a onclick="openModal(this,'{{ route($route . '.show', $id) }}','Show {{ $title }}',false,'{{ $width ?? '' }}' || null)"
    class="info p-1 text-center position-relative" style="cursor: pointer;" title="View">
    <i class="ft-eye font-medium-3"></i>
</a>
@if ($editable ?? true)
    <a onclick="openModal(this,'{{ route($route . '.edit', $id) }}','Edit {{ $title }}',false,'{{ $width ?? '' }}' || null)"
        class="info p-1 text-center position-relative" style="cursor: pointer;" title="Edit">
        <i class="ft-edit font-medium-3"></i>
    </a>
@else
    <span class="text-muted p-1 text-center position-relative" title="{{ $lockedTitle ?? 'Cannot be edited' }}">
        <i class="ft-lock font-medium-3"></i>
    </span>
@endif
<a onclick="deletemodal('{{ route($route . '.destroy', $id) }}','{{ route('get.' . $route) }}')"
    class="danger p-1 text-center position-relative" style="cursor: pointer;" title="Delete">
    <i class="ft-x font-medium-3"></i>
</a>
