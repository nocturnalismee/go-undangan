@php($photos = $invitation['gallery'])

@if ($photos !== [])
    <x-invitation.section id="galeri" eyebrow="Momen kami" title="Galeri" title-id="gallery-heading">
        <div class="gu-gallery">
            @foreach ($photos as $photo)
                <figure class="gu-gallery-item">
                    <img src="{{ $photo['src'] }}" alt="{{ $photo['alt'] }}" loading="lazy" decoding="async" fetchpriority="low">
                    @if ($photo['alt'] !== 'Foto undangan')
                        <figcaption>{{ $photo['alt'] }}</figcaption>
                    @endif
                </figure>
            @endforeach
        </div>
    </x-invitation.section>
@endif
