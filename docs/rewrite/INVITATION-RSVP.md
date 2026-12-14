# Invitation RSVP contract

Public RSVP for a single invitation, delivered as a server-rendered form and
wishes wall. The form must work without JavaScript; JavaScript may only
enhance it.

## Entry points

- `GET /{slug}` renders the invitation. Published, started, unexpired
  invitations load the public wishes wall. A valid `g` token still
  personalizes the page and prefills the form.
- `POST /{slug}/rsvp` accepts the form. The route is limited to 5 requests per
  hour per invitation slug + client IP. The invitation is resolved from the
  slug only; tenant, invitation, or app ids in the body are ignored.
- `preview` renders the RSVP section without an active form and never accepts
  submissions.

## Request rules

- `name`: required, 2–100 characters after control characters and tags are
  stripped. Family names may contain `&`, dots, apostrophes, and parentheses.
- `phone`: optional. Non-digits are removed before validation/store; a supplied
  phone must contain 8–16 digits. Empty becomes `null`.
- `attendance`: required, `hadir` or `tidak_hadir`.
- `guest_count`: optional integer, 1 up to the invitation's `rsvp_max_pax`
  (default 5, capped 1–20). Stored as `0` when attendance is `tidak_hadir`.
- `message`: optional, up to 500 characters after tag/control stripping.
- `show_in_wall`: optional boolean; checked = shown.
- `website`: honeypot. Any non-empty value returns the normal success redirect
  without storing anything.

After a valid `g` token resolves on `GET /{slug}`, the guest id is remembered in
the session for that invitation. The form does not repeat the token in HTML;
`POST` reads the guest from the session, scoped to the invitation. An invalid or
cross-invitation token is treated as no token and stores nothing in the session.

Validation failures redirect back with field errors. Success redirects to
`/{slug}#rsvp` with a flash status.

## Persistence

`invitation_rsvps` stores the RSVP: invitation, optional guest, normalized name,
normalized phone, attendance, guest count, message, wall visibility, hidden
flag, client IP, and timestamps. Contact data is never projected into the
public page.

Database invariants:

- `guest_id` is unique, so one guest has at most one RSVP.
- `guest_id` is nulled when its guest is deleted; the RSVP stays.
- Rows are scoped by `invitation_id` at every read and write.

## Duplicate policy

Submission is one transaction.

1. A valid personal-link session updates that guest's existing RSVP, or
   creates one.
2. Otherwise, a normalized phone updates the latest RSVP in the same
   invitation that has the same phone and **no guest link**.
3. Otherwise a new RSVP is created.

A phone-only submission never changes an RSVP already linked to a guest. This
is stricter than the legacy API, which could reassign a guest-linked RSVP from
phone alone.

## Settings and wall

Settings come from the invitation `settings` content through an allowlist:

- `rsvp_enabled` (default true): when false, submits return 403 and the form is
  hidden.
- `rsvp_deadline` (`YYYY-MM-DD`, optional): the deadline date is still open;
  submissions after that date return 403.
- `rsvp_max_pax`: default 5, clamped 1–20.
- `wishes_wall_enabled` (default true): hides the wall when false.
- `wishes_wall_title`: default `Ucapan & Doa`.

The wall shows at most 100 newest rows for the invitation where
`show_in_wall = true`, `is_hidden = false`, and the message is not empty.
Names and messages are escaped on output.

## Theme and privacy

The shared renderer gains an `rsvp` section. The theme manifest allowlist adds
`rsvp`, and `rw-purnama-pesisir` includes it before `closing` with a version
bump. The section uses the existing invitation section component and keeps the
form usable with CSS only.

RSVP is part of the personalized invitation flow: existing private/no-store,
`noindex`, and `no-referrer` responses stay in force. Logs must not contain
guest names, phone numbers, tokens, or message bodies.

Behind a load balancer or CDN, set `TRUSTED_PROXIES` to its comma-separated
IPs/CIDRs. Without it Laravel reads the proxy address as the client IP, so the
rate limit collapses to one key per invitation and the stored IP is the proxy.

## Acceptance checks

- Blank/invalid fields return 422-equivalent field errors and store nothing.
- The sixth submission per slug + IP in an hour returns 429.
- Token submission updates only that guest; phone-only cannot overwrite a
  guest-linked RSVP; repeat phone updates the unlinked row.
- Cross-invitation tokens are ignored and cannot read or update the other
  invitation.
- Honeypot submissions create no row but look successful.
- Disabled RSVP and past deadline return 403; preview has no active form.
- Hidden/empty wishes never appear; guest contact fields and tokens never
  appear; names/messages are escaped.
