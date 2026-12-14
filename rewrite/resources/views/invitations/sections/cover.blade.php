<section class="gu-invitation-cover" aria-labelledby="invitation-title">
    @php($moonUrl = $themeAssetUrls->asset($theme['key'], 'moon'))
    @if ($moonUrl !== null)
        <img class="gu-cover-ornament" src="{{ $moonUrl }}" width="104" height="104" alt="" fetchpriority="high">
    @endif
    <p class="gu-eyebrow">Dengan penuh rasa syukur</p>
    @if ($invitation['guest_name'] !== '')
        <p class="gu-personal-greeting">Kepada Yth. {{ $invitation['guest_name'] }}</p>
    @endif
    <h1 id="invitation-title">{{ $invitation['couple_names'] ?: $invitation['title'] }}</h1>
    @if ($invitation['couple_names'] !== '')
        <p class="gu-invitation-intro">Mengundang Anda untuk hadir dan berbagi kebahagiaan bersama kami.</p>
    @endif
    @if ($invitation['events'] !== [])
        <a class="gu-invitation-link" href="#acara">Lihat detail acara</a>
    @endif
</section>
