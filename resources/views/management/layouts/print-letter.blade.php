{{--
    Master print layout: company letterhead (header + footer on every printed page).

    Use from any module:
        @extends('management.layouts.print-letter')
        @section('title', 'Close Out Letter')
        @section('content')
            ... letter body ...
            @include('management.layouts.partials.letter-signature')
        @endsection

    Editable text (saved per record, Edit Text / Save / Reset on the print bar):
        @letterContext('type', $id) at the top of the letter, then @letterText('key') default @endLetterText
        around each text part. See App\Support\LetterText; types go in config letterhead.editable_types.

    Optional: $company (defaults to the current company), $embed (true = no print bar, e.g. inside an iframe),
    @push('letter-styles') for page-specific CSS.
    Header/footer text: config/letterhead.php
--}}
@php
    $letterhead = \App\Support\Letterhead::for($company ?? null);
    $embed = $embed ?? false;
    $editable = !$embed && \App\Support\LetterText::active();
    $savedText = $editable ? \App\Support\LetterText::record() : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Letter')</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body { background: #e9edf2; color: #000; font-family: Calibri, Carlito, "Segoe UI", Arial, sans-serif; font-size: 14px; line-height: 1.55;
            -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body.embed { background: #fff; }

        /* Print button (screen only) */
        .lh-print-bar { padding: 10px; text-align: center; background: #f8fafc; border-bottom: 1px solid #cbd5e1; margin-bottom: 18px; }
        .lh-print-btn { border: 0; background: #1d4ed8; color: #fff; padding: 8px 26px; font-weight: 700; font-size: 13px; cursor: pointer; border-radius: 4px; }
        .lh-print-bar .lh-btn { border: 1px solid #94a3b8; background: #fff; color: #1e293b; padding: 7px 16px; font-weight: 600; font-size: 13px; cursor: pointer; border-radius: 4px; margin-right: 6px; }
        .lh-print-bar .lh-btn:hover { background: #f1f5f9; }
        .lh-print-bar .lh-btn-back { float: left; }
        .lh-print-bar::after { content: ""; display: block; clear: both; }
        .lh-print-bar .lh-btn-save { background: #15803d; border-color: #15803d; color: #fff; }
        .lh-print-bar .lh-btn-save:hover { background: #166534; }
        .lh-print-bar .lh-btn-danger { color: #b91c1c; border-color: #fca5a5; }
        .lh-print-bar .lh-fmt { min-width: 34px; padding: 7px 10px; margin-right: 2px; }
        .lh-print-bar .lh-sep { display: inline-block; width: 1px; height: 24px; background: #cbd5e1; margin: 0 10px 0 4px; vertical-align: middle; }
        .lh-print-bar [hidden] { display: none !important; }
        .lh-status { display: block; font-size: 12px; color: #64748b; margin-top: 6px; }
        .lh-status.is-saved { color: #15803d; }
        .lh-status.is-error { color: #b91c1c; }

        /* Editable text blocks */
        .lh-editable { outline: none; }
        .lh-editable.lh-empty { display: none; }
        body.lh-editing .lh-editable { outline: 1px dashed #60a5fa; outline-offset: 3px; background: #f5f9ff; cursor: text; min-height: 1.5em; }
        body.lh-editing .lh-editable:focus { outline: 2px solid #2563eb; background: #fff; }
        body.lh-editing .lh-editable.lh-empty { display: block; margin-bottom: 12px; }
        body.lh-editing .lh-editable.lh-empty::before { content: attr(data-placeholder); color: #94a3b8; font-style: italic; }

        /* A4 sheet on screen */
        .lh-sheet { width: 210mm; min-height: 297mm; margin: 0 auto 24px; background: #fff; box-shadow: 0 2px 14px rgba(0, 0, 0, .18);
            display: flex; flex-direction: column; }
        body.embed .lh-sheet { box-shadow: none; margin-bottom: 0; }

        /* ---------- Header ---------- */
        .lh-header { width: 100%; background: #fff; }
        .lh-topbar { height: 3mm; background: linear-gradient(to bottom, #a3a3a3, #5f5f5f); }
        .lh-brand { padding: 6mm 22mm 0; display: inline-block; text-align: center; }
        .lh-brand img { display: block; margin: 0 auto 1mm; max-height: 20mm; max-width: 60mm; }
        .lh-brand .lh-name { font-size: 20px; font-weight: 800; text-transform: uppercase; color: #4a4a4a; letter-spacing: .5px; line-height: 1.1; font-family: Arial, sans-serif; }
        .lh-brand .lh-subname { font-size: 11px; color: #4a4a4a; font-family: Arial, sans-serif; }
        .lh-rule { margin: 3mm 12mm 0; border-top: 1px dotted #9a9a9a; }

        /* ---------- Footer ---------- */
        .lh-footer { width: 100%; background: #fff; padding-top: 3mm; }
        .lh-footer-cols { display: flex; justify-content: space-between; align-items: flex-end; gap: 6mm; padding: 0 12mm; }
        .lh-address { font-size: 9.5px; line-height: 1.38; color: #222; }
        .lh-address div { position: relative; padding-left: 11px; }
        .lh-address div::before { content: ""; position: absolute; left: 0; top: 2px; width: 7px; height: 7px; background: #4a4a4a; }
        .lh-address div:nth-child(n+5)::before { background: #7a7a7a; }
        .lh-address div:nth-child(n+7)::before { background: #a8a8a8; }
        .lh-address .lh-title { font-weight: 700; }
        .lh-cert { text-align: center; font-size: 11px; font-weight: 700; letter-spacing: .6px; color: #222; }
        .lh-cert img { max-height: 13mm; margin: 0 1.5mm 1.5mm; vertical-align: bottom; }
        .lh-bottombar { height: 6mm; margin-top: 3mm;
            background:
                repeating-linear-gradient(120deg, #fff 0 2px, transparent 2px 7px) right / 24mm 100% no-repeat,
                linear-gradient(to bottom, #8c8c8c, #2f2f2f); }

        /* ---------- Body ---------- */
        .lh-body { width: 100%; border-collapse: collapse; flex: 1; }
        .lh-body > thead > tr > td, .lh-body > tbody > tr > td, .lh-body > tfoot > tr > td { padding: 0; border: 0; }
        .lh-header-space, .lh-footer-space { display: none; }
        .lh-content { padding: 10mm 22mm 8mm; }

        /* Letter content */
        .lh-content p { margin: 0 0 12px; text-align: justify; }
        .lh-content .lh-meta { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; margin-bottom: 18px; }
        .lh-content .lh-date { white-space: nowrap; }
        .lh-content .lh-to { line-height: 1.75; }
        .lh-content .lh-subject { font-weight: 700; margin: 0 0 16px; }
        .lh-content h4 { margin: 16px 0 6px; font-size: 14px; text-transform: uppercase; text-decoration: underline; page-break-after: avoid; }
        .lh-content table { width: 100%; border-collapse: collapse; margin: 4px 0 16px; font-size: 12.5px; }
        .lh-content table thead { display: table-header-group; }
        .lh-content table tr { page-break-inside: avoid; }
        .lh-content table th, .lh-content table td { border: 1px solid #000; padding: 5px 8px; vertical-align: middle; text-align: left; }
        .lh-content table th { background: #f2f2f2; font-weight: 700; }
        .lh-content table.table-center th, .lh-content table.table-center td { text-align: center; white-space: nowrap; }
        .lh-content tr.total td { font-weight: 700; background: #fafafa; }
        .lh-content .text-right { text-align: right !important; }
        .lh-content .text-center { text-align: center !important; }
        .lh-content .nowrap { white-space: nowrap; }
        .lh-signature { margin-top: 10px; page-break-inside: avoid; }
        .lh-signature .lh-sign-space { height: 20mm; }

        /* ---------- Print: header and footer repeat on every page ---------- */
        @media print {
            body, body.embed { background: #fff; }
            .lh-print-bar { display: none; }
            .lh-editable { outline: none !important; background: none !important; }
            .lh-editable.lh-empty { display: none !important; }
            .lh-sheet { width: auto; min-height: 0; margin: 0; box-shadow: none; display: block; }
            .lh-header { position: fixed; top: 0; left: 0; right: 0; }
            .lh-footer { position: fixed; bottom: 0; left: 0; right: 0; }
            .lh-header-space { display: block; height: 46mm; }
            .lh-footer-space { display: block; height: 44mm; }
            .lh-content { padding: 4mm 22mm 0; }
        }
    </style>
    @stack('letter-styles')
</head>
<body class="{{ $embed ? 'embed' : '' }}">
    @unless ($embed)
        <div class="lh-print-bar">
            <button type="button" class="lh-btn lh-btn-back" id="lhBack" title="Close this letter and go back">&larr; Back</button>
            @if ($editable)
                <button type="button" class="lh-btn" id="lhEdit" title="Change the text of this letter">Edit Text</button>
                <span id="lhEditTools" hidden>
                    <button type="button" class="lh-btn lh-fmt" data-cmd="bold" title="Bold (Ctrl+B)"><b>B</b></button>
                    <button type="button" class="lh-btn lh-fmt" data-cmd="italic" title="Italic (Ctrl+I)"><i>I</i></button>
                    <button type="button" class="lh-btn lh-fmt" data-cmd="underline" title="Underline (Ctrl+U)"><u>U</u></button>
                    <span class="lh-sep"></span>
                    <button type="button" class="lh-btn lh-btn-save" id="lhSave">Save Text</button>
                    <button type="button" class="lh-btn" id="lhCancel">Cancel</button>
                </span>
                <button type="button" class="lh-btn lh-btn-danger" id="lhReset" title="Remove the saved text and use the default text again" @unless ($savedText) hidden @endunless>Reset to Default</button>
            @endif
            <button type="button" class="lh-print-btn" id="lhPrint">Print Letter</button>
            @if ($editable)
                <span class="lh-status {{ $savedText ? 'is-saved' : '' }}" id="lhStatus">
                    @if ($savedText)
                        Saved text in use &middot; {{ $savedText->editor?->name ? 'by ' . $savedText->editor->name . ' · ' : '' }}{{ $savedText->updated_at->format('d-M-Y h:i A') }}
                    @else
                        Default text &middot; click Edit Text to change it, then Save Text to keep it for later prints
                    @endif
                </span>
            @endif
        </div>
    @endunless

    <div class="lh-sheet">
        <header class="lh-header">
            <div class="lh-topbar"></div>
            <div class="lh-brand">
                @if ($letterhead['logo'])
                    <img src="{{ $letterhead['logo'] }}" alt="{{ $letterhead['short_name'] }}">
                @endif
                @if (!empty($letterhead['brand_title']) || !$letterhead['logo'])
                    <div class="lh-name">{{ $letterhead['brand_title'] ?? $letterhead['short_name'] }}</div>
                @endif
                @if (!empty($letterhead['brand_subtitle']))
                    <div class="lh-subname">{{ $letterhead['brand_subtitle'] }}</div>
                @endif
            </div>
            <div class="lh-rule"></div>
        </header>

        {{-- thead / tfoot spacers keep the content clear of the fixed header and footer on every printed page --}}
        <table class="lh-body">
            <thead><tr><td><div class="lh-header-space"></div></td></tr></thead>
            <tbody><tr><td><main class="lh-content">@yield('content')</main></td></tr></tbody>
            <tfoot><tr><td><div class="lh-footer-space"></div></td></tr></tfoot>
        </table>

        <footer class="lh-footer">
            <div class="lh-footer-cols">
                <div class="lh-address">
                    @if (!empty($letterhead['head_office']['lines']))
                        <div class="lh-title">{{ $letterhead['head_office']['title'] ?? '' }}</div>
                        @foreach ($letterhead['head_office']['lines'] as $line)
                            <div>{{ $line }}</div>
                        @endforeach
                    @endif
                </div>
                <div class="lh-cert">
                    @foreach ($letterhead['certification']['logos'] ?? [] as $logo)
                        <img src="{{ asset($logo) }}" alt="">
                    @endforeach
                    @if (!empty($letterhead['certification']['text']))
                        <div>{{ $letterhead['certification']['text'] }}</div>
                    @endif
                </div>
                <div class="lh-address">
                    @if (!empty($letterhead['factory']['lines']))
                        <div class="lh-title">{{ $letterhead['factory']['title'] ?? '' }}</div>
                        @foreach ($letterhead['factory']['lines'] as $line)
                            <div>{{ $line }}</div>
                        @endforeach
                    @endif
                </div>
            </div>
            <div class="lh-bottombar"></div>
        </footer>
    </div>

    @unless ($embed)
        <script>
            (function () {
                var printBtn = document.getElementById('lhPrint');

                // Letters open in a new tab: Back closes it; opened in the same tab, it goes back.
                document.getElementById('lhBack').addEventListener('click', function () {
                    if (window.opener || window.history.length <= 1) {
                        window.close();
                        setTimeout(function () { if (document.referrer) window.location.href = document.referrer; }, 300);
                    } else {
                        window.history.back();
                    }
                });
                @unless ($editable)
                    printBtn.addEventListener('click', function () { window.print(); });
                    return;
                @endunless

                var cfg = {
                    type: @json(\App\Support\LetterText::type()),
                    record_id: @json(\App\Support\LetterText::recordId()),
                    saveUrl: @json(route('letter-text.save')),
                    resetUrl: @json(route('letter-text.reset')),
                    token: document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                };
                var blocks = Array.prototype.slice.call(document.querySelectorAll('.lh-editable'));
                var original = new Map();
                var editing = false;
                var $ = function (id) { return document.getElementById(id); };
                var status = $('lhStatus');

                blocks.forEach(function (block) { original.set(block, block.innerHTML); });

                function isEmpty(block) { return block.textContent.replace(/ /g, ' ').trim() === ''; }
                function isDirty() { return blocks.some(function (b) { return b.innerHTML !== original.get(b); }); }
                function setStatus(text, cls) { status.textContent = text; status.className = 'lh-status ' + (cls || ''); }

                function setEditing(on) {
                    editing = on;
                    document.body.classList.toggle('lh-editing', on);
                    blocks.forEach(function (b) { b.contentEditable = on ? 'true' : 'false'; });
                    $('lhEdit').hidden = on;
                    $('lhEditTools').hidden = !on;
                }

                function request(method, body) {
                    return fetch(method === 'DELETE' ? cfg.resetUrl : cfg.saveUrl, {
                        method: method,
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.token, 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        body: JSON.stringify(body)
                    }).then(function (resp) {
                        return resp.json().catch(function () { return {}; }).then(function (data) {
                            if (!resp.ok) {
                                var errors = data.errors ? Object.values(data.errors).flat().join(' ') : '';
                                throw new Error(errors || data.message || 'Could not save the letter text.');
                            }
                            return data;
                        });
                    });
                }

                // Only blocks the user changed, plus blocks already saved, are stored;
                // the rest keep their default text (which follows the record).
                function save() {
                    var content = {};
                    blocks.forEach(function (b) {
                        if (b.innerHTML !== original.get(b) || b.dataset.saved === '1') {
                            content[b.dataset.key] = isEmpty(b) ? '' : b.innerHTML;
                        }
                    });
                    if (!Object.keys(content).length) { setEditing(false); return Promise.resolve(); }

                    setStatus('Saving...');
                    return request('POST', { type: cfg.type, record_id: cfg.record_id, content: content }).then(function (data) {
                        blocks.forEach(function (b) {
                            if (Object.prototype.hasOwnProperty.call(data.content || {}, b.dataset.key)) {
                                b.innerHTML = data.content[b.dataset.key];
                                b.dataset.saved = '1';
                                b.classList.toggle('lh-empty', isEmpty(b));
                            }
                            original.set(b, b.innerHTML);
                        });
                        setEditing(false);
                        $('lhReset').hidden = false;
                        setStatus('Saved text in use · ' + (data.saved_by ? 'by ' + data.saved_by + ' · ' : '') + data.saved_at, 'is-saved');
                    }).catch(function (err) {
                        setStatus(err.message, 'is-error');
                        throw err;
                    });
                }

                $('lhEdit').addEventListener('click', function () {
                    setEditing(true);
                    if (blocks[0]) blocks[0].focus();
                });

                $('lhCancel').addEventListener('click', function () {
                    if (isDirty() && !confirm('Discard the changes you made?')) return;
                    blocks.forEach(function (b) {
                        b.innerHTML = original.get(b);
                        b.classList.toggle('lh-empty', isEmpty(b));
                    });
                    setEditing(false);
                });

                $('lhSave').addEventListener('click', function () { save().catch(function () {}); });

                $('lhReset').addEventListener('click', function () {
                    if (!confirm('Remove the saved text of this letter and use the default text again?')) return;
                    setStatus('Restoring default text...');
                    request('DELETE', { type: cfg.type, record_id: cfg.record_id }).then(function () {
                        blocks = []; // nothing left to warn about on reload
                        window.location.reload();
                    }).catch(function (err) { setStatus(err.message, 'is-error'); });
                });

                document.querySelectorAll('#lhEditTools [data-cmd]').forEach(function (btn) {
                    btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
                    btn.addEventListener('click', function () { document.execCommand(btn.dataset.cmd); });
                });

                blocks.forEach(function (b) {
                    b.addEventListener('input', function () { b.classList.toggle('lh-empty', isEmpty(b)); });
                    // Paste as plain text, so formatting from other documents does not come along.
                    b.addEventListener('paste', function (e) {
                        e.preventDefault();
                        document.execCommand('insertText', false, (e.clipboardData || window.clipboardData).getData('text/plain'));
                    });
                });

                // Print what is on the page; unsaved changes are saved first.
                printBtn.addEventListener('click', function () {
                    if (editing && isDirty()) {
                        save().then(function () { window.print(); }).catch(function () {});
                        return;
                    }
                    if (editing) setEditing(false);
                    window.print();
                });

                window.addEventListener('beforeunload', function (e) {
                    if (isDirty()) { e.preventDefault(); e.returnValue = ''; }
                });

                // Opened with ?edit=1 ("Edit & Print"): start in edit mode.
                if (@json(request()->boolean('edit'))) {
                    setEditing(true);
                    if (blocks[0]) blocks[0].focus();
                }
            })();
        </script>
    @endunless
</body>
</html>
