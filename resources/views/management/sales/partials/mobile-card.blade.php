{{--
    Sales lists - shared MOBILE card (< 768px only; desktop keeps the table).
    Every sales module has its own partials/mobile-card.blade.php that builds $card and includes this file.
    Styling: mobile-ui.css section 6 (tkc-*) + section 23.

    $card = [
        'no', 'status' => [label, css class], 'date', 'heading', 'tags' => [[label, css class]],
        'grid' => [label => value], 'items' => [['name', 'desc', 'grid' => [label => value], 'class' (optional)]], 'chips' => [[icon, text]],
        'actions' => [[
            'icon', 'label', 'class',
            'url', 'title', 'readonly', 'width'   -> openModal
            'delete', 'list'                      -> deletemodal
            'href'                                -> new tab
        ]],
    ]
    The first action is also the tap on the card, the others go to the 3-dots sheet.
--}}
@php
    $actions = array_values(array_filter($card['actions'] ?? []));
    $click = function ($a) {
        if (isset($a['delete'])) {
            return 'deletemodal(' . Js::from($a['delete']) . ', ' . Js::from($a['list']) . ')';
        }
        return isset($a['url'])
            ? 'openModal(this, ' . Js::from($a['url']) . ', ' . Js::from(e($a['title'])) . ', ' . (($a['readonly'] ?? false) ? 'true' : 'false') . ', ' . Js::from($a['width'] ?? null) . ')'
            : '';
    };
    // View opens on tap; a delete never does
    $first = isset($actions[0]['url']) ? $actions[0] : null;
    $more = $first ? array_slice($actions, 1) : $actions;
    $tags = array_filter($card['tags'] ?? []);
    $chips = array_filter($card['chips'] ?? [], fn ($c) => filled($c[1]));
    $show = fn ($value) => filled($value) ? $value : 'N/A';
@endphp

<div class="tkc">
    <div class="tkc-main" @if ($first) role="button" tabindex="0" onclick="{{ $click($first) }}" @endif>
        <div class="tkc-top">
            <div class="tkc-no">{{ $show($card['no']) }}</div>
            @isset($card['status'])
                <span class="tkc-qc {{ $card['status'][1] }}">{{ $card['status'][0] }}</span>
            @endisset
        </div>

        @isset($card['date'])
            <div class="tkc-date"><i class="ft-clock"></i> {{ $card['date'] }}</div>
        @endisset

        @isset($card['heading'])
            <div class="tkc-commodity">{{ $show($card['heading']) }}</div>
        @endisset

        @if ($tags)
            <div class="tkc-tags">
                @foreach ($tags as $tag)
                    <span class="tkc-tag {{ $tag[1] ?? '' }}">{{ $tag[0] }}</span>
                @endforeach
            </div>
        @endif

        @if (!empty($card['grid']))
            <div class="tkc-grid">
                @foreach ($card['grid'] as $label => $value)
                    <div>
                        <span class="tkc-label">{{ $label }}</span>
                        <span class="tkc-val">{{ $show($value) }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        @foreach ($card['items'] ?? [] as $item)
            <div class="tkc-item {{ $item['class'] ?? '' }}">
                <div class="tkc-item-name">{{ $show($item['name']) }}</div>
                @if (filled($item['desc'] ?? null))
                    <div class="tkc-item-desc">{{ Str::limit($item['desc'], 60) }}</div>
                @endif
                <div class="tkc-grid">
                    @foreach ($item['grid'] as $label => $value)
                        <div>
                            <span class="tkc-label">{{ $label }}</span>
                            <span class="tkc-val">{{ $show($value) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        @if ($chips)
            <div class="tkc-chips">
                @foreach ($chips as $chip)
                    <span class="tkc-chip"><i class="{{ $chip[0] }}"></i>{{ $chip[1] }}</span>
                @endforeach
            </div>
        @endif
    </div>

    @if ($actions)
        <div class="tkc-actions">
            @if ($first)
                <button type="button" class="tkc-btn" onclick="{{ $click($first) }}" title="{{ $first['label'] }}">
                    <i class="{{ $first['icon'] }}"></i><span>{{ $first['label'] }}</span>
                </button>
            @endif
            @if ($more)
                <button type="button" class="tkc-more" aria-label="More actions" title="More actions" data-title="{{ $card['no'] }}">
                    <i class="ft-more-horizontal"></i>
                </button>
            @endif
        </div>
        @if ($more)
            <template class="tkc-extra">
                @foreach ($more as $a)
                    @if (isset($a['href']))
                        <a class="tkc-sheet-item" href="{{ $a['href'] }}" target="_blank">
                            <i class="{{ $a['icon'] }}"></i><span>{{ $a['label'] }}</span>
                        </a>
                    @else
                        <a class="tkc-sheet-item {{ $a['class'] ?? '' }}" href="javascript:;" onclick="{{ $click($a) }}">
                            <i class="{{ $a['icon'] }}"></i><span>{{ $a['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </template>
        @endif
    @endif
</div>
