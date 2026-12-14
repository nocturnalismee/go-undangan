# Theme visual fixtures — design

Status: proposed, awaiting approval.

## Intent

Theme visual QA must not depend on a seeded database or real invitation data. Every theme in the
catalog needs a reproducible, representative, PII-free page that reviewers can open in a browser and
that CI can prove is renderable. This is the INV-11 requirement: visual fixtures for all active
themes, with legacy themes explicitly accounted for rather than silently missing.

## Goals

- One command, `php artisan theme:fixtures`, renders every catalog theme with the same synthetic
  invitation and writes reviewable HTML plus an index and manifest.
- The synthetic content exercises every shared section and optional media: couple, family, events,
  gallery, video, music, gift, wishlist, RSVP/wishes, closing, footer.
- CI fails when a catalog theme cannot render or when a manifest section has no fixture marker.
- A coverage document states which legacy themes need fixtures now (none until adapted) and what
  must be true before one is added.
- No new runtime or dev dependency; no database required for rendering; no Playwright.

## Non-goals

- Pixel-diff/screenshot baselines, browser automation, or a hosted preview route.
- Rendering legacy PHP templates or copying legacy assets.
- Committing generated HTML or using real guest names, tokens, photos, or contact data.
- Changing invitation lifecycle, RSVP, or theme contract behavior.

## Approach chosen

Generate static HTML from Blade in-process, using the same view data shape as
`PublicInvitationController::render()`. A shared fixture content builder supplies normalized
view-model data. A renderer resolves each theme from `ThemeRegistry` and renders
`invitations.theme`. An artisan command writes output to `public/theme-fixtures/` (gitignored) so
asset URLs (`/themes/...`, `/build/...`) resolve through `php artisan serve`. Tests render every
theme and assert section coverage.

Alternatives rejected: a live preview route (nothing committed or diffable, still needs seeded
content), and Playwright screenshots (new dependency, browser in CI, heavier than the requirement).

## Design

### Fixture content

`App\Support\ThemeFixture::invitation(): array` returns the exact array contract documented by
`InvitationViewModel::make()`: synthetic `.test` identity, two events in WITA with maps, three
gallery rows, a YouTube video, music track, gift accounts/address, two wishlist items, and normalized
RSVP settings. Two unsaved `InvitationRsvp` wishes with fixed dates make the wall deterministic.
`guest_name` stays empty.

### Rendering

- Extract the controller's private CSS-variable builder into `App\Support\ThemeStyle::inline()` so
  the controller and fixtures cannot drift. Controller delegates to it.
- `App\Support\ThemeFixtureRenderer` exposes `render(array $theme): string` and
  `renderKey(string $key): string`, building the same view payload as the controller
  (`isPreview=false`, `isPersonalized=false`, public canonical URL, share metadata).
- `App\Console\Commands\RenderThemeFixtures` (`theme:fixtures {--output=}`):
  - default output `public/theme-fixtures`;
  - refuses `production`;
  - writes `{key}.html`, `index.html`, and `manifest.json` (key, display name, version, sections,
    file, SHA-256);
  - prints the index path.

### Tests

`tests/Feature/Support/ThemeFixtureTest.php`:

- every catalog theme renders without error;
- every section declared in each manifest has a marker in the output, and the section view set
  matches the shared allowlist;
- the page is public (`index,follow`), has no personal greeting, and exposes no guest token;
- the command writes HTML, index, and manifest for all themes into a temporary output directory.

### Legacy coverage

`docs/rewrite/THEME-VISUAL-FIXTURES.md` records the active themes and the rule that a legacy theme
gets a fixture only once it has an approved `rw-*` manifest, cleared asset provenance, a preview, and
a shared-renderer implementation. Until then legacy themes are intentionally out of fixture scope;
the inventory stays the reference.

## Constraints

- Public markup stays server-rendered Blade and uses `resources/css/public.css`.
- Generated artifacts are gitignored and never contain PII or secrets.
- `php artisan theme:fixtures` assumes `npm run build` has produced the Vite and theme asset outputs;
  the docs say so.
