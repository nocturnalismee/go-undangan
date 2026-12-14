# Theme manifest contract

Each directory under `rewrite/resources/themes/` contains `theme.json` and `license.json`. The registry rejects an invalid catalog rather than silently serving a partial one. Theme keys must be unique kebab-case keys, must match the directory, and may not reuse a key from the [legacy theme inventory](THEME-INVENTORY.md).

```json
{
  "key": "rw-contoh-tema",
  "display_name": "Contoh Tema",
  "version": 1,
  "extends": null,
  "preview": "preview.webp",
  "assets": {
    "hero": "assets/hero.webp"
  },
  "sections": ["cover", "couple", "events", "closing"],
  "options": {
    "palette": {"type": "select", "default": "sage", "values": ["sage", "sand"]},
    "accent": {"type": "color", "default": "#66816f"},
    "showCountdown": {"type": "boolean", "default": true}
  },
  "tokens": {
    "color.accent": "#66816f",
    "space.section": "4rem"
  },
  "motion": {"preset": "fade-rise"}
}
```

`extends` is an optional key of another catalog theme. A child inherits parent sections, assets, options, tokens, and motion; child values override the same parent key. Unknown parents and cycles invalidate the catalog. Current shared renderer sections are `cover`, `couple`, `family`, `events`, `gallery`, `video`, `music`, `gift`, `wishlist`, `rsvp`, `closing`, and `footer`; the allowlist grows when each shared section is implemented. Options currently support `select`, `color`, and `boolean`, with defaults matching their type. Tokens are named scalar strings; CSS execution helpers and external `url()` references are rejected.

`motion` is optional. When present it must be an object with exactly one key, `preset`, whose value is a name from the application allowlist. Accepted names are `fade-rise` and `purnama-cover`. Manifest authors cannot provide code, timing values, selectors, or arbitrary easing. A child theme inherits its parent's `motion` unless it declares its own; `"motion": null` disables an inherited preset.

All referenced files must resolve to regular files inside the theme directory. Absolute paths, backslashes, empty segments, `..`, and symlinks escaping the theme directory are rejected. `license.json` is required and must be a non-empty JSON object; asset-level provenance still follows the [icon and asset pipeline](ICON-ASSET-PIPELINE.md).

The registry caches resolved manifests under a fingerprint of catalog manifest and license files. Change `version` whenever a release changes a theme's assets or rendering contract. Production builds copy the preview and referenced assets to `public/themes/{key}/{version}/`; `ThemeAssetUrls` generates URLs from the validated manifest. Old version directories remain available for published invitations and release rollback.
