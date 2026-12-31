{{-- Night / space colours of the lists whose rows open to show details (Export Order, Quotation, Master Bank, ...).
     Include after the list's own <style>. $p: class prefix of the list ("eo" for .eo-row, .eo-child-box ...),
     $table: prefix of the table class when it is different --}}
@php $table = $table ?? $p; @endphp
<style>
    /* Lines and text */
    html body.layout-dark .{{ $table }}-table tbody td{border-top-color:var(--dk-line,#474748)}
    body.layout-dark :is(.{{ $p }}-name,.{{ $p }}-num,.{{ $p }}-amt,.{{ $p }}-eo,.{{ $p }}-qty-top b,.{{ $p }}-empty h6){color:#f1f2f8}
    body.layout-dark :is(.{{ $p }}-muted,.{{ $p }}-date,.{{ $p }}-cur,.{{ $p }}-remarks,.{{ $p }}-ship i,.{{ $p }}-empty p){color:#aab0c4}
    body.layout-dark :is(.{{ $p }}-ref,.{{ $p }}-id,.{{ $p }}-do-count,.{{ $p }}-emp-count){color:#9db1ff}

    /* Open row and its details */
    body.layout-dark .{{ $table }}-table tbody tr.{{ $p }}-row.open,body.layout-dark .{{ $table }}-table tbody tr.{{ $p }}-row.open:hover,
    body.layout-dark .{{ $table }}-table tbody tr.{{ $p }}-child.open>td{background:rgba(255,255,255,.08)}
    body.layout-dark .{{ $p }}-row.open>td{color:#f1f2f8}
    body.layout-dark .{{ $p }}-child-box{background:var(--dk-surface,#1b1b1f);box-shadow:none}
    body.layout-dark .{{ $p }}-child-box .{{ $p }}-child-title{color:#9db1ff}
    html body.layout-dark .{{ $table }}-table .{{ $p }}-sub-table :is(thead th,tfoot td){background:var(--dk-raised,#2c2c31);border-color:var(--dk-line,#474748);color:#dfe1ec}
    html body.layout-dark .{{ $table }}-table .{{ $p }}-sub-table tbody td{border-color:var(--dk-line,#474748);color:#e4e6f0}

    /* Badges, icons and action buttons: same colours, as a tint on dark */
    body.layout-dark :is(.{{ $p }}-av,.{{ $p }}-docs,.{{ $p }}-caret,.{{ $p }}-items,.{{ $p }}-trucks,.{{ $p }}-flag.cont,.{{ $p }}-file-ic.doc,.{{ $p }}-act .v){background:rgba(74,108,247,.24);color:#b3c2ff}
    body.layout-dark :is(.{{ $p }}-tag,.{{ $p }}-truck,.{{ $p }}-sauda,.{{ $p }}-chip.eo,.{{ $p }}-pill.none,.{{ $p }}-pill.other,.{{ $p }}-file-ic.other,.{{ $p }}-act .p,.{{ $p }}-empty .ic){background:rgba(255,255,255,.12);color:#d5d8e6}
    body.layout-dark :is(.{{ $p }}-pill.approved,.{{ $p }}-pill.completed,.{{ $p }}-pill.accept,.{{ $p }}-chip.do,.{{ $p }}-file-ic.img,.{{ $p }}-file-ic.xls,.{{ $p }}-act .e){background:rgba(16,185,129,.2);color:#6ee7b7}
    body.layout-dark :is(.{{ $p }}-pill.rejected,.{{ $p }}-pill.reject,.{{ $p }}-flag:not(.cont),.{{ $p }}-trucks.zero,.{{ $p }}-file-ic.pdf,.{{ $p }}-act .d){background:rgba(239,68,68,.22);color:#fca5a5}
    body.layout-dark :is(.{{ $p }}-pill.pending,.{{ $p }}-act .m){background:rgba(245,158,11,.2);color:#fcd34d}
    body.layout-dark .{{ $p }}-pill.reverted{background:rgba(14,165,233,.2);color:#7dd3fc}
    body.layout-dark .{{ $p }}-act a:hover{filter:brightness(1.25)}

    /* Quantity bars */
    body.layout-dark .{{ $p }}-bar{background:rgba(255,255,255,.15)}
    body.layout-dark .{{ $p }}-left.rem{color:#fcd34d}
    body.layout-dark .{{ $p }}-left.done{color:#6ee7b7}
    body.layout-dark .{{ $p }}-left.over{color:#fca5a5}

    body.layout-dark #filteredData{scrollbar-color:#6b6e8f transparent}
</style>
