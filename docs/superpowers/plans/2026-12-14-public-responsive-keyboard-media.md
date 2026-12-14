# Public Invitation Responsive, Keyboard, and Media Hardening Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Harden the server-rendered public invitation for small phones, keyboard users, reduced-motion preferences, and expensive media without adding JavaScript or changing the invitation contract.

**Architecture:** Refine the single public stylesheet (`resources/css/public.css`), the public layout landmark, and the existing Blade media markup. Cover the markup contract with feature tests; cover CSS declarations with a focused source-contract test and verify actual layout with the existing theme fixtures at 320/375/768/1280.

**Tech Stack:** Laravel 13, Blade, Pixi/PHPUnit feature tests, vanilla CSS (Vite-built), existing `theme:fixtures` command.

**Spec:** `docs/superpowers/specs/2026-12-14-public-responsive-keyboard-media-design.md`

## Global Constraints

- Only `resources/css/public.css` styles public pages; no arbitrary theme JavaScript; no new JS entry.
- Content and controls must work without JavaScript and without animation.
- No guest name, guest token, or personalized state may appear in new tests or markup.
- Keep all existing section markers, `data-theme`, canonical/robots behavior, RSVP, share metadata, sitemap, and ICS unchanged.
- Touch targets ≥ 44 px (`2.75rem`) on coarse pointers.
- No autoplay is added; audio and file video keep `preload="none"`; gallery stays lazy/async and below-the-fold priority low; cover stays priority high with dimensions.
- Do not touch or commit `app.go-undangan.id/`, `go-undangan.id/`, `opencode.json`.

## Review Focus

- Long unbroken names, emails, addresses, bank numbers, and URLs must not widen the page at 320 px.
- Skip link must move focus into a programmatically focusable `<main>`; no positive tabindex or autofocus traps.
- Reduced-motion preference must disable smooth scrolling and transitions without hiding content.
- Below-the-fold gallery images must not compete with the cover; video/audio must not fetch media eagerly.
- Mobile layout must remain one column and keep 44 px touch targets; no personalization leak in tests.

---

### Task 1: Keyboard landmark and touch targets

**Files:**
- Modify: `rewrite/resources/views/layouts/public.blade.php`
- Modify: `rewrite/resources/css/public.css`
- Test: `rewrite/tests/Feature/Http/Controllers/PublicInvitationControllerTest.php`

**Interfaces:**
- Produces: `<main id="main-content" tabindex="-1">` and `.gu-rsvp-choices label`/`.gu-rsvp-check` minimum target height, consumed by Tasks 2–3.

- [ ] **Step 1: Write the failing accessibility test**

Add to `PublicInvitationControllerTest`:

```php
public function test_public_page_is_keyboard_friendly_and_touch_sized(): void
{
    $invitation = $this->invitation();

    $response = $this->get(route('invitation.show', ['slug' => $invitation->slug]));

    $response->assertOk()
        ->assertSee('<main id="main-content" tabindex="-1">', false)
        ->assertSee('class="skip-link" href="#main-content"', false);

    $html = (string) $response->getContent();
    $this->assertDoesNotMatchRegularExpression('/tabindex="[1-9][0-9]*"/', $html);
    $this->assertStringNotContainsString('autofocus', $html);
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `php artisan test tests/Feature/Http/Controllers/PublicInvitationControllerTest.php --filter=keyboard_friendly --compact`
Expected: FAIL because `<main>` has no `tabindex="-1"`.

- [ ] **Step 3: Implement the landmark and target sizing**

In `layouts/public.blade.php`, change `<main id="main-content">` to `<main id="main-content" tabindex="-1">`.

In `public.css`, after the `.gu-rsvp-choices label, .gu-rsvp-check` rule, add:

```css
@media (pointer: coarse) {
    .gu-rsvp-choices label,
    .gu-rsvp-check {
        min-height: 2.75rem;
    }
}
```

- [ ] **Step 4: Run the test to verify it passes**

Run: `php artisan test tests/Feature/Http/Controllers/PublicInvitationControllerTest.php --filter=keyboard_friendly --compact`
Expected: PASS (1 test, ≥5 assertions).

- [ ] **Step 5: Commit**

```bash
git add rewrite/resources/views/layouts/public.blade.php rewrite/resources/css/public.css rewrite/tests/Feature/Http/Controllers/PublicInvitationControllerTest.php
git commit -m "Add keyboard landmark and touch target sizing"
```

---

### Task 2: Responsive overflow and small-phone layout

**Files:**
- Modify: `rewrite/resources/css/public.css`
- Test: `rewrite/tests/Feature/Support/PublicStylesheetTest.php` (create)

**Interfaces:**
- Consumes: the public CSS entry is still `resources/css/public.css`.
- Produces: 480 px breakpoint, `min-width: 0` grid cards, and long-content wrapping used by the visual fixture review.

- [ ] **Step 1: Write the failing stylesheet contract test**

Create `rewrite/tests/Feature/Support/PublicStylesheetTest.php`:

```php
<?php

namespace Tests\Feature\Support;

use Tests\TestCase;

class PublicStylesheetTest extends TestCase
{
    public function test_public_stylesheet_keeps_small_phone_and_overflow_guards(): void
    {
        $css = (string) file_get_contents(resource_path('css/public.css'));

        $this->assertStringContainsString('@media (max-width: 480px)', $css);
        $this->assertStringContainsString('@media (pointer: coarse)', $css);
        $this->assertStringContainsString('min-width: 0;', $css);
        $this->assertStringContainsString('overflow-wrap: anywhere;', $css);
        $this->assertStringContainsString('max-width: 640px', $css);
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `php artisan test tests/Feature/Support/PublicStylesheetTest.php --compact`
Expected: FAIL because the 480 px breakpoint and a general `min-width: 0` guard are absent.

- [ ] **Step 3: Implement the responsive guards**

In `public.css`:

- Add `min-width: 0;` and `overflow-wrap: anywhere;` to `.gu-gallery-item img` and `.gu-gift-card`; add `min-width: 0;` to `.gu-couple-card`, `.gu-event-card`, `.gu-wishlist-item`, and `.gu-gallery-item`.
- Ensure `.gu-personal-greeting`, `.gu-couple-card h3`, `.gu-event-card h3`, `.gu-event-card p`, and `.gu-event-time` include `overflow-wrap: anywhere;`.
- Add after the existing 640 px block:

```css
@media (max-width: 480px) {
    .gu-invitation-cover,
    .gu-invitation-section {
        padding-right: 1rem;
        padding-left: 1rem;
    }

    .gu-gift-accounts,
    .gu-wishlist {
        grid-template-columns: 1fr;
    }
}
```

- [ ] **Step 4: Run the test to verify it passes**

Run: `php artisan test tests/Feature/Support/PublicStylesheetTest.php --compact`
Expected: PASS (1 test, 5 assertions).

- [ ] **Step 5: Commit**

```bash
git add rewrite/resources/css/public.css rewrite/tests/Feature/Support/PublicStylesheetTest.php
git commit -m "Harden public layout for small phones and long content"
```

---

### Task 3: Media loading and playback attributes

**Files:**
- Modify: `rewrite/resources/views/invitations/sections/gallery.blade.php`
- Modify: `rewrite/resources/views/invitations/sections/video.blade.php`
- Modify: `rewrite/tests/Feature/Http/Controllers/PublicInvitationControllerTest.php`

**Interfaces:**
- Produces: gallery `fetchpriority="low"`, file video `preload="none"` + unconditional `playsinline`, cover dimensions/priority unchanged and asserted.

- [ ] **Step 1: Write the failing media test**

Add to `PublicInvitationControllerTest`:

```php
public function test_public_page_defers_below_the_fold_media(): void
{
    $invitation = $this->invitation();

    $response = $this->get(route('invitation.show', ['slug' => $invitation->slug]));

    $response->assertOk()
        ->assertSee('src="'.route('invitation.show', ['slug' => $invitation->slug]).'"', false)
        ->assertSee('class="gu-cover-ornament"', false)
        ->assertSee('width="104"', false)
        ->assertSee('height="104"', false)
        ->assertSee('fetchpriority="high"', false)
        ->assertSee('loading="lazy" decoding="async"', false)
        ->assertSee('fetchpriority="low"', false)
        ->assertSee('<audio controls preload="none"', false)
        ->assertSee('title="Video undangan"', false);
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `php artisan test tests/Feature/Http/Controllers/PublicInvitationControllerTest.php --filter=defers_below_the_fold_media --compact`
Expected: FAIL because gallery images have no `fetchpriority="low"`.

- [ ] **Step 3: Implement the media attributes**

In `gallery.blade.php`, add `fetchpriority="low"` to each `<img>` after `decoding="async"`.

In `video.blade.php`, make file video `preload="none"` and `playsinline` unconditional:

```blade
<video class="gu-video-player" controls preload="none" playsinline @if ($video['autoplay']) autoplay muted @endif>
```

- [ ] **Step 4: Run the test to verify it passes**

Run: `php artisan test tests/Feature/Http/Controllers/PublicInvitationControllerTest.php --filter=defers_below_the_fold_media --compact`
Expected: PASS (1 test).

- [ ] **Step 5: Commit**

```bash
git add rewrite/resources/views/invitations/sections/gallery.blade.php rewrite/resources/views/invitations/sections/video.blade.php rewrite/tests/Feature/Http/Controllers/PublicInvitationControllerTest.php
git commit -m "Defer below-the-fold media work"
```

---

### Task 4: Full gate, fixture review, bookkeeping

**Files:**
- Modify: `docs/rewrite/TASKS.md:60`
- Docs: `docs/superpowers/specs/2026-12-14-public-responsive-keyboard-media-design.md` (status), this plan's checkboxes.

**Interfaces:**
- Consumes: all prior tasks.

- [ ] **Step 1: Run the full gate**

Run from `rewrite/`:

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

Expected: formatting clean, PHPStan 0 errors, all tests pass, npm checks/build clean, 1 theme manifest valid, audits clean.

- [ ] **Step 2: Render fixtures and inspect responsive states**

```bash
CACHE_STORE=array php artisan theme:fixtures
php artisan serve
```

Open `http://localhost:8000/theme-fixtures/index.html` at 320, 375, 768, and 1280 px. Confirm: no horizontal scroll, one-column cards at ≤640, 44 px touch targets, visible focus when tabbing, no gallery/video eager loading, and reduced-motion disables smooth scrolling.

- [ ] **Step 3: Commit the tick**

Change `docs/rewrite/TASKS.md:60` `- [ ] **INV-12 P1**` to `- [x] **INV-12 P1**`; set the spec status to implemented; tick this plan's boxes.

```bash
git add docs/rewrite/TASKS.md docs/superpowers/specs/2026-12-14-public-responsive-keyboard-media-design.md docs/superpowers/plans/2026-12-14-public-responsive-keyboard-media.md
git commit -m "Mark responsive and media task complete"
```

- [ ] **Step 4: Push and watch CI**

```bash
git push origin main
gh run list --commit HEAD --limit 2
gh run watch <run-id> --exit-status
```

Expected: `Rewrite CI` conclusion `success`; report the run URL.
