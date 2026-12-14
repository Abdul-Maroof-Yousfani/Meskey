@include('management.export.modeofterm.partials.styles')

{{-- ===== MOBILE: cards (mobile-ui.css section 6) ===== --}}
<div class="tkc-list">
    @forelse ($modes as $key => $mode)
        <div class="tkc">
            <div class="tkc-main">
                <div class="tkc-top">
                    <div class="tkc-no">{{ $mode->name }}</div>
                    <span class="tkc-qc {{ $mode->status === 'active' ? 'is-approved' : 'is-pending' }}">{{ ucfirst($mode->status) }}</span>
                </div>
                <div class="tkc-date">
                    <i class="ft-hash"></i> {{ $modes->firstItem() + $key }}
                </div>
                @if (filled($mode->description))
                    <div class="tkc-remark">{{ \Illuminate\Support\Str::limit($mode->description, 120) }}</div>
                @endif
            </div>
            <div class="tkc-actions">
                <button type="button" class="tkc-more" aria-label="Actions" title="Actions" data-title="{{ $mode->name }}">
                    <i class="ft-more-horizontal"></i>
                </button>
            </div>
            <template class="tkc-extra">
                @canAccess('modeofterms-show')
                <a href="javascript:;" class="tkc-sheet-item"
                    onclick="openModal(this,'{{ route('modeofterms.show', $mode->id) }}','Show Mode')">
                    <i class="ft-eye"></i><span>View</span>
                </a>
                @endcanAccess
                @canAccess('modeofterms-edit')
                <a href="javascript:;" class="tkc-sheet-item"
                    onclick="openModal(this,'{{ route('modeofterms.edit', $mode->id) }}','Edit Mode')">
                    <i class="ft-edit"></i><span>Edit</span>
                </a>
                @endcanAccess
                @canAccess('modeofterms-delete')
                <a href="javascript:;" class="tkc-sheet-item is-danger"
                    onclick="deletemodal('{{ route('modeofterms.destroy', $mode->id) }}','{{ route('get.modes') }}')">
                    <i class="ft-trash-2"></i><span>Delete</span>
                </a>
                @endcanAccess
            </template>
        </div>
    @empty
        <div class="tkc-empty">
            <i class="ft-inbox"></i>
            No mode of terms found
        </div>
    @endforelse
</div>

{{-- ===== DESKTOP: table ===== --}}
<div class="tk-table-wrap">
<table class="table m-0 mot-table">
    <thead>
        <tr>
            <th style="width:70px">#</th>
            <th>Name</th>
            <th>Description</th>
            <th style="width:120px">Status</th>
            <th class="text-center" style="width:150px">Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($modes) != 0)
            @foreach ($modes as $key => $mode)
                <tr>
                    <td class="mot-no">{{ $modes->firstItem() + $key }}</td>
                    <td>
                        <div class="mot-name">
                            <span class="mot-name-ic"><i class="ft-file-text"></i></span>
                            <span>{{ $mode->name }}</span>
                        </div>
                    </td>
                    <td class="mot-desc">
                        @if (filled($mode->description))
                            <span title="{{ $mode->description }}">{{ \Illuminate\Support\Str::limit($mode->description, 80) }}</span>
                        @else
                            <span class="text-muted">--</span>
                        @endif
                    </td>
                    <td>
                        <span class="mot-pill {{ $mode->status === 'active' ? 'mot-pill-on' : 'mot-pill-off' }}">
                            <span class="mot-dot"></span>{{ ucfirst($mode->status) }}
                        </span>
                    </td>
                    <td class="text-center">
                        <div class="mot-actions">
                            @canAccess('modeofterms-show')
                            <a class="mot-act mot-act-info" title="View"
                                onclick="openModal(this,'{{ route('modeofterms.show', $mode->id) }}','Show Mode')">
                                <i class="ft-eye"></i></a>
                            @endcanAccess
                            @canAccess('modeofterms-edit')
                            <a class="mot-act mot-act-primary" title="Edit"
                                onclick="openModal(this,'{{ route('modeofterms.edit', $mode->id) }}','Edit Mode')">
                                <i class="ft-edit-2"></i></a>
                            @endcanAccess
                            @canAccess('modeofterms-delete')
                            <a class="mot-act mot-act-danger" title="Delete"
                                onclick="deletemodal('{{ route('modeofterms.destroy', $mode->id) }}','{{ route('get.modes') }}')">
                                <i class="ft-trash-2"></i></a>
                            @endcanAccess
                        </div>
                    </td>
                </tr>
            @endforeach
        @else
            <tr>
                <td colspan="5" class="text-center py-5">
                    <div class="my-5">
                        <svg width="64" height="41" viewBox="0 0 64 41" xmlns="http://www.w3.org/2000/svg">
                            <g transform="translate(0 1)" fill="none" fill-rule="evenodd">
                                <ellipse fill="#f5f5f5" cx="32" cy="33" rx="32" ry="7"></ellipse>
                                <g fill-rule="nonzero" stroke="#d9d9d9">
                                    <path d="M55 12.76L44.854 1.258C44.367.474 43.656 0 42.907 0H21.093c-.749 0-1.46.474-1.947 1.257L9 12.761V22h46v-9.24z"></path>
                                    <path d="M41.613 15.931c0-1.605.994-2.93 2.227-2.931H55v18.137C55 33.26 53.68 35 52.05 35h-40.1C10.32 35 9 33.259 9 31.137V13h11.16c1.233 0 2.227 1.323 2.227 2.928v.022c0 1.605 1.005 2.901 2.237 2.901h14.752c1.232 0 2.237-1.308 2.237-2.913v-.007z" fill="#fafafa"></path>
                                </g>
                            </g>
                        </svg>
                        <p class="text-muted mt-3">No mode of terms found</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>
</div>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $modes->links() }}
    </div>
</div>
