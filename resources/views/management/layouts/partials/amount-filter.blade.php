{{--
    Number filter with a condition (=, <, <=, >, >=, between) for a list filter form.
    @include('management.layouts.partials.amount-filter', ['name' => 'amount', 'label' => 'Amount', 'id' => 'fb-amount'])
    Sends name, name_op and name_to (between only). Server side: App\Support\AmountFilter::matches($request, 'amount', $value).
--}}
@php
    $id = $id ?? 'amount-filter-' . $name;
    $placeholder = $placeholder ?? 'e.g. 100000';
@endphp
<label for="{{ $id }}" class="form-label">{{ $label }}</label>
<div class="input-group amount-filter flex-nowrap">
    <div class="input-group-prepend">
        <select class="form-control amount-filter-op" name="{{ $name }}_op" title="Condition" aria-label="{{ $label }} condition">
            @foreach (\App\Support\AmountFilter::OPERATORS as $op => [$symbol, $title])
                <option value="{{ $op }}" title="{{ $title }}">{{ $symbol }}</option>
            @endforeach
        </select>
    </div>
    <input type="text" inputmode="decimal" class="form-control amount-filter-from" id="{{ $id }}" name="{{ $name }}" placeholder="{{ $placeholder }}" autocomplete="off">
    <input type="text" inputmode="decimal" class="form-control amount-filter-to d-none" name="{{ $name }}_to" placeholder="to" autocomplete="off" disabled aria-label="{{ $label }} to">
</div>

@once
    <style>
        /* The theme gives .input-group a 1rem bottom margin; filters line up with the plain inputs next to them */
        .amount-filter { align-items: stretch; margin-bottom: 0 !important; width: 100% !important; }
        .amount-filter .input-group-prepend { display: flex; }
        /* Same height and border as the number box next to it */
        /* Own small arrow: the browser arrow plus the theme padding left no room for the symbol */
        .amount-filter .amount-filter-op { flex: 0 0 56px; width: 56px; height: auto; min-height: 100%;
            padding: 0 20px 0 12px !important; font-size: 15px; font-weight: 700; color: #2b3445; text-overflow: clip;
            -webkit-appearance: none; -moz-appearance: none; appearance: none;
            background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' fill='none' stroke='%236b7785' stroke-width='1.6' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") no-repeat right 8px center;
            border-top-right-radius: 0; border-bottom-right-radius: 0; cursor: pointer; }
        .amount-filter .amount-filter-op::-ms-expand { display: none; }
        .amount-filter .amount-filter-op option { font-weight: 400; }
        .amount-filter .form-control { min-width: 0; }
        .amount-filter.is-between .amount-filter-from { border-right-style: dashed; }
    </style>
    <script>
        // Between shows the "to" box; other conditions hide it (disabled boxes are not sent with the form).
        (function () {
            function sync(select) {
                var group = select.closest('.amount-filter');
                var to = group.querySelector('.amount-filter-to');
                var between = select.value === 'between';
                group.classList.toggle('is-between', between);
                to.classList.toggle('d-none', !between);
                to.disabled = !between;
                group.querySelector('.amount-filter-from').placeholder = between ? 'from' : @json($placeholder);
                select.title = select.options[select.selectedIndex].title;
            }
            document.addEventListener('change', function (e) {
                if (e.target.classList && e.target.classList.contains('amount-filter-op')) sync(e.target);
            });
            // After the rest of the form is on the page (also when the page is loaded by AJAX)
            setTimeout(function () { document.querySelectorAll('.amount-filter-op').forEach(sync); }, 0);
        })();
    </script>
@endonce
