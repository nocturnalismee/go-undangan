# Theme motion presets design

Status: implemented.

## Intent

INV-13 connects allowlisted motion presets declared in `theme.json` to the shared Anime.js adapter. It is the plumbing slice, not the visual slice: no catalog theme declares a preset yet, so the Purnama Pesisir invitation must look and behave exactly as it does today. INV-14 will apply a real timeline/ornament preset to the theme.

Why: the rewrite renders themes from a validated manifest and must never execute JavaScript supplied by a manifest or database row. Motion therefore belongs in application-owned code, selected by name from a fixed allowlist.

## Goals

- Add an optional `motion` object to the theme manifest contract with a single allowlisted `preset` name.
- Validate it in the manifest validator and inherit it through `extends` like assets, options, and tokens.
- Render the chosen preset as `data-motion-preset` on the invitation root; render no attribute when absent.
- Load one application-owned public JavaScript entry that maps the attribute to preset functions and calls `createMotionScope()`.
- Keep every invitation fully readable and operable without JavaScript and under `prefers-reduced-motion: reduce`.
- Prove the contract with PHP tests, TypeScript checking, a production build, and a manual browser smoke.

## Non-goals

- No animation is added to any catalog theme in this task; the Purnama theme manifest is unchanged.
- No theme-specific timeline, ornament choreography, scroll trigger, or visual tuning (INV-14).
- No theme-supplied JavaScript, JSON containing code, `eval`, inline handlers, or remote scripts.
- No animation of invitation text/controls through server-rendered CSS that hides content while JavaScript is unavailable.
- No new runtime dependency; Anime.js v4 and the existing adapter are reused.
- No changes to RSVP, share, ICS, theme fixture content, or legacy themes.

## Constraints

- Public pages stay server-rendered; the only scripts are first-party Vite entries owned by the application.
- Themes may only select a name from `App\Support\ThemeMotion::PRESETS`; unknown names, extra keys, or non-object motion data invalidate the catalog.
- `resources/css/public.css` remains the only public theme styling entry; theme folders still ship no executable code.
- Content and controls must work with JavaScript disabled. Presets animate from a visible resting state; they never gate display of text, links, or forms.
- The adapter already disables animation under reduced motion, pauses off-screen/hidden work, and scopes cleanup.
- Any new bundle contribution must be measured and recorded in the animation foundation document.

## Approaches considered

1. **Named preset on the theme root (chosen).** `theme.json` declares `"motion": {"preset": "fade-rise"}`; the renderer emits `data-motion-preset`; a small public entry looks up the name in an application-owned registry. The preset function decides which internal elements to animate. Least data crosses the trust boundary, the allowlist stays explicit, and INV-14 can add a Purnama-specific preset without changing the schema.
2. **Per-section preset map.** `theme.json` maps each section to a preset name plus timing values. More layout control, but it exposes many numeric knobs, duplicates choreography decisions into data, and needs range validation for every field. Rejected as premature for INV-13.
3. **CSS-only presets.** Theme manifests select CSS keyframes shipped in the theme stylesheet. No new JavaScript, but this cannot use the Anime.js adapter, which the task and PRD explicitly require for timelines and ornament choreography. Rejected.

## Decided design

### Manifest

```json
{
  "motion": {
    "preset": "fade-rise"
  }
}
```

- `motion` is optional. Absent or `null` means static rendering.
- When present it must be a JSON object containing exactly one key, `preset`, whose value is a string from the allowlist.
- Child themes inherit a parent's `motion` unless they declare their own.
- INV-13 ships one preset name, `fade-rise`, as the smallest proof of the connection. INV-14 may extend the allowlist with a Purnama-specific preset.

### PHP

- `App\Support\ThemeMotion` owns `PRESETS = ['fade-rise']` and `preset(mixed $motion): ?string`, returning only an allowlisted preset.
- `ThemeManifestValidator::validateMotion()` rejects non-objects, missing/extra keys, non-string values, and names outside the allowlist.
- `ThemeRegistry::resolve()` inherits `motion` alongside `assets`, `options`, and `tokens`.
- `invitations/theme.blade.php` emits `data-motion-preset="{{ ... }}"` only when `ThemeMotion::preset()` returns a name. No attribute, no JavaScript work, for static themes.

### JavaScript

- `resources/js/lib/motionPresets.ts` exports an application-owned registry from preset name to a setup function receiving `(root, animate)`.
- `fade-rise` animates the direct section elements inside the invitation root: opacity `0 → 1`, translateY `16px → 0`, 600 ms, 90 ms stagger, ease-out. It never selects or animates form controls individually.
- `resources/js/public.ts` is the public entry. It imports `createMotionScope`, finds `[data-motion-preset]`, ignores unknown names, and creates one scope per root with `createMotionScope(root, setup, { rootMargin: '0px 0px -10% 0px' })`.
- `layouts/public.blade.php` loads `resources/css/public.css` and `resources/js/public.ts` together through Vite.
- With reduced motion or without JavaScript, sections keep their natural visible state.

### Tests and evidence

- Validator tests: absent motion accepted; known preset accepted; unknown preset, non-object, missing key, and extra keys rejected.
- `ThemeMotion` unit tests: known preset returned; unknown/absent/non-array returns `null`.
- Renderer tests: a theme array with a valid motion object renders `data-motion-preset`; the actual Purnama theme and fixtures render no motion attribute.
- Layout test: invitation HTML references the built `resources/js/public.ts` entry.
- Gate: Pint, PHPStan, full PHPUnit suite, `npm run check`, `npm run types:check`, `npm run build`, theme validation, and dependency audits.
- Smoke: serve the built app, render the theme fixture or an invitation, and confirm the public entry loads, no console error occurs, and reduced-motion emulation leaves content static. Because no catalog theme selects a preset in INV-13, the visual result is unchanged; the JS path is exercised by the fixture/test harness where possible.

## What is left to the builder

- Exact temp-directory fixtures for validator tests.
- Whether to test the compiled Vite manifest or the rendered script tag for the layout assertion.
- Bundle measurement numbers after the adapter becomes reachable from an entry point.
