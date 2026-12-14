# Theme Motion Presets Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Connect allowlisted theme motion preset names from `theme.json` to the shared Anime.js adapter without executing arbitrary theme JavaScript and without changing any catalog theme's current appearance.

**Architecture:** The manifest gains an optional `motion.preset` field validated against an application allowlist and inherited through `extends`. Blade renders the selected name as `data-motion-preset`; a new first-party Vite entry maps that name to an application-owned preset function and runs it through `createMotionScope()`. No theme ships JavaScript, and static/reduced-motion rendering stays visible.

**Tech Stack:** Laravel 13 Blade SSR, PHP 8.x, PHPUnit, Anime.js v4.5 modular imports, TypeScript, Vite via `vite-plus`, Tailwind-free public CSS.

**Spec:** `docs/superpowers/specs/2026-12-14-theme-motion-presets-design.md`

## Global Constraints

- Themes may only select a name from `App\Support\ThemeMotion::PRESETS`; unknown names, extra keys, or non-object motion data invalidate the catalog.
- `resources/css/public.css` remains the only public theme styling entry; theme folders ship no executable code.
- No theme-supplied JavaScript, JSON containing code, `eval`, inline handlers, or remote scripts.
- Content and controls must work with JavaScript disabled and under `prefers-reduced-motion: reduce`.
- INV-13 must not change any catalog theme's rendered appearance; the Purnama theme manifest stays unchanged.
- No new runtime dependency; reuse Anime.js v4.5 and `resources/js/lib/motion.ts`.
- Never commit untracked `app.go-undangan.id/`, `go-undangan.id/`, or `opencode.json`.
- Work on `main` per the user's standing workflow; commit and push each task, and wait for green CI before ticking the backlog item.

## Review Focus

- A manifest with `motion.preset` set to an unknown name must fail the catalog, not silently render static. Tested in Task 1.
- A theme with no `motion` field must emit no motion attribute and look identical to today. Tested in Task 2.
- A child theme must inherit its parent's motion unless it declares its own; `motion: null` disables the inherited preset. Tested in Task 1.
- With JavaScript disabled or reduced motion enabled, every section, link, and form control stays visible and usable. Verified by no CSS hiding plus the Task 3/Task 4 smoke.
- A tampered DOM with an unknown `data-motion-preset` must not throw or blank content. The Task 3 entry ignores unknown names; confirmed in the Task 4 smoke.

---

### Task 1: Manifest motion contract and registry inheritance

**Files:**
- Create: `rewrite/app/Support/ThemeMotion.php`
- Create: `rewrite/tests/Feature/Support/ThemeMotionTest.php`
- Create: `rewrite/tests/Feature/Support/ThemeManifestValidatorTest.php`
- Create: `rewrite/tests/Feature/Support/ThemeRegistryTest.php`
- Modify: `rewrite/app/Support/ThemeManifestValidator.php` (add `validateMotion`, call it after `validateTokens`)
- Modify: `rewrite/app/Support/ThemeRegistry.php` (add optional root, inherit `motion`)
- Modify: `docs/rewrite/THEME-MANIFEST-CONTRACT.md`

**Interfaces:**
- Consumes: existing `ThemeManifestValidator::scan(): array{manifests: array<string, array<string, mixed>>, errors: list<string>}` and `ThemeRegistry::all(): array<string, array<string, mixed>>`.
- Produces:
  - `App\Support\ThemeMotion::PRESETS` — `list<string>` containing exactly `['fade-rise']`.
  - `App\Support\ThemeMotion::preset(mixed $motion): ?string` — returns the allowlisted name or `null`.
  - `ThemeManifestValidator::__construct(?string $themeRoot = null, array $retiredKeys = [])` stays unchanged; `motion` is validated when present.
  - `ThemeRegistry::__construct(ThemeManifestValidator $validator, ?string $themeRoot = null)`; `all()` scans `$themeRoot ?? resource_path('themes')` and the resolved manifest includes inherited `motion`.

- [x] **Step 1: Write the failing `ThemeMotion` test**

Create `rewrite/tests/Feature/Support/ThemeMotionTest.php`:

```php
<?php

namespace Tests\Feature\Support;

use App\Support\ThemeMotion;
use Tests\TestCase;

class ThemeMotionTest extends TestCase
{
    public function test_it_returns_an_allowlisted_preset(): void
    {
        $this->assertSame('fade-rise', ThemeMotion::preset(['preset' => 'fade-rise']));
    }

    public function test_it_returns_null_for_absent_or_unknown_presets(): void
    {
        $this->assertNull(ThemeMotion::preset(null));
        $this->assertNull(ThemeMotion::preset([]));
        $this->assertNull(ThemeMotion::preset(['preset' => 'unknown']));
        $this->assertNull(ThemeMotion::preset(['preset' => 42]));
        $this->assertNull(ThemeMotion::preset('fade-rise'));
    }
}
```

- [x] **Step 2: Run the test to verify it fails**

Run from `rewrite/`: `php artisan test tests/Feature/Support/ThemeMotionTest.php --compact`
Expected: FAIL/error with `Class "App\Support\ThemeMotion" not found`.

- [x] **Step 3: Implement `ThemeMotion`**

Create `rewrite/app/Support/ThemeMotion.php`:

```php
final class ThemeMotion
{
    /** @var list<string> */
    public const PRESETS = ['fade-rise'];

    public static function preset(mixed $motion): ?string
    {
        // Return $motion['preset'] only when it is a string in self::PRESETS.
    }
}
```

- [x] **Step 4: Run the test to verify it passes**

Run: `php artisan test tests/Feature/Support/ThemeMotionTest.php --compact`
Expected: 2 passed.

- [x] **Step 5: Write the failing validator test**

Create `rewrite/tests/Feature/Support/ThemeManifestValidatorTest.php`:

```php
<?php

namespace Tests\Feature\Support;

use App\Support\ThemeManifestValidator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ThemeManifestValidatorTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/theme-validator-'.Str::random(8));
        File::ensureDirectoryExists($this->root.'/rw-uji');
        File::put($this->root.'/rw-uji/preview.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        File::put($this->root.'/rw-uji/license.json', '{"license":"test"}');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_it_accepts_absent_or_allowlisted_motion(): void
    {
        $this->assertSame([], $this->errors($this->manifest()));

        $manifest = $this->manifest();
        $manifest['motion'] = ['preset' => 'fade-rise'];
        $this->assertSame([], $this->errors($manifest));

        $manifest['motion'] = null;
        $this->assertSame([], $this->errors($manifest));
    }

    public function test_it_rejects_unknown_presets_and_malformed_motion(): void
    {
        $manifest = $this->manifest();
        $manifest['motion'] = ['preset' => 'unknown'];
        $this->assertContains('rw-uji: unknown motion format; expected {"preset":"fade-rise"} (or another allowlisted preset).', $this->errors($manifest));

        $manifest['motion'] = ['preset' => 'fade-rise', 'extra' => true];
        $this->assertContains('rw-uji: unknown motion format; expected {"preset":"fade-rise"} (or another allowlisted preset).', $this->errors($manifest));

        $manifest['motion'] = [];
        $this->assertContains('rw-uji: unknown motion format; expected {"preset":"fade-rise"} (or another allowlisted preset).', $this->errors($manifest));

        $manifest['motion'] = 'fade-rise';
        $this->assertContains('rw-uji: unknown motion format; expected {"preset":"fade-rise"} (or another allowlisted preset).', $this->errors($manifest));
    }

    /** @param array<string, mixed> $manifest */
    private function errors(array $manifest): array
    {
        File::put($this->root.'/rw-uji/theme.json', json_encode($manifest, JSON_THROW_ON_ERROR));

        return (new ThemeManifestValidator($this->root, []))->scan()['errors'];
    }

    /** @return array<string, mixed> */
    private function manifest(): array
    {
        return [
            'key' => 'rw-uji',
            'display_name' => 'Tema Uji',
            'version' => 1,
            'preview' => 'preview.svg',
            'assets' => [],
            'sections' => ['cover'],
            'options' => [],
            'tokens' => [],
        ];
    }
}
```

- [x] **Step 6: Run the validator test to verify it fails**

Run: `php artisan test tests/Feature/Support/ThemeManifestValidatorTest.php --compact`
Expected: FAIL because unknown/malformed motion currently produces no error.

- [x] **Step 7: Implement validator support**

In `ThemeManifestValidator::scan()`, after `$this->validateTokens(...)`, add:

```php
$this->validateMotion($folder, $manifest['motion'] ?? null, $errors);
```

Add the method:

```php
/** @param list<string> $errors */
private function validateMotion(string $folder, mixed $motion, array &$errors): void
{
    if ($motion === null) {
        return;
    }

    if (! is_array($motion) || array_is_list($motion) || count($motion) !== 1
        || ! array_key_exists('preset', $motion) || ThemeMotion::preset($motion) === null) {
        $errors[] = "{$folder}: unknown motion format; expected {\"preset\":\"fade-rise\"} (or another allowlisted preset).";
    }
}
```

- [x] **Step 8: Run the validator test to verify it passes**

Run: `php artisan test tests/Feature/Support/ThemeManifestValidatorTest.php --compact`
Expected: 2 passed.

- [x] **Step 9: Write the failing registry inheritance test**

Create `rewrite/tests/Feature/Support/ThemeRegistryTest.php`:

```php
<?php

namespace Tests\Feature\Support;

use App\Support\ThemeManifestValidator;
use App\Support\ThemeRegistry;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ThemeRegistryTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/theme-registry-'.Str::random(8));
        File::ensureDirectoryExists($this->root.'/rw-induk');
        File::ensureDirectoryExists($this->root.'/rw-anak');
        File::put($this->root.'/rw-induk/preview.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        File::put($this->root.'/rw-anak/preview.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        File::put($this->root.'/rw-induk/license.json', '{"license":"test"}');
        File::put($this->root.'/rw-anak/license.json', '{"license":"test"}');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_child_inherits_its_parent_motion_and_can_disable_it(): void
    {
        $this->writeTheme('rw-induk', ['motion' => ['preset' => 'fade-rise']]);
        $this->writeTheme('rw-anak', ['extends' => 'rw-induk']);

        $themes = $this->registry()->all();
        $this->assertSame(['preset' => 'fade-rise'], $themes['rw-anak']['motion']);

        $this->writeTheme('rw-anak', ['extends' => 'rw-induk', 'motion' => null]);

        $themes = $this->registry()->all();
        $this->assertArrayHasKey('motion', $themes['rw-anak']);
        $this->assertNull($themes['rw-anak']['motion']);
    }

    private function registry(): ThemeRegistry
    {
        return new ThemeRegistry(new ThemeManifestValidator($this->root, []), $this->root);
    }

    /** @param array<string, mixed> $extra */
    private function writeTheme(string $key, array $extra): void
    {
        $manifest = [
            'key' => $key,
            'display_name' => $key,
            'version' => 1,
            'preview' => 'preview.svg',
            'assets' => [],
            'sections' => ['cover'],
            'options' => [],
            'tokens' => [],
            ...$extra,
        ];

        File::put($this->root.'/'.$key.'/theme.json', json_encode($manifest, JSON_THROW_ON_ERROR));
    }
}
```

- [x] **Step 10: Run the registry test to verify it fails**

Run: `php artisan test tests/Feature/Support/ThemeRegistryTest.php --compact`
Expected: FAIL because `ThemeRegistry` constructor does not accept a root and does not inherit `motion`.

- [x] **Step 11: Implement registry root and motion inheritance**

In `ThemeRegistry`, change the constructor to:

```php
public function __construct(
    private readonly ThemeManifestValidator $validator,
    private readonly ?string $themeRoot = null,
) {}
```

In `all()`, change the root line to:

```php
$root = $this->themeRoot ?? resource_path('themes');
```

In `resolve()`, change the inheritance loop to:

```php
foreach (['assets', 'options', 'tokens', 'motion'] as $keyName) {
```

- [x] **Step 12: Run the registry test to verify it passes**

Run: `php artisan test tests/Feature/Support/ThemeRegistryTest.php --compact`
Expected: 1 passed.

- [x] **Step 13: Document the manifest field**

In `docs/rewrite/THEME-MANIFEST-CONTRACT.md`, add `motion` to the JSON example and add a paragraph:

```markdown
`motion` is optional. When present it must be an object with exactly one key,
`preset`, whose value is a name from the application allowlist. The only name
currently accepted is `fade-rise`. Manifest authors cannot provide code,
timing values, selectors, or arbitrary easing. A child theme inherits its
parent's `motion` unless it declares its own; `"motion": null` disables an
inherited preset.
```

- [x] **Step 14: Run the task suite and commit**

Run: `php artisan test tests/Feature/Support/ThemeMotionTest.php tests/Feature/Support/ThemeManifestValidatorTest.php tests/Feature/Support/ThemeRegistryTest.php --compact`
Expected: 5 passed.

Then:

```bash
git add rewrite/app/Support/ThemeMotion.php rewrite/app/Support/ThemeManifestValidator.php rewrite/app/Support/ThemeRegistry.php rewrite/tests/Feature/Support/ThemeMotionTest.php rewrite/tests/Feature/Support/ThemeManifestValidatorTest.php rewrite/tests/Feature/Support/ThemeRegistryTest.php docs/rewrite/THEME-MANIFEST-CONTRACT.md
git commit -m "Add theme motion manifest contract"
```

---

### Task 2: Render the allowlisted preset attribute

**Files:**
- Modify: `rewrite/resources/views/invitations/theme.blade.php`
- Modify: `rewrite/tests/Feature/Support/ThemeFixtureTest.php`

**Interfaces:**
- Consumes: `ThemeMotion::preset(mixed $motion): ?string`; `ThemeFixtureRenderer::render(array $theme): string`; `ThemeFixtureRenderer::renderKey(string $key): string`.
- Produces: the invitation root carries `data-motion-preset="{name}"` only when `ThemeMotion::preset()` returns non-null; no attribute for static themes or unknown names.

- [x] **Step 1: Write the failing renderer tests**

Append to `ThemeFixtureTest`:

```php
public function test_renderer_emits_an_allowlisted_motion_preset(): void
{
    $theme = app(ThemeRegistry::class)->find('rw-purnama-pesisir');
    $this->assertIsArray($theme);
    $theme['motion'] = ['preset' => 'fade-rise'];

    $html = app(ThemeFixtureRenderer::class)->render($theme);

    $this->assertStringContainsString('data-motion-preset="fade-rise"', $html);
}

public function test_catalog_fixture_stays_static_without_a_declared_preset(): void
{
    $html = app(ThemeFixtureRenderer::class)->renderKey('rw-purnama-pesisir');
    $this->assertStringNotContainsString('data-motion-preset', $html);

    $theme = app(ThemeRegistry::class)->find('rw-purnama-pesisir');
    $this->assertIsArray($theme);
    $theme['motion'] = ['preset' => 'unknown'];
    $this->assertStringNotContainsString('data-motion-preset', app(ThemeFixtureRenderer::class)->render($theme));
}
```

- [x] **Step 2: Run the renderer tests to verify they fail**

Run: `php artisan test tests/Feature/Support/ThemeFixtureTest.php --filter=motion --compact`
Expected: FAIL because the rendered root has no `data-motion-preset` attribute.

- [x] **Step 3: Emit the attribute in the invitation view**

In `rewrite/resources/views/invitations/theme.blade.php`, compute the preset before the root and add the attribute conditionally:

```blade
@php($motionPreset = \App\Support\ThemeMotion::preset($theme['motion'] ?? null))
<div class="gu-invitation" data-theme="{{ $theme['key'] }}" @if ($motionPreset !== null) data-motion-preset="{{ $motionPreset }}" @endif style="{{ $themeStyle }}">
```

Keep the rest of the view unchanged.

- [x] **Step 4: Run the renderer tests to verify they pass**

Run: `php artisan test tests/Feature/Support/ThemeFixtureTest.php --compact`
Expected: 7 passed.

- [x] **Step 5: Commit**

```bash
git add rewrite/resources/views/invitations/theme.blade.php rewrite/tests/Feature/Support/ThemeFixtureTest.php
git commit -m "Render theme motion preset attribute"
```

---

### Task 3: Public motion entry, preset registry, and docs

**Files:**
- Create: `rewrite/resources/js/public.ts`
- Create: `rewrite/resources/js/lib/motionPresets.ts`
- Modify: `rewrite/resources/js/lib/motion.ts` (export `MotionContext`)
- Modify: `rewrite/resources/views/layouts/public.blade.php` (`@vite` array)
- Modify: `rewrite/tests/Feature/Http/Controllers/PublicInvitationControllerTest.php`
- Modify: `docs/rewrite/PUBLIC-RENDERING.md`
- Modify: `docs/rewrite/ANIMATION-FOUNDATION.md`

**Interfaces:**
- Consumes: `createMotionScope(root: MotionRoot, setup: MotionSetup, options?: MotionOptions): () => void` from `resources/js/lib/motion.ts`; `data-motion-preset` from Task 2.
- Produces:
  - `export type MotionContext = { root: MotionRoot; animate: typeof animeAnimate }`.
  - `findMotionPreset(name: string): MotionPreset | undefined` in `motionPresets.ts`; `fade-rise` is the only registered name.
  - The public layout loads `resources/css/public.css` and `resources/js/public.ts`.

- [x] **Step 1: Write the failing layout test**

Append to `PublicInvitationControllerTest`:

```php
public function test_public_page_loads_the_public_motion_entry(): void
{
    $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
    $entry = is_array($manifest) ? ($manifest['resources/js/public.ts'] ?? null) : null;
    $this->assertIsArray($entry);
    $file = $entry['file'] ?? null;
    $this->assertIsString($file);

    $this->get(route('invitation.show', ['slug' => $this->invitation()->slug]))
        ->assertOk()
        ->assertSee('/build/'.$file, false);
}
```

- [x] **Step 2: Run the layout test to verify it fails**

Run: `php artisan test tests/Feature/Http/Controllers/PublicInvitationControllerTest.php --filter=public_motion_entry --compact`
Expected: FAIL because the current build manifest has no `resources/js/public.ts` entry.

- [x] **Step 3: Export the adapter context type**

In `rewrite/resources/js/lib/motion.ts`, change:

```ts
type MotionContext = {
```

to:

```ts
export type MotionContext = {
```

- [x] **Step 4: Create the application-owned preset registry**

Create `rewrite/resources/js/lib/motionPresets.ts`:

```ts
import { stagger } from 'animejs/utils';
import type { MotionContext } from './motion';

type MotionPreset = (context: MotionContext) => void;

const presets: Record<string, MotionPreset> = {
    'fade-rise': ({ root, animate }) => {
        const sections = Array.from(
            root.querySelectorAll<HTMLElement>(':scope > section'),
        );

        if (sections.length === 0) {
            return;
        }

        animate(sections, {
            opacity: [0, 1],
            translateY: [16, 0],
            duration: 600,
            delay: stagger(90),
            ease: 'out(3)',
        });
    },
};

export function findMotionPreset(name: string): MotionPreset | undefined {
    return presets[name];
}
```

- [x] **Step 5: Create the public entry**

Create `rewrite/resources/js/public.ts`:

```ts
import { createMotionScope } from './lib/motion';
import { findMotionPreset } from './lib/motionPresets';

const roots = document.querySelectorAll<HTMLElement>('[data-motion-preset]');

for (const root of roots) {
    const preset = findMotionPreset(root.dataset.motionPreset ?? '');

    if (!preset) {
        continue;
    }

    createMotionScope(root, (context) => preset(context), {
        rootMargin: '0px 0px -10% 0px',
    });
}
```

- [x] **Step 6: Load the public entry from the layout**

In `rewrite/resources/views/layouts/public.blade.php`, replace:

```blade
@vite('resources/css/public.css')
```

with:

```blade
@vite(['resources/css/public.css', 'resources/js/public.ts'])
```

- [x] **Step 7: Build and type-check**

Run from `rewrite/`: `npm run build`
Expected: build succeeds, prints a `public.ts` JavaScript asset in the output, and publishes 2 theme files.

Run: `npm run types:check`
Expected: exit 0.

Run: `npm run check`
Expected: formatting and lint pass.

- [x] **Step 8: Run the layout test to verify it passes**

Run: `php artisan test tests/Feature/Http/Controllers/PublicInvitationControllerTest.php --filter=public_motion_entry --compact`
Expected: 1 passed.

- [x] **Step 9: Record the bundle impact**

Measure total JS bytes and independently gzipped bytes under `rewrite/public/build/assets`:

```bash
find public/build/assets -name '*.js' -printf '%s\n' | awk '{total += $1} END {print total}'
for f in public/build/assets/*.js; do gzip -c "$f" | wc -c; done | awk '{total += $1} END {print total}'
```

Update the measured-bundle paragraph in `docs/rewrite/ANIMATION-FOUNDATION.md` with the new asset count, total bytes, gzipped bytes, and a note that `resources/js/public.ts` is now the first entry importing the adapter, so Anime.js is intentionally present on public invitation pages only.

- [x] **Step 10: Update the public rendering contract**

In `docs/rewrite/PUBLIC-RENDERING.md`, replace the sentence claiming public pages load only `resources/css/public.css` with:

```markdown
Public SSR pages load `resources/css/public.css` and the first-party
`resources/js/public.ts` entry through Vite. They do not load the
authenticated Vue/Inertia application bundle. `public.ts` only maps an
allowlisted `data-motion-preset` name to application-owned motion code; themes
never ship JavaScript. Without JavaScript, every section and control remains
visible and usable.
```

- [x] **Step 11: Run the task suite and commit**

Run: `php artisan test tests/Feature/Http/Controllers/PublicInvitationControllerTest.php tests/Feature/Support/ThemeFixtureTest.php --compact`
Expected: 61 passed (53 existing controller tests + 1 new layout test, plus 7 fixture tests).

Then:

```bash
git add rewrite/resources/js/public.ts rewrite/resources/js/lib/motionPresets.ts rewrite/resources/js/lib/motion.ts rewrite/resources/views/layouts/public.blade.php rewrite/tests/Feature/Http/Controllers/PublicInvitationControllerTest.php docs/rewrite/PUBLIC-RENDERING.md docs/rewrite/ANIMATION-FOUNDATION.md
git commit -m "Load allowlisted theme motion presets"
```

---

### Task 4: Full gate, smoke, backlog tick, and CI

**Files:**
- Modify: `docs/rewrite/TASKS.md:61` (`INV-13` checkbox)
- Modify: `docs/superpowers/specs/2026-12-14-theme-motion-presets-design.md` (add `Status: implemented.`)
- Modify: `docs/superpowers/plans/2026-12-14-theme-motion-presets.md` (tick completed boxes)

**Interfaces:**
- Consumes: every deliverable from Tasks 1–3.
- Produces: a pushed `main` with green `Rewrite CI` and the INV-13 backlog row ticked.

- [x] **Step 1: Run the full quality gate from `rewrite/`**

Run each command and require success:

```bash
vendor/bin/pint --parallel --test --format agent
vendor/bin/phpstan analyse --memory-limit=1G --no-progress
php artisan test --compact
npm run check
npm run types:check
npm run build
php scripts/validate-themes.php
composer audit --locked
npm audit --omit=dev --audit-level=high
```

Expected: Pint passes; PHPStan reports 0 errors; PHPUnit reports 0 failures; npm check/types/build pass; `Validated 1 theme manifest(s).`; both audits report no advisories/vulnerabilities.

- [x] **Step 2: Smoke the public entry in a real browser**

From `rewrite/`, generate fixtures and serve the app:

```bash
CACHE_STORE=array php artisan theme:fixtures
php artisan serve --host=127.0.0.1 --port=8000
```

In a second shell, read the built entry path:

```bash
php -r '$m=json_decode(file_get_contents("public/build/manifest.json"),true); echo $m["resources/js/public.ts"]["file"], PHP_EOL;'
```

Create `rewrite/public/motion-smoke.html` containing two `.gu-invitation` roots: one with `data-motion-preset="fade-rise"` and one with `data-motion-preset="unknown"`, each with two child `<section>` elements, plus a module script pointing at `/build/{file}`.

Run headless Chrome twice:

```bash
google-chrome --headless=new --disable-gpu --no-sandbox --virtual-time-budget=2500 --dump-dom http://127.0.0.1:8000/motion-smoke.html > /tmp/opencode/motion-smoke.html
google-chrome --headless=new --disable-gpu --no-sandbox --force-prefers-reduced-motion --virtual-time-budget=2500 --dump-dom http://127.0.0.1:8000/motion-smoke.html > /tmp/opencode/motion-smoke-reduced.html
```

Expected: the normal DOM shows inline animation styles on the `fade-rise` root's sections; the unknown root remains without inline animation styles; the reduced-motion DOM shows no animation styles on either root and all text remains present. Delete `rewrite/public/motion-smoke.html` afterwards.

- [x] **Step 3: Tick the backlog and mark the spec implemented**

Change `docs/rewrite/TASKS.md:61` from `- [ ] **INV-13 P1**` to `- [x] **INV-13 P1**`. Add `Status: implemented.` under the title of the design spec. Tick every completed checkbox in this plan file.

- [x] **Step 4: Commit and push the bookkeeping, then watch CI**

```bash
git add docs/rewrite/TASKS.md docs/superpowers/specs/2026-12-14-theme-motion-presets-design.md docs/superpowers/plans/2026-12-14-theme-motion-presets.md
git commit -m "Mark motion presets task complete"
git push origin main
```

Find the `Rewrite CI` run for the new head with `gh run list --commit HEAD --limit 1 --json databaseId,status,conclusion,headSha,url`, then `gh run watch <databaseId> --exit-status --interval 15`.

Expected: `conclusion: success`. Report both the implementation CI run and the bookkeeping CI run.

- [x] **Step 5: Final review and closeout**

Run the fresh whole-branch reviewer as required by `executing-plans`, fix Critical/Important findings test-first, ledger deferred minors and rulings, delete the plan workspace, and report commits, gate counts, CI URLs, deferred minors, and rulings.
