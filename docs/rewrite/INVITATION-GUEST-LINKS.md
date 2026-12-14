# Guest link and personalization contract

Each invitation guest can receive a personal URL with a random 40-character `g` token. The token is shown only when issued; the database stores only its SHA-256 hash. Rotating the link replaces the hash and invalidates the previous URL. Resolution always scopes the hash to the current invitation.

- A valid link shows the guest's stored name. `?to=` remains a plain greeting fallback, stripped of tags/control characters and capped at 80 characters; it is never stored.
- Invalid or cross-invitation tokens do not reveal whether a guest exists. They resolve as an ordinary invitation and fall back to the sanitized `to` greeting if present.
- A valid, non-preview token increments the guest's open count and sets `opened_at` once. `ud_frame=1` suppresses duplicate tracking for embedded loads. No guest name or token is sent to application logs.
- Any URL containing `g` or `to`, plus authenticated previews, receives `noindex`, `no-referrer`, and `private, no-store` response handling. Canonical URLs omit personal query parameters.
- Guest contact fields and tokens are never included in the public page view model. Only the display name is projected for the greeting.

The dashboard that creates, rotates, or sends a personal link must authorize the invitation's tenant before calling the link service. Plaintext tokens must be returned once to the authorized caller and never persisted.
