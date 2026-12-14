# Invitation sharing and calendar contract

Public invitation pages expose share metadata and a downloadable calendar feed without leaking guest identity or private invitation state.

## Open Graph and Twitter metadata

- `og:type` is `website`.
- `og:title` and `twitter:title` use the public invitation title already shown on the page.
- `og:description` and `twitter:description` use `Undangan pernikahan {couple names}.` when couple names exist, otherwise `Undangan digital Go Undangan.`
- `og:url` is the canonical public invitation URL and is omitted for previews.
- `og:image` and `twitter:image` use the allowlisted `settings.og_image` first, then the first public gallery image. Unsafe or absent images are omitted.
- `twitter:card` is `summary_large_image` when an image is present, otherwise `summary`.
- Guest names, guest tokens, `to` greetings, and other personalized query state never appear in share metadata. Personalized and preview pages keep `noindex,nofollow` and `private, no-store`.

## Sitemap

- `GET /sitemap.xml` lists only live published invitations: published status, `published_at` reached, start date absent or reached, and expiry absent or future.
- Each entry contains the canonical invitation URL and `lastmod` when an update time exists.
- Draft, future, expired, and personalized URLs are never listed.

## Calendar feed

- `GET /{slug}/ics` returns all valid events. `?event=akad` or `?event=resepsi` returns only that event.
- Only live published invitations are eligible. Missing invitations, non-live invitations, and invitations without valid events return `404` with `Jadwal acara belum tersedia.`
- The feed is RFC 5545 text: CRLF line endings, escaped `\`, `;`, `,`, and newlines, and lines folded at 75 UTF-8-safe bytes.
- `DTSTART` and `DTEND` use the invitation timezone: `WIB` → `Asia/Jakarta`, `WITA` → `Asia/Makassar`, `WIT` → `Asia/Jayapura`; default `Asia/Jakarta`.
- Each event includes a stable UID, UTC `DTSTAMP`, summary, optional location, description with invitation URL and optional map link, invitation URL, and a one-day reminder.
- The response is an attachment named `undangan-{slug}[-{event}].ics` with `text/calendar; charset=utf-8` and a one-hour public cache.

## Compatibility

The public markup remains server-rendered and works without JavaScript. Sharing metadata and calendar downloads do not change the invitation lifecycle, RSVP, gallery, or theme contracts.
