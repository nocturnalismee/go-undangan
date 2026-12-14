<?php

namespace App\Support;

use App\Enums\RsvpAttendance;
use App\Models\InvitationRsvp;
use Carbon\CarbonImmutable;

final class ThemeFixture
{
    /**
     * @return array{
     *     title: string,
     *     couple_names: string,
     *     guest_name: string,
     *     groom: array{name: string, full_name: string, bio: string, photo: string, instagram: string},
     *     bride: array{name: string, full_name: string, bio: string, photo: string, instagram: string},
     *     family: array<string, mixed>,
     *     settings: array<string, mixed>,
     *     events: list<array{key: string, title: string, date: string, time_start: string, time_end: string, venue: string, address: string, maps_url: string, note: string}>,
     *     gallery: list<array{src: string, alt: string}>,
     *     video: array{embed_url: string, file_url: string, autoplay: bool, placement: string},
     *     music: array{url: string, title: string, artist: string, autoplay: bool},
     *     gift: array{address: string, recipient: string, accounts: list<array{bank: string, account_name: string, account_number: string}>},
     *     wishlist: list<array{item: string, note: string, link: string}>
     * }
     */
    public static function invitation(): array
    {
        return [
            'title' => 'Raka & Nara',
            'couple_names' => 'Raka & Nara',
            'guest_name' => '',
            'groom' => [
                'name' => 'Raka',
                'full_name' => 'Raka Pratama Fixture',
                'bio' => 'Putra pertama dari keluarga Fixture.',
                'photo' => '',
                'instagram' => 'raka.fixture',
            ],
            'bride' => [
                'name' => 'Nara',
                'full_name' => 'Nara Lestari Fixture',
                'bio' => 'Putri kedua dari keluarga Fixture.',
                'photo' => '',
                'instagram' => 'nara.fixture',
            ],
            'family' => [
                'groom_family' => [
                    'father' => 'Sutrisno Fixture',
                    'mother' => 'Rahayu Fixture',
                ],
                'bride_family' => [
                    'father' => 'Bambang Contoh',
                    'mother' => 'Sari Contoh',
                ],
            ],
            'settings' => [
                'site_title' => 'Raka & Nara',
                'template' => 'rw-purnama-pesisir',
                'timezone' => 'WITA',
                'dress_code' => 'Batik pesisir',
                'livestream_url' => 'https://livestream.fixture.test/raka-nara',
                'og_image' => '',
                'rsvp_enabled' => true,
                'rsvp_deadline' => '',
                'rsvp_max_pax' => 5,
                'wishes_wall_enabled' => true,
                'wishes_wall_title' => 'Ucapan & Doa',
            ],
            'events' => [
                [
                    'key' => 'akad',
                    'title' => 'Akad Nikah',
                    'date' => '2026-12-20',
                    'time_start' => '09:00',
                    'time_end' => '11:00',
                    'venue' => 'Balai Kartini',
                    'address' => 'Jl. Mawar No. 1, Makassar',
                    'maps_url' => 'https://maps.fixture.test/akad',
                    'note' => 'Mohon hadir lima belas menit sebelum acara.',
                ],
                [
                    'key' => 'resepsi',
                    'title' => 'Resepsi',
                    'date' => '2026-12-20',
                    'time_start' => '18:00',
                    'time_end' => '21:00',
                    'venue' => 'Pantai Losari',
                    'address' => 'Jl. Penghibur, Makassar',
                    'maps_url' => 'https://maps.fixture.test/resepsi',
                    'note' => 'Acara dilanjutkan dengan jamuan makan malam.',
                ],
            ],
            'gallery' => [
                ['src' => self::placeholder('Raka & Nara'), 'alt' => 'Foto pasangan di tepi pantai'],
                ['src' => self::placeholder('Akad'), 'alt' => 'Suasana akad nikah'],
                ['src' => self::placeholder('Resepsi'), 'alt' => 'Suasana resepsi di pantai'],
            ],
            'video' => [
                'embed_url' => 'https://www.youtube-nocookie.com/embed/fixture-video',
                'file_url' => '',
                'autoplay' => false,
                'placement' => 'section',
            ],
            'music' => [
                'url' => 'https://music.fixture.test/senja-di-pesisir.mp3',
                'title' => 'Senja di Pesisir',
                'artist' => 'Fixture Ensemble',
                'autoplay' => false,
            ],
            'gift' => [
                'address' => 'Jl. Mawar No. 1, Makassar',
                'recipient' => 'Raka & Nara',
                'accounts' => [
                    [
                        'bank' => 'Bank Fixture',
                        'account_name' => 'Raka Pratama Fixture',
                        'account_number' => '123456789012',
                    ],
                    [
                        'bank' => 'E-Wallet Fixture',
                        'account_name' => 'Nara Lestari Fixture',
                        'account_number' => '081234567890',
                    ],
                ],
            ],
            'wishlist' => [
                [
                    'item' => 'Peralatan dapur',
                    'note' => 'Warna netral dan tahan lama.',
                    'link' => 'https://wishlist.fixture.test/dapur',
                ],
                [
                    'item' => 'Dekorasi rumah',
                    'note' => 'Bertema pesisir.',
                    'link' => 'https://wishlist.fixture.test/dekorasi',
                ],
            ],
        ];
    }

    /** @return list<InvitationRsvp> */
    public static function wishes(): array
    {
        return [
            self::wish('Keluarga Fixture', 'Semoga bahagia selalu dan langgeng.', '2026-11-02 10:00:00'),
            self::wish('Sahabat Fixture', 'Selamat menempuh hidup baru.', '2026-11-05 15:30:00'),
        ];
    }

    private static function wish(string $name, string $message, string $createdAt): InvitationRsvp
    {
        $wish = new InvitationRsvp;
        $wish->forceFill([
            'name' => $name,
            'message' => $message,
            'attendance' => RsvpAttendance::Hadir,
            'guest_count' => 2,
            'show_in_wall' => true,
            'is_hidden' => false,
            'created_at' => CarbonImmutable::parse($createdAt),
        ]);

        return $wish;
    }

    private static function placeholder(string $label): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="480" viewBox="0 0 640 480">'
            .'<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            .'<stop offset="0" stop-color="#d9c7b4"/><stop offset="1" stop-color="#7f9a8e"/>'
            .'</linearGradient></defs>'
            .'<rect width="640" height="480" fill="url(#g)"/>'
            .'<text x="320" y="250" font-family="serif" font-size="40" fill="#2f2a26" text-anchor="middle">'
            .htmlspecialchars($label, ENT_QUOTES | ENT_XML1, 'UTF-8').'</text></svg>';

        return 'data:image/svg+xml;charset=UTF-8,'.rawurlencode($svg);
    }
}
