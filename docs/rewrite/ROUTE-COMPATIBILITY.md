# Public route compatibility inventory

Source-level snapshot from the legacy `.htaccess` files and public PHP entry points. This records code behavior, not live traffic or production web-server configuration.

## Invitation, booking, invoice, and preview routes

| Public URL | Rewrite / input | Observed behavior and response codes |
| --- | --- | --- |
| `app.go-undangan.id/` | `index.php` with no `app` query | Redirects to `/admin/` with 302. |
| `app.go-undangan.id/{slug}[/?query]` | Rewrites to `index.php?app={slug}` and preserves query via QSA. `slug` is lowercase alphanumeric/underscore/hyphen, 2–60 chars, alphanumeric at both ends. | Current slug renders the invitation. Old slug redirects 301 to the new slug and preserves other query values. Missing/deleted/inactive app returns 404; expired invitation returns 410; future/inactive invitation returns 403; server exception returns 500; unavailable base template returns 503. Draft preview is available to the owner or superadmin session. |
| `app.go-undangan.id/booking` | Rewrites to `booking.php`; no `f` parameter lists active forms. | Public booking landing/form. |
| `app.go-undangan.id/booking/{form-slug}` | Rewrites to `booking.php?f={form-slug}`; form slug is lowercase alphanumeric/hyphen, 1–59 chars. | Unknown form sets 404. `t` selects tracking and `cek` selects status lookup when no form slug; booking submission is handled by the same entry point. |
| `app.go-undangan.id/invoice?t={token}` | Rewrites to `invoice.php`, preserving query. | Valid public token renders invoice. Invalid/missing token returns 404; repeated invalid-token guesses return 429. Payment paths also use 400 (no payment needed), 429 (payment throttled), 502 (gateway failure), and 503 (online payment unavailable). Response is `no-store`, private, `noindex`, and `no-referrer`. |
| `app.go-undangan.id/demo.php?t={template}` | Direct PHP preview; optional `studio=draft|edit`, `preview_template` for authorized preview. | Unknown or unavailable template returns 404. Studio editor preview requires superadmin/designer authorization. |
| `app.go-undangan.id/studio-asset.php?o={relative-key}` | Serves built-in replacement when a Studio override exists. | Missing/unsupported asset returns 404; matching ETag returns 304; otherwise image response. |

The root `.htaccess` excludes real files/directories and system prefixes before applying slug rewriting. It blocks direct access to implementation, install, cron, upload, and backup paths with 403. Explicitly preserve the guest personalization query (`to`) when implementing canonical redirects.

## Marketing site URLs

The `go-undangan.id/` directory is a separate static marketing site. Its `.htaccess` normalizes `/index(.html)` to `/`, redirects old blog-detail and direct blog PHP URLs to clean routes, removes `.html`, removes trailing slashes for non-directories, and maps `/blog`, `/blog/{slug}`, and `/sitemap-blog.xml` to server-rendered PHP. These public redirects use 301. Static page names include `about`, `contact`, `pricing`, `templates`, `login`, `kebijakan-privasi`, `kebijakan-refund`, and `syarat-ketentuan`; `robots.txt` and `sitemap.xml` are direct assets.

## Compatibility boundaries

- Browser-facing API routes and webhooks are inventoried separately in [DISCOVERY-INVENTORY.md](DISCOVERY-INVENTORY.md); this document covers public page URLs only.
- Redirect destinations, status codes, query preservation, and noindex behavior must be retained or explicitly retired. No 410 route is to be silently replaced by 404.
- The route table is derived from repository source. Live status checks, custom-host aliases, CDN caching, and actual redirect chains still require staging/production verification.
