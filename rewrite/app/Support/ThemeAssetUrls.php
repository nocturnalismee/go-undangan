<?php

namespace App\Support;

class ThemeAssetUrls
{
    public function __construct(private readonly ThemeRegistry $themes) {}

    public function asset(string $themeKey, string $assetName): ?string
    {
        $theme = $this->themes->find($themeKey);
        $assetPath = $theme['assets'][$assetName] ?? null;

        if (! is_string($assetPath)) {
            return null;
        }

        $encodedPath = implode('/', array_map('rawurlencode', explode('/', $assetPath)));

        return asset("themes/{$themeKey}/{$theme['version']}/{$encodedPath}");
    }

    public function preview(string $themeKey): ?string
    {
        $theme = $this->themes->find($themeKey);
        if ($theme === null || ! is_string($theme['preview'] ?? null)) {
            return null;
        }

        $extension = pathinfo($theme['preview'], PATHINFO_EXTENSION);

        return asset("themes/{$themeKey}/{$theme['version']}/preview".($extension === '' ? '' : '.'.$extension));
    }
}
