{{-- One account row, then its sub accounts (hidden until the row is opened). $key is unique per row, the same account can show twice in search results. --}}
@php
    $key = ($parentKey ?? 'coa') . '-' . $account->id;
    $children = $account->children;
    $hasChildren = $children->isNotEmpty();
@endphp

<tr class="coa-row coa-level-{{ min($level, 4) }} {{ $hasChildren ? 'has-child' : '' }}"
    data-key="{{ $key }}" data-parent="{{ $parentKey ?? '' }}" @if ($level > 0) style="display:none" @endif>
    <td>
        <div class="coa-no" style="padding-left: {{ $level * 22 }}px">
            @if ($hasChildren)
                <span class="coa-caret"><i class="ft-chevron-right"></i></span>
            @else
                <span class="coa-caret coa-caret-empty"></span>
            @endif
            <span class="coa-path">#{{ $account->hierarchy_path }}</span>
        </div>
    </td>
    <td>
        <div style="padding-left: {{ $level * 22 }}px">
            <div class="coa-name">{{ $account->name }}</div>
            @if ($account->description)
                <div class="coa-muted">{{ $account->description }}</div>
            @endif
            @if ($hasChildren)
                <div class="coa-count">{{ $children->count() }} Sub Account{{ $children->count() > 1 ? 's' : '' }}</div>
            @endif
        </div>
    </td>
    <td>
        @if ($account->parent)
            <div>{{ $account->parent->name }}</div>
            <div class="coa-muted">#{{ $account->parent->hierarchy_path }}</div>
        @else
            <span class="text-muted">-</span>
        @endif
    </td>
    <td>
        <span class="coa-tag {{ $account->account_type == 'debit' ? 'debit' : 'credit' }}">{{ ucfirst($account->account_type) }}</span>
    </td>
    <td>
        <span class="coa-pill {{ $account->status == 'active' ? 'active' : 'inactive' }}">{{ ucfirst($account->status) }}</span>
    </td>
    <td>{!! dateFormatHtml($account->created_at) !!}</td>
    <td class="text-center">
        <div class="coa-act">
            @if (!empty($account->table_name))
                <a class="locked" data-toggle="tooltip" data-placement="top"
                    title="This account is linked to {{ $account->type_label ?? ucfirst($account->table_name) }} and cannot be edited.">
                    <i class="ft-lock"></i>
                </a>
            @else
                <a class="e" data-toggle="tooltip" data-placement="top" title="Edit Account"
                    onclick="openModal(this,'{{ route('account.edit', $account->id) }}','Edit Account', false)">
                    <i class="ft-edit-2"></i>
                </a>
            @endif
        </div>
    </td>
</tr>

@foreach ($children as $child)
    @include('management.master.account.partials.account_row', [
        'account' => $child,
        'level' => $level + 1,
        'parentKey' => $key,
    ])
@endforeach
