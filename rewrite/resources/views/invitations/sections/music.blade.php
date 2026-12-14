@php($music = $invitation['music'])

@if ($music['url'] !== '')
    <x-invitation.section id="musik" eyebrow="Iringi acara" title="Musik" title-id="music-heading">
        <div class="gu-music">
            <audio controls preload="none" src="{{ $music['url'] }}">
                Browser Anda tidak mendukung pemutar audio.
            </audio>

            @if ($music['title'] !== '' || $music['artist'] !== '')
                <p class="gu-music-meta">
                    @if ($music['title'] !== '')
                        <strong>{{ $music['title'] }}</strong>
                    @endif
                    @if ($music['artist'] !== '')
                        <span>{{ $music['artist'] }}</span>
                    @endif
                </p>
            @endif
        </div>
    </x-invitation.section>
@endif
