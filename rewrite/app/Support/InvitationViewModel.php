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
     *     events: list<array{key: string, title: string, date: string, time_start: string, time_end: string, venue: string, address: string, maps_url: string, note: string}>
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
        ];
    }

    /**
     * @return array{
     *     site_title: string,
     *     template: string,
     *     timezone: string,
     *     dress_code: string,
     *     livestream_url: string,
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
