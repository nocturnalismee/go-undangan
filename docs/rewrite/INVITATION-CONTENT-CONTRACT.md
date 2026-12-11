# Invitation content contract

Rewrite invitation content is stored as one JSON payload per `(invitation_id, section)` in `invitation_contents`. The invitation owns the rows, and deleting the invitation cascades to its content. This target schema is separate from the legacy `content` table and does not import customer records.

## Legacy payload mapping

The legacy renderer reads section JSON by invitation (`app_id`) and uses these principal sections:

| Legacy section | Payload keys consumed by the rewrite view model |
| --- | --- |
| `couple` | `groom` and `bride`, each with `name`, `full_name`, `bio`, `photo`, and `instagram` strings |
| `family` | `groom_family` and `bride_family` arrays, preserved as structured data |
| `events` | `akad` and `resepsi`; `date`, `time_start`, `time_end`, `title`, `venue`, `address`, `maps_url`, and `note` |
| `settings` | `site_title`, `template`, `timezone`, `dress_code`, and `livestream_url`; theme-specific settings remain separate work for the theme registry |

The view model normalizes absent or non-array section payloads to empty data, supplies event labels when the legacy title is blank, and discards map URLs unless they use HTTP or HTTPS. It does not execute or render HTML from stored content. Blade output must remain escaped. Unknown legacy sections are not included in the public view model.

Gallery rows and guest/RSVP data have their own ownership and privacy contracts; they are not folded into invitation content JSON.
