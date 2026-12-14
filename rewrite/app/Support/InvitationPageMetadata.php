<?php

namespace App\Support;

final class InvitationPageMetadata
{
    /** @param array<string, mixed> $settings */
    public static function rsvpOpen(array $settings): bool
    {
        $deadline = (string) ($settings['rsvp_deadline'] ?? '');

        return (bool) ($settings['rsvp_enabled'] ?? true)
            && ($deadline === '' || $deadline >= now()->toDateString());
    }

    /**
     * @param  array<string, mixed>  $page
     * @return array{title: string, description: string, url: string, image: string}
     */
    public static function share(array $page, string $url): array
    {
        $coupleNames = (string) ($page['couple_names'] ?? '');
        $ogImage = (string) ($page['settings']['og_image'] ?? '');
        $gallery = $page['gallery'] ?? [];
        $firstImage = is_array($gallery) && is_array($gallery[0] ?? null)
            ? (string) ($gallery[0]['src'] ?? '')
            : '';

        return [
            'title' => (string) ($page['title'] ?? ''),
            'description' => $coupleNames !== ''
                ? 'Undangan pernikahan '.$coupleNames.'.'
                : 'Undangan digital Go Undangan.',
            'url' => $url,
            'image' => $ogImage !== '' ? $ogImage : $firstImage,
        ];
    }
}
