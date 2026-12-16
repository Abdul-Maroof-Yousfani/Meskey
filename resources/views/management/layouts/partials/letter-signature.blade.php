{{--
    Closing of a letter on the print-letter layout.
    Optional: $closing (default "Thanks & Regards,"), $company.
--}}
@php
    $signLetterhead = \App\Support\Letterhead::for($company ?? null);
@endphp
<div class="lh-signature">
    <p>{{ $closing ?? 'Thanks & Regards,' }}</p>
    <div class="lh-sign-space"></div>
    For &amp; on Behalf of,<br>
    {{ $signLetterhead['legal_name'] }}
</div>
