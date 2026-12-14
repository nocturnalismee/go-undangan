<?php

namespace App\Support;

use Illuminate\Support\ViewErrorBag;
use InvalidArgumentException;

class ThemeFixtureRenderer
{
    public function __construct(
        private readonly ThemeRegistry $themes,
        private readonly ThemeAssetUrls $assets,
    ) {}

    /** @param array<string, mixed> $theme */
    public function render(array $theme): string
    {
        $page = ThemeFixture::invitation();
        $url = route('invitation.show', ['slug' => 'contoh-undangan']);
        $share = [
            'title' => $page['title'],
            'description' => 'Undangan pernikahan '.$page['couple_names'].'.',
            'url' => $url,
            'image' => $page['gallery'][0]['src'],
        ];

        return view('invitations.theme', [
            'invitation' => $page,
            'theme' => $theme,
            'themeAssetUrls' => $this->assets,
            'themeStyle' => ThemeStyle::inline($theme['tokens'] ?? []),
            'canonicalUrl' => $url,
            'isPreview' => false,
            'isPersonalized' => false,
            'share' => $share,
            'wishes' => ThemeFixture::wishes(),
            'rsvpOpen' => true,
            'rsvpActionUrl' => route('invitation.rsvp', ['slug' => 'contoh-undangan']),
            'errors' => new ViewErrorBag,
        ])->render();
    }

    public function renderKey(string $key): string
    {
        $theme = $this->themes->find($key);

        if ($theme === null) {
            throw new InvalidArgumentException("Unknown theme [{$key}].");
        }

        return $this->render($theme);
    }
}
