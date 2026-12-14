# Invitation media contract

Media sections are optional: a section is omitted entirely when its data is empty, invalid, or unsafe. No player, image, or placeholder card is rendered in that case.

## Gallery

- Gallery rows are owned by `invitation_galleries.invitation_id` and are separate from invitation content JSON.
- A public page reads at most 60 photos ordered by `sort_order`, then `id`.
- Only a plain filename is projected. The view model rejects path separators, `..`, and control characters, then builds `/uploads/gallery/{rawurlencoded filename}`.
- `caption` is text, capped at 500 characters, and is always escaped. The fallback alt text is `Foto undangan`.
- Public rendering never exposes storage paths or another invitation's gallery.

## Video

- Settings keys: `video_url`, `video_type` (`youtube` or `file`), `video_placement` (`section` or `hero`), `video_autoplay`.
- `video_url` must be `http(s)`. A YouTube URL is converted to `https://www.youtube-nocookie.com/embed/{11-character-id}` for `youtube.com/watch`, `embed`, `shorts`, `live`, and `youtu.be` forms.
- Direct files are limited to `.mp4`, `.webm`, and `.ogg`, and render with `controls preload="none"`; autoplay, when enabled, is muted.
- Only `section` placement renders in this slice. `hero` placement is preserved for a later cover treatment.

## Music

- Settings keys: `music_url`, `music_title`, `music_artist`, `music_autoplay`.
- `music_url` must be `http(s)`. The shared page renders a native `<audio controls preload="none">`; title and artist are escaped metadata.
- Playback is always an explicit user action. Music never blocks content or starts because of an animation.

## Gifts and wishlist

- `gift_address`, `gift_recipient`, and the `bank_accounts` content section feed the gift section.
- Bank accounts: maximum 10. `account_number` is reduced to digits and capped at 40; the legacy placeholder `1234567890` is dropped. Bank and account name are capped at 50 and 100 characters.
- The gift section appears only when at least one valid account or a non-empty address exists.
- The `wishlist` section holds at most 50 items. `item` is capped at 100, `note` at 300, and `link` must be `http(s)`. Empty rows and the legacy placeholders `Contoh item` / `Contoh item kado` are dropped.
- Bank numbers and wishlist links are displayed as text/links only; no copy button or script is required.

## Maps

Event `maps_url` remains part of the events contract. Only `http(s)` URLs survive; otherwise the map link is omitted.

## Rendering and privacy

- The theme allowlist adds `gallery`, `video`, `music`, `gift`, and `wishlist`; the catalog theme manifest is bumped when those sections are added.
- All captions, names, notes, and metadata are escaped by Blade. Stored content is never executed as HTML or JavaScript.
- Media uses lazy loading or `preload="none"` so optional assets do not delay the page.
- Preview and personalized pages keep the existing noindex/no-store/no-referrer behavior.
- The page remains usable without JavaScript; no theme-supplied script is loaded.

## Acceptance

- A published invitation with valid gallery/video/music/gift/wishlist data renders each section with escaped content.
- Missing or unsafe data omits the section instead of rendering an empty or broken shell.
- Cross-invitation gallery rows never appear.
- The theme validator accepts the five new sections, and the public build still publishes the theme assets.
