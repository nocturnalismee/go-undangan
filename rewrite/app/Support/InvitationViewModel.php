<?php

namespace App\Support;

use App\Models\Invitation;
use App\Models\InvitationContent;

class InvitationViewModel
{
    /**
     * Convert legacy section payloads into a stable view contract.
     * Only allowlisted section fields are projected into the public page data.
     *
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
    public function make(Invitation $invitation, string $guestName = ''): array
    {
        $sections = $this->sections($invitation);

        $couple = $this->section($sections, 'couple');
        $groom = $this->person($couple['groom'] ?? []);
        $bride = $this->person($couple['bride'] ?? []);
        $settings = $this->mapSettings($this->section($sections, 'settings'));
        $family = $this->section($sections, 'family');

        $coupleNames = implode(' & ', array_values(array_filter([$groom['name'], $bride['name']])));
        $title = $this->text($settings['site_title']) ?: $coupleNames ?: 'Undangan';

        return [
            'title' => $title,
            'couple_names' => $coupleNames,
            'guest_name' => $guestName,
            'groom' => $groom,
            'bride' => $bride,
            'family' => $family,
            'settings' => $settings,
            'events' => $this->events($this->section($sections, 'events')),
            'gallery' => $this->gallery($invitation),
            'video' => $this->video($this->section($sections, 'settings')),
            'music' => $this->music($this->section($sections, 'settings')),
            'gift' => $this->gift($this->section($sections, 'settings'), $this->section($sections, 'bank_accounts')),
            'wishlist' => $this->wishlist($this->section($sections, 'wishlist')),
        ];
    }

    /** @return list<array{src: string, alt: string}> */
    private function gallery(Invitation $invitation): array
    {
        $photos = [];

        foreach ($invitation->galleries()->orderBy('sort_order')->orderBy('id')->limit(60)->get() as $photo) {
            $filename = $this->safeFilename($photo->filename);

            if ($filename === '') {
                continue;
            }

            $caption = mb_substr($this->text($photo->caption), 0, 500);

            $photos[] = [
                'src' => '/uploads/gallery/'.rawurlencode($filename),
                'alt' => $caption !== '' ? $caption : 'Foto undangan',
            ];
        }

        return $photos;
    }

    /**
     * @param  array<string, mixed>  $legacySettings
     * @return array{embed_url: string, file_url: string, autoplay: bool, placement: string}
     */
    private function video(array $legacySettings): array
    {
        $url = $this->safeUrl($legacySettings['video_url'] ?? '');
        $type = strtolower($this->text($legacySettings['video_type'] ?? ''));

        if (! in_array($type, ['youtube', 'file'], true)) {
            $type = preg_match('/\.(mp4|webm|ogg)(?:[?#]|$)/i', $url) === 1 ? 'file' : 'youtube';
        }

        $placement = $this->text($legacySettings['video_placement'] ?? '');
        $placement = in_array($placement, ['section', 'hero'], true) ? $placement : 'section';
        $embedUrl = $type === 'youtube' && $url !== '' ? $this->youtubeEmbed($url) : '';

        return [
            'embed_url' => $embedUrl,
            'file_url' => $type === 'file' ? $url : '',
            'autoplay' => $this->flag($legacySettings['video_autoplay'] ?? null, false),
            'placement' => $placement,
        ];
    }

    private function youtubeEmbed(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $id = '';

        if ($host === 'youtu.be') {
            $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
            $id = explode('/', $path)[0];
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com'], true)) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $candidate = $query['v'] ?? '';
            $id = is_string($candidate) ? $candidate : '';

            if ($id === '' && preg_match('#^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})#', (string) parse_url($url, PHP_URL_PATH), $matches) === 1) {
                $id = $matches[1];
            }
        }

        return preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) === 1
            ? 'https://www.youtube-nocookie.com/embed/'.$id
            : '';
    }

    /**
     * @param  array<string, mixed>  $legacySettings
     * @return array{url: string, title: string, artist: string, autoplay: bool}
     */
    private function music(array $legacySettings): array
    {
        return [
            'url' => $this->safeUrl($legacySettings['music_url'] ?? ''),
            'title' => $this->text($legacySettings['music_title'] ?? ''),
            'artist' => $this->text($legacySettings['music_artist'] ?? ''),
            'autoplay' => $this->flag($legacySettings['music_autoplay'] ?? null, false),
        ];
    }

    /**
     * @param  array<string, mixed>  $legacySettings
     * @param  array<array-key, mixed>  $legacyAccounts
     * @return array{address: string, recipient: string, accounts: list<array{bank: string, account_name: string, account_number: string}>}
     */
    private function gift(array $legacySettings, array $legacyAccounts): array
    {
        $accounts = [];

        foreach ($legacyAccounts as $account) {
            if (! is_array($account)) {
                continue;
            }

            $number = preg_replace('/\D+/', '', $this->text($account['account_number'] ?? '')) ?? '';

            if ($number === '' || $number === '1234567890') {
                continue;
            }

            $accounts[] = [
                'bank' => mb_substr($this->text($account['bank'] ?? ''), 0, 50),
                'account_name' => mb_substr($this->text($account['account_name'] ?? ''), 0, 100),
                'account_number' => mb_substr($number, 0, 40),
            ];

            if (count($accounts) >= 10) {
                break;
            }
        }

        return [
            'address' => $this->text($legacySettings['gift_address'] ?? ''),
            'recipient' => $this->text($legacySettings['gift_recipient'] ?? ''),
            'accounts' => $accounts,
        ];
    }

    /**
     * @param  array<array-key, mixed>  $legacyItems
     * @return list<array{item: string, note: string, link: string}>
     */
    private function wishlist(array $legacyItems): array
    {
        $items = [];

        foreach ($legacyItems as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = mb_substr($this->text($item['item'] ?? ''), 0, 100);

            if ($name === '' || in_array($name, ['Contoh item', 'Contoh item kado'], true)) {
                continue;
            }

            $items[] = [
                'item' => $name,
                'note' => mb_substr($this->text($item['note'] ?? ''), 0, 300),
                'link' => $this->safeUrl($item['link'] ?? ''),
            ];

            if (count($items) >= 50) {
                break;
            }
        }

        return $items;
    }

    private function safeFilename(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $name = trim($value);

        if ($name === ''
            || $name !== basename(str_replace('\\', '/', $name))
            || str_contains($name, '..')
            || preg_match('/[\x00-\x1F\x7F]/', $name) === 1) {
            return '';
        }

        return $name;
    }

    /**
     * @return array{
     *     site_title: string,
     *     template: string,
     *     timezone: string,
     *     dress_code: string,
     *     livestream_url: string,
     *     og_image: string,
     *     rsvp_enabled: bool,
     *     rsvp_deadline: string,
     *     rsvp_max_pax: int,
     *     wishes_wall_enabled: bool,
     *     wishes_wall_title: string
     * }
     */
    public function settings(Invitation $invitation): array
    {
        return $this->mapSettings($this->section($this->sections($invitation), 'settings'));
    }

    /** @return array<string, array<string, mixed>> */
    private function sections(Invitation $invitation): array
    {
        return $invitation->contents
            ->mapWithKeys(fn (InvitationContent $content): array => [
                $content->section => is_array($content->data) ? $content->data : [],
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $legacySettings
     * @return array{
     *     site_title: string,
     *     template: string,
     *     timezone: string,
     *     dress_code: string,
     *     livestream_url: string,
     *     og_image: string,
     *     rsvp_enabled: bool,
     *     rsvp_deadline: string,
     *     rsvp_max_pax: int,
     *     wishes_wall_enabled: bool,
     *     wishes_wall_title: string
     * }
     */
    private function mapSettings(array $legacySettings): array
    {
        $timezone = $this->text($legacySettings['timezone'] ?? 'WIB');

        return [
            'site_title' => $this->text($legacySettings['site_title'] ?? ''),
            'template' => $this->text($legacySettings['template'] ?? '') ?: (string) config('themes.default', 'rw-purnama-pesisir'),
            'timezone' => in_array($timezone, ['WIB', 'WITA', 'WIT'], true) ? $timezone : 'WIB',
            'dress_code' => $this->text($legacySettings['dress_code'] ?? ''),
            'livestream_url' => $this->safeUrl($legacySettings['livestream_url'] ?? ''),
            'og_image' => $this->safeUrl($legacySettings['og_image'] ?? ''),
            'rsvp_enabled' => $this->flag($legacySettings['rsvp_enabled'] ?? null, true),
            'rsvp_deadline' => $this->date($legacySettings['rsvp_deadline'] ?? null),
            'rsvp_max_pax' => $this->pax($legacySettings['rsvp_max_pax'] ?? null),
            'wishes_wall_enabled' => $this->flag($legacySettings['wishes_wall_enabled'] ?? null, true),
            'wishes_wall_title' => $this->text($legacySettings['wishes_wall_title'] ?? '') ?: 'Ucapan & Doa',
        ];
    }

    private function flag(mixed $value, bool $default): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return $value !== 0;
        }

        if (! is_string($value) || trim($value) === '') {
            return $default;
        }

        return filter_var(trim($value), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    private function date(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $value = trim($value);

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $matches) !== 1) {
            return '';
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]) ? $value : '';
    }

    private function pax(mixed $value): int
    {
        if (! is_numeric($value)) {
            return 5;
        }

        return max(1, min(20, (int) $value));
    }

    /** @param array<string, mixed> $sections
     * @return array<string, mixed>
     */
    private function section(array $sections, string $name): array
    {
        $value = $sections[$name] ?? [];

        return is_array($value) ? $value : [];
    }

    /** @return array{name: string, full_name: string, bio: string, photo: string, instagram: string} */
    private function person(mixed $value): array
    {
        $person = is_array($value) ? $value : [];

        return [
            'name' => $this->text($person['name'] ?? ''),
            'full_name' => $this->text($person['full_name'] ?? ''),
            'bio' => $this->text($person['bio'] ?? ''),
            'photo' => $this->text($person['photo'] ?? ''),
            'instagram' => $this->text($person['instagram'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $legacyEvents
     * @return list<array{key: string, title: string, date: string, time_start: string, time_end: string, venue: string, address: string, maps_url: string, note: string}>
     */
    private function events(array $legacyEvents): array
    {
        $labels = ['akad' => 'Akad Nikah', 'resepsi' => 'Resepsi'];
        $events = [];

        foreach ($labels as $key => $label) {
            $value = $legacyEvents[$key] ?? [];
            $event = is_array($value) ? $value : [];
            $date = $this->text($event['date'] ?? '');

            if ($date === '') {
                continue;
            }

            $events[] = [
                'key' => $key,
                'title' => $this->text($event['title'] ?? '') ?: $label,
                'date' => $date,
                'time_start' => $this->text($event['time_start'] ?? ''),
                'time_end' => $this->text($event['time_end'] ?? ''),
                'venue' => $this->text($event['venue'] ?? ''),
                'address' => $this->text($event['address'] ?? ''),
                'maps_url' => $this->safeUrl($event['maps_url'] ?? ''),
                'note' => $this->text($event['note'] ?? ''),
            ];
        }

        return $events;
    }

    private function safeUrl(mixed $value): string
    {
        $url = $this->text($value);

        return preg_match('/^https?:\/\//i', $url) === 1 ? $url : '';
    }

    private function text(mixed $value): string
    {
        return is_string($value) || is_numeric($value) ? trim((string) $value) : '';
    }
}
