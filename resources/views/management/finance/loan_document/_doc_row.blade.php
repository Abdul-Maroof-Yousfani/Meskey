{{-- One document row in the SBP Documentation panel. $doc, $closed --}}
<tr data-doc-row="{{ $doc->id }}">
    <td>
        @if ($doc->title)
            <strong class="d-block">{{ $doc->title }}</strong>
        @endif
        <a href="{{ asset($doc->file_path) }}" target="_blank" rel="noopener" data-no-loader>
            <i class="ft-file-text"></i> {{ $doc->file_name }}
        </a>
    </td>
    <td class="text-nowrap">{{ $doc->size_label }}</td>
    <td class="text-nowrap">
        {{ $doc->created_at->format('d-m-Y') }}
        <small class="d-block text-muted">{{ $doc->uploader->name ?? '-' }}</small>
    </td>
    <td class="text-right text-nowrap">
        <a href="{{ asset($doc->file_path) }}" download="{{ $doc->file_name }}" data-no-loader
            class="info p-1" title="Download"><i class="ft-download font-medium-3"></i></a>
        @unless ($closed)
            <a href="javascript:;" class="danger p-1" title="Delete"
                onclick="deleteLoanDocument(this, '{{ route('loan-document.destroy', $doc->id) }}')">
                <i class="ft-trash-2 font-medium-3"></i></a>
        @endunless
    </td>
</tr>
