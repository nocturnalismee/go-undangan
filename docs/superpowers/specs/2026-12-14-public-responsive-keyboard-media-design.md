# Public invitation responsive, keyboard, and media hardening — design

Status: implemented.

## Intent

Make the server-rendered invitation page hold up on small phones, with keyboard and assistive technology, and with expensive media, without adding JavaScript or changing the public contract. INV-12 in `docs/rewrite/TASKS.md` asks for responsive/mobile, reduced motion, keyboard, and media optimization. The page already renders without JavaScript; this work closes the remaining gaps inside `resources/css/public.css`, the public layout, and the media markup.

## Goals

- No horizontal overflow at 320 px and 375 px, including long names, addresses, bank numbers, and captions.
- Comfortable touch targets and spacing on phones; desktop layout unchanged.
- Predictable keyboard flow: skip link moves focus into `<main>`, focus is always visible, no focus traps.
- Reduced-motion preference honored by all current CSS motion; no animation required to read content.
- Media markup reserves space, defers below-the-fold work, and avoids unnecessary autoplay/preload.
- Markup contract covered by feature tests; CSS changes verified with the existing theme fixtures and manual checks at 320/375/768/1280.

## Non-goals

- No image derivative pipeline (thumbnails, `srcset`, WebP/AVIF conversion, queue jobs) — deferred because it changes uploads, storage, and the gallery data model.
- No new JavaScript, lightbox, dialog, carousel, or focus-trap widget.
- No redesign of the invitation theme; existing tokens and section order stay.
- No change to RSVP, sharing/metadata, sitemap, or ICS behavior.
- No legacy theme work; retired themes remain unrendered.

## Constraints

- The only public stylesheet remains `resources/css/public.css`; no arbitrary theme JavaScript.
- Content and controls must work without JavaScript and without animation.
- No guest name, token, or personalized state may leak into new markup, metadata, or tests.
- Existing section markers and test assertions must keep working; changes are additive/refining.
- `prefers-reduced-motion` fallback must stay global and must not disable content.

## Approaches considered

1. **Contract hardening only (chosen).** Refine `public.css`, the public layout landmark, and the media attributes already rendered by Blade; cover the markup with feature tests. Small surface, no data or storage changes, keeps the no-JS and public-CSS contracts intact.
2. **Hardening + image derivatives.** Higher impact on payload size, but requires storing dimensions, generating resized variants, exposing them through the gallery model, and queue/storage work; too large for this task and risky for existing legacy filenames.
3. **Hardening + JS interactions (gallery lightbox/video dialog).** Adds keyboard/focus responsibility and a public JS entry for behavior the page does not need; conflicts with the no-JS baseline and the intent of this task.

## Decisions

- **Responsive CSS:** add a 480 px refinement for section/cover padding and a `min-width: 0` rule for every grid card so long content cannot blow out columns; keep one-column grids at ≤640 px. Add `overflow-wrap: anywhere` to headings and event/location text that can contain long tokens.
- **Touch targets:** guarantee at least 44 px height for `.gu-invitation-link`, `.gu-rsvp-submit`, radio/checkbox labels, and focusable form controls on coarse pointers. Native `audio`/`video` controls keep browser defaults.
- **Keyboard/landmarks:** add `tabindex="-1"` to `<main id="main-content">` so the skip link reliably moves focus; keep the global `:focus-visible` outline and add it to the form controls that currently define their own outline. No positive tabindex and no JS.
- **Reduced motion:** keep the global `@media (prefers-reduced-motion: reduce)` reset; specifically ensure `scroll-behavior` is `auto` and transitions/animations are effectively disabled. Since INV-12 adds no motion, this is an audit plus a regression test.
- **Media markup:** gallery images keep `loading="lazy" decoding="async"`; add `fetchpriority="low"` so below-the-fold images do not compete with the cover; keep the cover ornament `width/height` and `fetchpriority="high"`. Video iframes keep `loading="lazy"` and a descriptive `title`; file videos get `playsinline` and `preload="none"` (even without autoplay). Audio keeps `preload="none"` and `controls`. No autoplay is added.
- **Tests:** extend `PublicInvitationControllerTest` (or a focused accessibility feature test) to assert the main landmark, skip link target/focusability, gallery lazy/low-priority attributes, video/audio preload and title, cover image dimensions/priority, external-link `rel`, and the absence of autofocus/positive tabindex. Keep CSS behavior verified by fixture rendering plus manual viewport checks, not brittle string assertions on stylesheet internals.

## What is left to the builder

Exact CSS values at the 480 px breakpoint, the precise selector list for `min-width: 0` and overflow wrapping, and the final test names/assertions. The existing visual fixture command (`theme:fixtures`) and rendered fixture HTML are the inspection surface for the responsive and reduced-motion checks.
