# Theme visual fixtures

Theme fixtures are static, server-rendered HTML snapshots of every active theme filled with synthetic invitation content. They exist so a person can open a theme in a browser and judge layout, spacing, and readability without creating an invitation, a tenant, or any guest data.

## Prerequisite

Fixtures load the public stylesheet through Vite, so build the frontend first:

```bash
npm run build
```

The committed output is generated only for local review. The build must exist before `theme:fixtures` renders, exactly as it must before the feature tests render public pages.

## Generate fixtures

```bash
php artisan theme:fixtures
```

The command writes to `public/theme-fixtures/` by default. Pass another directory when needed:

```bash
php artisan theme:fixtures --output=/tmp/theme-fixtures
```

Each run:

- removes previously generated `*.html` files and `manifest.json` from the output directory;
- writes one `{theme-key}.html` per active theme;
- writes `index.html` linking every fixture with its display name and version;
- writes `manifest.json` listing each theme's `key`, `display_name`, `version`, `sections`, `file`, and `sha256`.

## Safety

- `public/theme-fixtures/` is git-ignored. Generated HTML is never committed.
- The command refuses to run when the application environment is `production`, before it touches the filesystem.
- Fixtures contain no personal data: content comes from `App\Support\ThemeFixture`, a fixed synthetic invitation (`Raka & Nara`, placeholder SVG images, `.test` links, unsaved wish models).

## What a fixture contains

A fixture uses the same view, theme registry, asset URL resolver, style builder, and layout as the public invitation page. It exercises every section declared in the theme's `theme.json`, including cover, couple, family, events, gallery, video, music, gift, wishlist, RSVP, closing, and footer. Share metadata, canonical URL, and RSVP markup are rendered as they are for a live public invitation.

## CI coverage

`tests/Feature/Support/ThemeFixtureTest.php` renders every catalog theme and asserts that every manifest section has a visible marker. `tests/Feature/Console/RenderThemeFixturesTest.php` proves the command writes every fixture, index, and manifest, and that production is refused. A theme that adds a section without a fixture marker fails the suite, so fixtures cannot silently lag behind the catalog.

## Adding a theme

1. Add a complete `rw-*` theme under `resources/themes/{key}/` with `theme.json`, `license.json`, and a preview.
2. Register it in the catalog.
3. Run `npm run build` and `php artisan theme:fixtures`.
4. Open `public/theme-fixtures/index.html` and review the new fixture.
5. Keep the theme's sections listed in its `theme.json`; the fixture test fails if a section has no marker.

## Legacy themes

Legacy themes tracked in [`THEME-INVENTORY.md`](THEME-INVENTORY.md) do not have approved manifests, cleared asset provenance, or shared-renderer implementations. They are not rendered by this command. A legacy theme earns a fixture only after it has an approved `rw-*` manifest, cleared asset provenance, a preview, and an implementation through the shared renderer.

## No personal data

Fixtures must never contain guest names, guest tokens, personalized greetings, real invitation slugs, or production URLs. Keep the synthetic content in `App\Support\ThemeFixture`; do not copy data from a database or a real invitation.
