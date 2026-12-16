{{--
    Closing of a letter on the print-letter layout.
    Optional: $closing (default "Thanks & Regards,"), $company.
    With @letterContext the closing line and the signatory lines can be edited (keys: closing, signatory),
    and an empty "note" block before them takes extra text.
--}}
@php
    $signLetterhead = \App\Support\Letterhead::for($company ?? null);
@endphp
@letterText('closing_note', 'div', '', 'Extra text before the closing')@endLetterText
<div class="lh-signature">
    @letterText('closing', 'p')
        {{ $closing ?? 'Thanks & Regards,' }}
    @endLetterText
    <div class="lh-sign-space"></div>
    @letterText('signatory')
        For &amp; on Behalf of,<br>
        {{ $signLetterhead['legal_name'] }}
    @endLetterText
</div>
