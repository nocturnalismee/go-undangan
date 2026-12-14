# Invitation RSVP Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a server-rendered RSVP form and wishes wall to published invitations, with validation, rate limiting, duplicate handling, tenant/invitation scoping, and privacy-safe output.

**Architecture:** A `POST /{slug}/rsvp` endpoint resolves the invitation from the slug, loads RSVP settings through the existing allowlisted view-model, validates and normalizes input, and delegates persistence to an `InvitationRsvpService` transaction. The public GET loads the newest visible wishes and the theme's new `rsvp` section renders the form and wall without JavaScript. Guest identity from a valid personal link is carried in the session, never repeated as a token in the form HTML.

**Tech Stack:** Laravel 12 / PHP 8.5, Blade, PHPUnit, SQLite, Laravel rate limiter, PHPStan level 7, Pint.

**Spec:** `docs/rewrite/INVITATION-RSVP.md`

## Global Constraints

- Invitation is resolved from `slug` only; never accept tenant, invitation, or app ids from the request body.
- All reads and writes are scoped by `invitation_id`; a guest must belong to that invitation.
- `guest_id` is unique: at most one RSVP per guest.
- Phone-only dedupe updates only rows with `guest_id IS NULL`; it never overwrites a guest-linked RSVP.
- RSVP submits are limited to 5 per hour per slug + client IP.
- Disabled RSVP or a past `rsvp_deadline` returns 403; unpublished/not-started returns 403; expired returns 410; unknown slug returns 404.
- The form and wall must work without JavaScript and escape all names/messages.
- The personal-link token must not appear in the page HTML.
- Theme manifest `version` bumps 1 → 2 and the section allowlist gains `rsvp`.
- Logs must not include names, phone numbers, tokens, or message bodies.
- Use `test_` snake_case tests, `LazilyRefreshDatabase`, and response + database assertions.

## Review Focus

- Names containing only tags/control characters must not persist as blank; long family names cap at 100 and remain escaped.
- Phone input such as `+62 812-3456-7890`, spaces, dots, or dashes must normalize to 8–16 digits or be rejected.
- Repeat submissions: session guest updates one row; same phone without a guest updates the unlinked row; a phone matching a guest-linked row creates a separate unlinked row.
- Closed states: disabled, past deadline, draft, future start, expired, and preview must reject or hide the active form.
- Wishes: hidden rows, empty/whitespace messages, and XSS payloads must never leak or render executable markup; rate limit keys must isolate invitations.

---

### Task 1: RSVP schema, enum, and relations

**Files:**
- Create: `rewrite/database/migrations/2026_12_14_000000_create_invitation_rsvps_table.php`
- Create: `rewrite/app/Enums/RsvpAttendance.php`
- Create: `rewrite/app/Models/InvitationRsvp.php`
- Modify: `rewrite/app/Models/Invitation.php`
- Modify: `rewrite/app/Models/InvitationGuest.php`
- Test: `rewrite/tests/Feature/Http/Controllers/PublicInvitationControllerTest.php`

**Interfaces:**
- Produces: `RsvpAttendance::Hadir` / `::TidakHadir`; `Invitation::rsvps(): HasMany`; `InvitationGuest::rsvp(): HasOne`; `InvitationRsvp` fillable/casts.

- [ ] Write a failing test that creates an `InvitationRsvp` for an invitation and asserts the `invitation`, `guest`, and inverse relations plus integer/boolean/datetime casts.
- [ ] Run it and confirm it fails because the model/table do not exist.
- [ ] Add the migration, enum, model, and relations; keep the `guest_id` unique constraint and invitation/created + invitation/phone indexes.
- [ ] Run the test; expect pass.

### Task 2: Settings projection and wishes query

**Files:**
- Modify: `rewrite/app/Support/InvitationViewModel.php`
- Create: `rewrite/app/Support/InvitationRsvpService.php`
- Test: `rewrite/tests/Feature/Http/Controllers/PublicInvitationControllerTest.php`

**Interfaces:**
- Produces: `InvitationViewModel::settings(Invitation $invitation): array` with `rsvp_enabled`, `rsvp_deadline`, `rsvp_max_pax`, `wishes_wall_enabled`, `wishes_wall_title`; `InvitationRsvpService::wishes(Invitation $invitation): Collection`.
- `make()` keeps its existing keys and uses the same settings mapping.

- [ ] Write failing tests for default settings, boolean/date/pax coercion, and a wall query that excludes hidden, unchecked, empty, and whitespace-only messages while ordering newest first.
- [ ] Run them; expect failure.
- [ ] Implement the settings allowlist and `wishes()` query.
- [ ] Run them; expect pass.

### Task 3: Submit endpoint, validation, and duplicate policy

**Files:**
- Modify: `rewrite/app/Support/InvitationRsvpService.php`
- Modify: `rewrite/app/Http/Controllers/PublicInvitationController.php`
- Modify: `rewrite/routes/web.php`
- Test: `rewrite/tests/Feature/Http/Controllers/PublicInvitationControllerTest.php`

**Interfaces:**
- Produces: `InvitationRsvpService::normalizePhone(mixed $value): ?string`; `InvitationRsvpService::submit(Invitation $invitation, ?InvitationGuest $guest, array<string,mixed> $data, ?string $ip, int $maxPax): InvitationRsvp`; route `invitation.rsvp`; controller `storeRsvp(Request $request, string $slug): RedirectResponse`.
- Session key: `invitation_guest.{invitationId}` set only by a valid personal-link GET.

- [ ] Write failing tests for a valid submit, validation errors, normalized phone, non-attending count 0, guest-session update, unlinked phone update, and phone-only not overwriting a guest-linked row.
- [ ] Run them; expect 404/route failures.
- [ ] Implement the route, controller gate, validation, sanitization, transaction, duplicate policy, honeypot, and success flash.
- [ ] Run them; expect pass.

### Task 4: Rate limit and closed states

**Files:**
- Modify: `rewrite/app/Providers/AppServiceProvider.php`
- Modify: `rewrite/app/Http/Controllers/PublicInvitationController.php`
- Test: `rewrite/tests/Feature/Http/Controllers/PublicInvitationControllerTest.php`

**Interfaces:**
- Produces: named limiter `invitation-rsvp`, 5 per hour keyed by lowercased slug + IP; `storeRsvp` 403 for disabled/deadline, 403/410 for gate failures.

- [ ] Write failing tests for the sixth submit returning 429 with only 5 rows, disabled settings, past deadline, draft, future start, expired, unknown slug, and preview form suppression.
- [ ] Run them; expect failures on limit/status.
- [ ] Register the limiter and attach `throttle:invitation-rsvp`; enforce settings gates before validation/storage.
- [ ] Run them; expect pass.

### Task 5: Theme section, form, wall, and styles

**Files:**
- Create: `rewrite/resources/views/invitations/sections/rsvp.blade.php`
- Modify: `rewrite/resources/views/invitations/theme.blade.php` only if variables need passing
- Modify: `rewrite/app/Http/Controllers/PublicInvitationController.php` to pass `rsvpActionUrl` and `wishes`
- Modify: `rewrite/resources/themes/rw-purnama-pesisir/theme.json`
- Modify: `rewrite/app/Support/ThemeManifestValidator.php:148`
- Modify: `rewrite/resources/css/public.css`
- Test: `rewrite/tests/Feature/Http/Controllers/PublicInvitationControllerTest.php`

**Interfaces:**
- View variables: `$invitation`, `$wishes`, `$rsvpActionUrl`, `$isPreview`.
- The section renders no active form in preview; hidden/empty wishes never render; names/messages use escaped output.

- [ ] Write failing render tests: form fields and action, preview has no active form, visible wish appears, hidden/empty wishes do not, and stored XSS is escaped.
- [ ] Run them; expect missing section/markup failures.
- [ ] Add the section, pass wishes/action, register `rsvp` in the manifest and validator, bump version to 2, add CSS.
- [ ] Run them; expect pass.

### Task 6: Privacy and tenant scope regressions

**Files:**
- Test: `rewrite/tests/Feature/Http/Controllers/PublicInvitationControllerTest.php`

- [ ] Write failing tests that a valid personal-link GET keeps the token out of HTML, a cross-invitation token never attaches a guest to another invitation's RSVP, and a guest phone/notes never appear in the page.
- [ ] Run them; expect any leaks to fail.
- [ ] Fix leaks by using the session guest id and the existing escaped projection.
- [ ] Run them; expect pass.

### Task 7: Full verification, commit, CI, task tick

- [ ] Run `vendor/bin/pint --format agent` on changed PHP files.
- [ ] Run `vendor/bin/phpstan analyse --memory-limit=1G --no-progress`.
- [ ] Run `php artisan test --compact`.
- [ ] Run `npm run check`, `npm run types:check`, `npm run build`, `php scripts/validate-themes.php`.
- [ ] Run `composer audit --locked` and `npm audit --omit=dev --audit-level=high`.
- [ ] Commit the implementation and contract doc; push to `origin/main`.
- [ ] Watch the `Rewrite CI` run for that commit until it completes successfully.
- [ ] Tick `INV-08` in `docs/rewrite/TASKS.md`, commit, push, and watch the second CI run.
- [ ] Report exact command output and run URLs.
