@php($wishlist = $invitation['wishlist'])

@if ($wishlist !== [])
    <x-invitation.section id="wishlist" eyebrow="Daftar hadiah" title="Wishlist" title-id="wishlist-heading">
        <ul class="gu-wishlist">
            @foreach ($wishlist as $item)
                <li class="gu-wishlist-item">
                    <p class="gu-wishlist-name">{{ $item['item'] }}</p>
                    @if ($item['note'] !== '')
                        <p class="gu-wishlist-note">{{ $item['note'] }}</p>
                    @endif
                    @if ($item['link'] !== '')
                        <a href="{{ $item['link'] }}" target="_blank" rel="noopener noreferrer">Lihat hadiah</a>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-invitation.section>
@endif
