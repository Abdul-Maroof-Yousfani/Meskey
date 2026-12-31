{{-- Space mode sky, visible only with body.layout-space. Needs $themeMode; used by the app header and the login page --}}
<div id="spaceSky" class="space-sky" aria-hidden="true">
    {{-- NASA photos: Milky Way over Earth iss073e0982696, Andromeda PIA15416, Jupiter PIA22946,
         Mars PIA00407, Saturn PIA06193. Other modes load them only when needed. --}}
    @foreach (['photo' => 'milky-way', 'galaxy' => 'galaxy', 'jupiter' => 'jupiter', 'mars' => 'mars', 'saturn' => 'saturn'] as $skyClass => $skyFile)
        <img class="space-img space-{{ $skyClass }}" alt="" {{ $themeMode === 'space' ? 'src' : 'data-src' }}="{{ versioned_asset('management/assets/img/space-' . $skyFile . '.webp') }}">
    @endforeach
    <canvas class="space-stars"></canvas>
    <span class="space-meteor"></span>
</div>
<script src="{{ versioned_asset('management/assets/js/space-theme.js') }}"></script>
