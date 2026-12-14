{{-- Company header. $logoText (optional): small text under the logo --}}
<div class="header">
    <div class="logo-container">
        <img src="{{ asset('management/app-assets/img/meskay-logo.png') }}" alt="Logo">
        @isset($logoText)
            <div class="logo-text">{{ $logoText }}</div>
        @endisset
    </div>
    <div class="company-info">
        <div><strong>Head office:</strong> Saima Trade Tower, Tower B, Room # 1511-13, I. I. Chundrigar Road,
            Karachi.</div>
        <div><strong>Factory:</strong> Plot No A-43, A-45 & A-46, Eastern, Industrial Zone, Port Qasim, Karachi,
            Pakistan.</div>
        <div><strong>Retail Outlet:</strong> Shop No. 4, K.A.I Center, Opp City Court, Dandia Bazar, Karachi Ph:
            +92 23 32713369, 3378</div>
        <div><strong>Tel:</strong> +92 21 32214981 - 82, 32275349-51 <strong>Fax:</strong> +92 21 23375352</div>
        <div><strong>Email:</strong> info@mft.com.pk <strong>Web:</strong> www.mft.com.pk</div>
    </div>
</div>
