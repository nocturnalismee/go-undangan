@php($video = $invitation['video'])

@if ($video['placement'] === 'section' && ($video['embed_url'] !== '' || $video['file_url'] !== ''))
    <x-invitation.section id="video" eyebrow="Simpan momen" title="Video" title-id="video-heading">
        <div class="gu-video">
            @if ($video['embed_url'] !== '')
                <div class="gu-video-frame">
                    <iframe
                        src="{{ $video['embed_url'] }}"
                        title="Video undangan"
                        loading="lazy"
                        allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen
                        referrerpolicy="strict-origin-when-cross-origin"
                    ></iframe>
                </div>
            @else
                <video class="gu-video-player" controls preload="none" playsinline @if ($video['autoplay']) autoplay muted @endif>
                    <source src="{{ $video['file_url'] }}">
                    Browser Anda tidak mendukung pemutar video.
                </video>
            @endif
        </div>
    </x-invitation.section>
@endif
