# Purnama Cover Motion Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Give the Purnama Pesisir invitation a cover-only Anime.js timeline, selected through the existing allowlisted `motion` manifest key.

**Architecture:** A new theme-specific preset `purnama-cover` is registered in the application-owned preset registry. The shared motion adapter additionally exposes a scoped `timeline` constructor and performs one synchronous first-frame visibility check. The Purnama manifest declares the preset, the renderer emits `data-motion-preset`, and `public.ts` runs the preset. Only the cover animates; cover text uses transforms and never fades.

**Tech Stack:** Laravel 12/PHP 8.5, Blade, Anime.js 4.5.0 (ESM subpaths), TypeScript, Vite (`vp`), PHPUnit, Pint, PHPStan.

**Spec:** `docs/superpowers/specs/2026-12-14-purnama-cover-motion-design.md`

## Global Constraints

- No new dependency; Anime.js 4.5.0 is already pinned.
- `resources/js/public.ts` remains the only public script entry; themes ship no executable code.
- No initial hide state in CSS; cover text never animates `opacity` (only the `alt=""` moon fades).
- Allowlist after this slice: `['fade-rise', 'purnama-cover']`.
- Purnama manifest `version` moves `3 → 4`.
- Theme selection stays a name only: no timing, selectors, or code in `theme.json`.
- Motion must be absent under reduced motion, without JavaScript, and for themes without a valid preset.
- Every task gate: `npm run check`, `npm run types:check`, `npm run build`, `php artisan test --compact`, `vendor/bin/pint --parallel --test --format agent`, `vendor/bin/phpstan analyse --memory-limit=1G --no-progress`.
- Do not commit untracked `app.go-undangan.id/`, `go-undangan.id/`, or `opencode.json`.

## Review Focus

1. **Module script arriving after first paint** — the hero must never disappear or flash; a slow network leaves text visible and only its transform offset may settle. Pinned in Task 4's no-JavaScript and normal smoke assertions (no inline opacity).
2. **IntersectionObserver first callback late or missing** — the cover must still play, not sit paused at offset 0. Pinned by Task 1's synchronous check and Task 4's normal smoke settling within 1.5 s.
3. **Conditional cover children** — the fixture has no guest name, so `.gu-personal-greeting` is absent; the preset must skip it without throwing. Pinned by Task 2's null filtering and Task 4's fixture smoke (no exception).
4. **Reduced motion** — no inline animation styles at all. Pinned by Task 4's forced-reduced-motion smoke.
5. **Theme without motion or with an unknown preset** — no attribute and no JS work. Pinned by Task 3's fixture tests.

## File Structure

- `rewrite/resources/js/lib/motion.ts` — shared adapter; owns scope, playback registry, reduced motion, cleanup. Gains `timeline` and the initial visibility check.
- `rewrite/resources/js/lib/motionPresets.ts` — application-owned preset registry; gains `purnama-cover`.
- `rewrite/app/Support/ThemeMotion.php` — allowlist.
- `rewrite/resources/themes/rw-purnama-pesisir/theme.json` — declares the preset, bumps version.
- `rewrite/app/Support/ThemeManifestValidator.php` — error message only.
- `docs/rewrite/THEME-MANIFEST-CONTRACT.md` — accepted names.
- Tests: `ThemeMotionTest`, `ThemeManifestValidatorTest`, `ThemeFixtureTest`.

---

### Before Task 1: Commit the approved design and plan

- [ ] **Step 1: Commit the documents**

```bash
git add docs/superpowers/specs/2026-12-14-purnama-cover-motion-design.md docs/superpowers/plans/2026-12-14-purnama-cover-motion.md
git commit -m "Add Purnama cover motion design and plan"
```

---

### Task 1: Expose scoped timelines and an initial visibility check

**Files:**
- Modify: `rewrite/resources/js/lib/motion.ts`
- Test: none (no JS test runner exists; type check, build, and Task 4 smoke are the evidence)

**Interfaces:**
- Consumes: `createTimeline` from `animejs/timeline`, `JSAnimation` from `animejs/animation`.
- Produces:
  - `MotionContext = { root: MotionRoot; animate: typeof animeAnimate; timeline: typeof animeCreateTimeline }`
  - `createMotionScope(root, setup, options)` unchanged signature; `setup` now receives `timeline`.

- [ ] **Step 1: Import the timeline module**

Change the imports to:

```ts
import { createTimeline as animeCreateTimeline } from 'animejs/timeline';
```

and type `MotionContext` with `timeline: typeof animeCreateTimeline`.

- [ ] **Step 2: Generalise the playback set**

Declare `const animations = new Set<JSAnimation | ReturnType<typeof animeCreateTimeline>>()` and move registration into one function used by both wrappers:

```ts
const registerPlayback = <T extends JSAnimation | ReturnType<typeof animeCreateTimeline>>(playback: T): T => {
    animations.add(playback);
    void playback.then(() => animations.delete(playback));
    if (!isInView || !pageIsVisible) {
        playback.pause();
    }
    return playback;
};
```

`syncPlayback` keeps using `animation.pause()`, `animation.play()`, and `animation.completed`; both classes expose them.

- [ ] **Step 3: Add the `timeline` wrapper beside `animate`**

```ts
const timeline: typeof animeCreateTimeline = (...args) =>
    registerPlayback(activeScope.execute(() => animeCreateTimeline(...args)));
```

Pass it to the setup: `setup({ root, animate, timeline })`.

- [ ] **Step 4: Add one synchronous visibility check**

After `observer.observe(root)`:

```ts
isInView = rootIsVisible(root);
```

where `rootIsVisible` reads `getBoundingClientRect()` and returns true when the rect intersects the viewport. The observer still owns later changes; the check only fixes the opening state. Keep `isInView = true` in the no-observer branch.

- [ ] **Step 5: Verify types and build**

Run: `npm run types:check && npm run build`
Expected: both pass; build prints the new entry filename.

- [ ] **Step 6: Commit**

```bash
git add rewrite/resources/js/lib/motion.ts
git commit -m "Expose scoped timelines to motion presets"
```

---

### Task 2: Add the `purnama-cover` preset

**Files:**
- Modify: `rewrite/resources/js/lib/motionPresets.ts`
- Test: none (see Task 1); Task 4 smoke exercises it

**Interfaces:**
- Consumes: `MotionContext` including `timeline`.
- Produces: registry entry `'purnama-cover'`, reachable through `findMotionPreset('purnama-cover')`.

- [ ] **Step 1: Implement the preset**

Add to `presets`:

```ts
'purnama-cover': ({ root, timeline }) => {
    const cover = root.querySelector<HTMLElement>('.gu-invitation-cover');

    if (!cover) {
        return;
    }

    const motion = timeline();
    const moon = cover.querySelector<HTMLElement>('.gu-cover-ornament');

    if (moon) {
        motion.add(
            moon,
            { opacity: [0, 1], scale: [0.82, 1], rotate: [-10, 0], duration: 700, ease: 'out(3)' },
            0,
        );
    }

    const steps = [
        { selector: '.gu-eyebrow', offset: 120, params: { translateY: [14, 0], duration: 420 } },
        { selector: '.gu-personal-greeting', offset: 220, params: { translateY: [16, 0], duration: 450 } },
        { selector: 'h1', offset: 320, params: { translateY: [20, 0], duration: 640 } },
        { selector: '.gu-invitation-intro', offset: 520, params: { translateY: [16, 0], duration: 480 } },
        { selector: '.gu-invitation-link', offset: 660, params: { translateY: [12, 0], scale: [0.96, 1], duration: 380 } },
    ];

    for (const step of steps) {
        const element = cover.querySelector<HTMLElement>(step.selector);

        if (!element) {
            continue;
        }

        motion.add(element, { ...step.params, ease: 'out(3)' }, step.offset);
    }
},
```

Text steps deliberately carry no `opacity` value.

- [ ] **Step 2: Verify types and build**

Run: `npm run types:check && npm run build`
Expected: both pass.

- [ ] **Step 3: Commit**

```bash
git add rewrite/resources/js/lib/motionPresets.ts
git commit -m "Add Purnama cover motion preset"
```

---

### Task 3: Enable the preset in the catalog

**Files:**
- Modify: `rewrite/app/Support/ThemeMotion.php`
- Modify: `rewrite/app/Support/ThemeManifestValidator.php:231`
- Modify: `rewrite/resources/themes/rw-purnama-pesisir/theme.json`
- Modify: `docs/rewrite/THEME-MANIFEST-CONTRACT.md:31`
- Test: `rewrite/tests/Feature/Support/ThemeMotionTest.php`, `rewrite/tests/Feature/Support/ThemeManifestValidatorTest.php`, `rewrite/tests/Feature/Support/ThemeFixtureTest.php`

**Interfaces:**
- Consumes: `ThemeMotion::preset()` used by validator and renderer.
- Produces: `ThemeMotion::PRESETS = ['fade-rise', 'purnama-cover']`; Purnama resolves with `motion = ['preset' => 'purnama-cover']`.

- [ ] **Step 1: Pin the new allowlist with a failing test**

In `ThemeMotionTest::test_it_returns_an_allowlisted_preset`, add:

```php
$this->assertSame('purnama-cover', ThemeMotion::preset(['preset' => 'purnama-cover']));
```

Run: `php artisan test --compact --filter=ThemeMotionTest`
Expected: FAIL (`null` returned).

- [ ] **Step 2: Extend the allowlist**

```php
public const PRESETS = ['fade-rise', 'purnama-cover'];
```

Run the same filter: PASS.

- [ ] **Step 3: Pin catalog rendering with a failing test**

Replace `test_catalog_fixture_stays_static_without_a_declared_preset` with `test_catalog_fixture_emits_its_declared_preset`:

```php
public function test_catalog_fixture_emits_its_declared_preset(): void
{
    $html = app(ThemeFixtureRenderer::class)->renderKey('rw-purnama-pesisir');
    $this->assertStringContainsString('data-motion-preset="purnama-cover"', $html);

    $theme = app(ThemeRegistry::class)->find('rw-purnama-pesisir');
    $this->assertIsArray($theme);
    unset($theme['motion']);
    $this->assertStringNotContainsString('data-motion-preset', app(ThemeFixtureRenderer::class)->render($theme));

    $theme['motion'] = ['preset' => 'unknown'];
    $this->assertStringNotContainsString('data-motion-preset', app(ThemeFixtureRenderer::class)->render($theme));
}
```

Run: `php artisan test --compact --filter=ThemeFixtureTest`
Expected: FAIL (Purnama manifest has no motion yet).

- [ ] **Step 4: Declare the preset in the manifest**

Add `"motion": { "preset": "purnama-cover" }` after `"options"` and change `"version": 3` to `"version": 4` in `rewrite/resources/themes/rw-purnama-pesisir/theme.json`. Keep four-space formatting.

Run: `php artisan test --compact --filter=ThemeFixtureTest`
Expected: PASS.

- [ ] **Step 5: Pin validator acceptance and fix its message**

In `ThemeManifestValidatorTest::test_it_accepts_absent_or_allowlisted_motion`, add after the `fade-rise` case:

```php
$manifest['motion'] = ['preset' => 'purnama-cover'];
$this->assertSame([], $this->errors($manifest));
```

Change the validator error to the generic form:

```php
$errors[] = "{$folder}: unknown motion format; expected {\"preset\":\"<allowlisted name>\"}.";
```

Update the three `assertContains` strings in `test_it_rejects_unknown_presets_and_malformed_motion` to the same text.

Run: `php artisan test --compact --filter='ThemeManifestValidatorTest|ThemeMotionTest|ThemeRegistryTest'`
Expected: PASS.

- [ ] **Step 6: Update the contract document**

Change the sentence in `docs/rewrite/THEME-MANIFEST-CONTRACT.md` that says the only accepted name is `fade-rise` to name both `fade-rise` and `purnama-cover`.

- [ ] **Step 7: Run the full gate**

Run: `npm run check && npm run types:check && npm run build && php artisan test --compact && vendor/bin/pint --parallel --test --format agent && vendor/bin/phpstan analyse --memory-limit=1G --no-progress && php scripts/validate-themes.php`
Expected: all pass; suite grows by one or two tests.

- [ ] **Step 8: Commit**

```bash
git add rewrite/app/Support/ThemeMotion.php rewrite/app/Support/ThemeManifestValidator.php rewrite/resources/themes/rw-purnama-pesisir/theme.json rewrite/tests/Feature/Support/ThemeMotionTest.php rewrite/tests/Feature/Support/ThemeManifestValidatorTest.php rewrite/tests/Feature/Support/ThemeFixtureTest.php docs/rewrite/THEME-MANIFEST-CONTRACT.md
git commit -m "Enable Purnama cover motion in the catalog"
```

---

### Task 4: Verify the browser result, record the bundle, and close the task

**Files:**
- Modify: `docs/rewrite/ANIMATION-FOUNDATION.md` (bundle numbers)
- Modify: `docs/superpowers/specs/2026-12-14-purnama-cover-motion-design.md` (`Status: implemented.`)
- Modify: `docs/rewrite/TASKS.md:62`

**Interfaces:**
- Consumes: built `resources/js/public.ts` entry and `public/themes/rw-purnama-pesisir/4/`.
- Produces: recorded smoke evidence and updated docs; no runtime interface.

- [ ] **Step 1: Start the app against built assets**

```bash
cd rewrite
npm run build
CACHE_STORE=array php artisan theme:fixtures
php artisan serve --host=127.0.0.1 --port=8123
```

Run the server in the background and keep its PID for cleanup.

- [ ] **Step 2: Normal-rendering smoke over CDP**

Launch `google-chrome --headless=new --no-sandbox --disable-gpu --remote-debugging-port=9222 about:blank` in the background. Drive it with a temporary Node script (Node's global `WebSocket`, no dependency):

1. `PUT http://127.0.0.1:9222/json/new?url=http://127.0.0.1:8123/theme-fixtures/rw-purnama-pesisir.html`.
2. Enable `Runtime` and `Log`; collect `Runtime.exceptionThrown` and error-level log entries.
3. Wait 1500 ms of real time.
4. Evaluate:

```js
(() => {
  const heading = document.querySelector('.gu-invitation-cover h1');
  const moon = document.querySelector('.gu-cover-ornament');
  return {
    text: heading?.textContent?.trim() ?? '',
    opacity: heading ? getComputedStyle(heading).opacity : null,
    transform: heading ? getComputedStyle(heading).transform : null,
    inlineOpacity: heading?.style.opacity ?? '',
    moonOpacity: moon ? getComputedStyle(moon).opacity : null,
  };
})()
```

Expected: non-empty `text`; `opacity` `"1"`; `transform` `"none"` or an identity matrix; `inlineOpacity` empty; no exceptions and no error logs.

- [ ] **Step 3: No-JavaScript smoke**

```bash
google-chrome --headless=new --no-sandbox --disable-gpu --blink-settings=scriptEnabled=false --dump-dom http://127.0.0.1:8123/theme-fixtures/rw-purnama-pesisir.html
```

Expected: the cover heading text is present and cover elements have no `style=` attribute with `opacity` or `translate`.

- [ ] **Step 4: Reduced-motion smoke**

```bash
google-chrome --headless=new --no-sandbox --disable-gpu --force-prefers-reduced-motion --dump-dom http://127.0.0.1:8123/theme-fixtures/rw-purnama-pesisir.html
```

Expected: the cover text is present with no inline animation styles.

- [ ] **Step 5: Measure the bundle**

Read `public/build/manifest.json`, take both the previous entry recorded in `ANIMATION-FOUNDATION.md` and the new entry, and compute raw + gzip bytes for every JS asset in `public/build/assets`. Replace the measured-impact paragraph with the new totals, entry size, and the fact that the timeline module is now included.

- [ ] **Step 6: Close the task**

Set the spec to `Status: implemented.`, tick `docs/rewrite/TASKS.md:62` to `[x]`, and add a smoke summary line to the spec's evidence section if any assertion differed from this plan.

- [ ] **Step 7: Final gate and commit**

```bash
npm run check && npm run types:check && npm run build && php artisan test --compact && vendor/bin/pint --parallel --test --format agent && vendor/bin/phpstan analyse --memory-limit=1G --no-progress && php scripts/validate-themes.php && composer audit --locked && npm audit --omit=dev --audit-level=high
```

Stop the server and headless Chrome, then:

```bash
git add docs/rewrite/ANIMATION-FOUNDATION.md docs/rewrite/TASKS.md docs/superpowers/specs/2026-12-14-purnama-cover-motion-design.md
git commit -m "Mark Purnama cover motion complete"
git push origin main
gh run watch --interval 15
```

Expected: `Rewrite CI` succeeds on the pushed commit.
