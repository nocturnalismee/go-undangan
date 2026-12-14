# Purnama cover motion design

Status: implemented.

## Intent

INV-14 applies the first real motion to a catalog theme. INV-13 built the
plumbing: a validated `motion` manifest key, a renderer attribute, and an
application-owned preset registry. No theme selected a preset, so the Purnama
Pesisir invitation still renders exactly as it did before.

This slice makes the cover of `rw-purnama-pesisir` arrive with a short,
ornament-led timeline: the moon settles first, then the eyebrow, guest
greeting, title, intro, and the event link rise into place. The rest of the
invitation stays static.

Why: the PRD asks for Anime.js choreography for timelines and ornaments, and
the cover already owns the only decorative asset in the catalog (the moon SVG).
Restricting motion to the cover keeps the promise visible where it matters
without hiding below-the-fold content behind JavaScript.

## Goals

- Add one theme-specific preset, `purnama-cover`, to the application allowlist.
- Declare it in the Purnama manifest and bump the manifest version.
- Choreograph the cover ornament and cover text with a single Anime.js
  timeline through the shared adapter.
- Expose a `timeline` constructor from the adapter so component code can build
  sequenced motion without touching Anime.js lifecycle handling.
- Keep the invitation fully readable and operable without JavaScript, on slow
  connections, and under `prefers-reduced-motion: reduce`.
- Prove the result with PHP tests, the production build, bundle measurement,
  and a real browser smoke.

## Non-goals

- No scroll-triggered reveal, no per-section animation, no parallax.
- No animation of RSVP controls, music player, gallery, or form fields.
- No new preset names beyond `purnama-cover`; `fade-rise` stays as the generic
  smoke preset.
- No changes to the manifest schema, validator rules, or adapter option shape.
- No new dependency, JS test runner, or CSS animation layer.
- No theme-supplied JavaScript, JSON containing code, or inline handlers.

## Constraints

- Public pages remain server-rendered; the only script is the first-party
  `resources/js/public.ts` entry.
- No initial hide state in CSS. Without JavaScript the cover must be fully
  visible; the preset may only write inline styles at runtime.
- Cover text never animates from `opacity: 0`. The entry is loaded as a module
  script in the head, so on a slow connection it can arrive after the hero has
  painted; fading text would flash the hero and push out LCP. Text moves with
  transforms only. Opacity is used only for the decorative moon (`alt=""`).
- Motion targets the cover, which is in the first viewport. No element below
  the fold is given a from-state, so a slow or failed script cannot blank
  content the visitor has already scrolled to.
- The adapter owns reduced motion, visibility/off-screen pause, and cleanup.
  Presets must use the adapter, never import Anime.js lifecycle helpers.
- Any bundle growth must be measured and recorded in
  `docs/rewrite/ANIMATION-FOUNDATION.md`.

## Approaches considered

1. **Cover-only ornament timeline (chosen).** One preset sequences the moon
   and the five cover text blocks. Smallest surface, no scroll state, no
   below-fold from-state, and the theme's identity is legible immediately.
   Text moves by transform only so a late script never blanks the hero.
2. **Cover timeline plus scroll-reveal per section.** Every section reveals as
   it enters the viewport. More alive while scrolling, but it reintroduces the
   INV-13 minor: content rendered with `opacity: 0` until an animation runs.
   That needs a fail-visible design (CSS fallback, watchdog, or a JS-added
   readiness class) and multiplies the test surface.
3. **CSS/WAAPI only.** No Anime.js timeline. Rejected: the PRD explicitly
   targets Anime.js for timelines and ornament choreography, and the task
   wording asks for timeline motion.

## Decided design

### Manifest and allowlist

- `App\Support\ThemeMotion::PRESETS` becomes `['fade-rise', 'purnama-cover']`.
- `rw-purnama-pesisir/theme.json` gains:

  ```json
  "motion": { "preset": "purnama-cover" }
  ```

- `version` moves from `3` to `4`, because the rendering contract changes and
  production asset URLs are versioned.
- `docs/rewrite/THEME-MANIFEST-CONTRACT.md` lists both accepted names.
- No validator change is required: a second allowlisted name passes the
  existing exact-key and allowlist checks.

### Adapter

- `MotionContext` gains `timeline: typeof createTimeline` beside `root` and
  `animate`.
- The adapter wraps `createTimeline` the same way it wraps `animate`: created
  inside `scope.execute()`, registered for pause/resume, and removed from the
  playback set when it completes.
- The playback set is typed structurally (`pause`, `play`, `completed`, plus
  `then`) so one set holds animations and timelines; no Anime.js class
  identity check.
- `createMotionScope` performs one synchronous viewport check when it is
  created, in addition to the observer. In this repo's headless Chrome the
  first IntersectionObserver callback has been late or missing; without the
  check the cover could sit paused at offset 0. The check only ever sets the
  initial in-view state; later changes still come from the observer.

### Preset choreography

`resources/js/lib/motionPresets.ts` registers:

```ts
'purnama-cover': ({ root, timeline }) => { ... }
```

The preset returns early when the root has no `.gu-invitation-cover`. It
selects the moon and the cover children by class and skips any that are absent
(the guest greeting, intro, and event link are conditional). It builds one
timeline:

| Offset | Target | Motion | Duration |
| --- | --- | --- | --- |
| 0 | `.gu-cover-ornament` | opacity `0 → 1`, scale `0.82 → 1`, rotate `-10 → 0` | 700 ms |
| 120 | `.gu-eyebrow` | translateY `14 → 0` | 420 ms |
| 220 | `.gu-personal-greeting` | translateY `16 → 0` | 450 ms |
| 320 | `h1` | translateY `20 → 0` | 640 ms |
| 520 | `.gu-invitation-intro` | translateY `16 → 0` | 480 ms |
| 660 | `.gu-invitation-link` | translateY `12 → 0`, scale `0.96 → 1` | 380 ms |

- Easing is `out(3)` for every step.
- Total timeline is about 1.1 s; the last step finishes around 1.04 s.
- Text keeps opacity 1 throughout; only the moon fades. On a slow connection
  the text may be seen settling from its offset, but it never disappears.
- Values are tuned here but remain a builder-editable detail; the shape (moon
  first, then text top-to-bottom, slight overlap) is the decision.
- The preset never animates form controls, links other than the cover anchor,
  or the section element itself.

### Behaviour without motion

- Reduced motion: the adapter does not call the setup, so no inline styles
  are written and the cover is static.
- No JavaScript: no inline styles are written; the cover is fully visible.
- Page visibility: the motion root is the whole invitation, so scrolling the
  cover out of view does not pause anything. The adapter still pauses while
  the tab is hidden. Cleanup reverts the timeline through the scope.

### Evidence

- `ThemeMotionTest`: both names are accepted; `preset()` returns
  `purnama-cover`; unknown names still return null.
- `ThemeManifestValidatorTest`: a manifest with `purnama-cover` validates.
- `ThemeFixtureTest`: the catalog Purnama fixture renders
  `data-motion-preset="purnama-cover"`; a manifest without motion still
  renders no attribute.
- `PublicInvitationControllerTest`: unchanged unless the rendered page
  assertion needs the new attribute.
- Build: production build succeeds and the public entry remains the only
  entry importing Anime.js.
- Bundle: measure the public entry before/after the timeline import and update
  the table in `ANIMATION-FOUNDATION.md`.
- Browser smoke against the built app, using the catalog fixture page:
  - normal rendering: cover text has no inline `opacity` at any point, starts
    from its transform offset, and settles to no transform within ~1.5 s;
  - the guest greeting is absent on the fixture, so its skip path is what the
    fixture smoke proves; one manual check on a personalized invitation
    covers the rendered step when one is available;
  - no JavaScript: cover text is visible with no inline styles;
  - reduced motion: cover text is visible with no inline styles;
  - no console errors, including roots with unknown presets.
- Because headless Chrome's virtual time has not reliably delivered
  IntersectionObserver callbacks in this repo, the smoke drives Chrome over
  CDP (Node's built-in WebSocket, no new dependency) and waits real time
  before reading computed styles.
- `npm run build` and the theme asset publish step run first so the moon asset
  resolves from the versioned public directory.
- Gate: Pint, PHPStan, full PHPUnit suite, `npm run check`,
  `npm run types:check`, `npm run build`, theme validation, `composer audit`,
  and `npm audit`.

## Smoke evidence

Run on 2026-12-14 against the built app and the catalog fixture:

- Normal rendering: the heading moved from `translateY(17.66px)` to
  `translateY(0px)` between 0.39 s and 1.0 s while the moon faded
  `0.87 → 1`; heading `opacity` stayed `1` and had no inline opacity.
- No JavaScript (`Emulation.setScriptExecutionDisabled`): the heading text
  rendered with no inline style and `opacity: 1`.
- Reduced motion: the same static result, with
  `prefers-reduced-motion: reduce` reporting `true`.
- No console errors or exceptions in any run.
- The catalog fixture has no guest name, so the greeting step exercised its
  skip path only.

## What is left to the builder

- Exact selection helper and null filtering for conditional cover children.
- Whether the playback set needs a shared interface file or a local type.
- Exact CDP smoke script location and whether it is kept after the task.
- Final bundle numbers.
- Whether the timeline should also honour a `disabled` option; the adapter
  already does.
