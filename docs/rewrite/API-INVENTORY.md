# API and integration inventory

Source inventory of the legacy PHP API. It records endpoint families, auth model, scope names, and consumers visible in this checkout. It cannot establish whether a key or external consumer is currently active in production.

## Endpoint families

### Session/internal API (`app.go-undangan.id/api/`)

The endpoint is selected by a PHP file; most endpoints dispatch by method plus an `action` query/body field.

| Family | Endpoint files |
| --- | --- |
| Identity/admin | `auth.php`, `dashboard.php`, `users.php`, `apps.php`, `activity.php` |
| Invitation | `content.php`, `gallery.php`, `guests.php`, `rsvp.php`, `upload.php`, `ics.php` |
| Booking | `booking_forms.php`, `bookings.php`, `my_bookings.php`, `booking_public.php` |
| Billing/catalog | `products.php`, `cart.php`, `services.php`, `promos.php`, `invoices.php`, `billing_reminders.php` |
| Themes/content | `templates.php`, `template_studio.php`, `music.php`, `blog.php`, `portfolio.php` |
| Integrations | `integrations.php`, `mcp.php`, `midtrans_create.php`, `midtrans_webhook.php`, `duitku_create.php`, `duitku_callback.php` |
| Public/session account | `public_login.php`, `public_register.php` |

Browser dashboard requests use session auth and CSRF on mutation. Observed guards: `superadmin` for global accounts, products, invoices, activity, music, blog, and portfolio; `superadmin|admin` for booking/form/reminder operations; `superadmin|designer` for Template Studio; client-owned reads/writes use `requireAppAccess` or tenant-bound invitation/guest tokens. Public routes are deliberately mixed into this directory, so the file name alone is not an access contract.

### Public JSON API (`api/public/`)

`blog.php`, `invoice_pay.php`, `portfolio.php`, and `templates.php` are public-facing. `invoice_pay.php` accepts POST for a token-addressed invoice flow. Portfolio/templates expose GET and CORS preflight; individual handlers define allowed methods and statuses. Other public actions include `booking_public.php`, `public_login.php`, `public_register.php`, RSVP, and selected public reads/token actions in invitation endpoints.

### Versioned API (`api/v1/`)

| Endpoint | Methods / scope | Key boundary |
| --- | --- | --- |
| `invitation.php` | GET `invitation:read` | App-scoped or global key; `apiTargetApp()` resolves target. |
| `rsvp.php` | GET `rsvp:read`, POST `rsvp:write` | App-scoped or global key; target invitation is resolved server-side. |
| `guests.php` | GET `guests:read`, write actions `guests:write` | App-scoped or global key; target tenant resolved by key/request contract. |
| `products.php` | GET `products:read`, POST/PATCH `products:write` | Global key only. |
| `bookings.php` | GET `bookings:read`, POST/PATCH/status/invoice `bookings:write` | Global key only; creates/updates booking records. |
| `forms.php` | GET `bookings:read` | Global booking/catalog access. |
| `invoices.php` | GET `invoices:read` | Global key only. |
| `clients.php` | GET `clients:read`, POST `clients:write` | Global key only; clients created by API have no login account. |

Keys use `ud_live_<prefix>_<secret>`; only SHA-256 hash is stored and plaintext is shown once. App keys can have invitation/RSVP/guest scopes. Global superadmin keys may also receive business-wide product, booking, invoice, client, and blog scopes. Missing/invalid credentials return 401, missing scope/target access returns 403, repeated bad-key attempts can return 429, unsupported methods return 405, and CORS preflight returns 204. Successful resource creation commonly returns 201.

## OpenAPI, MCP, consumers, and webhooks

- `app.go-undangan.id/docs/openapi.yaml` documents invitation, RSVP, guests, products, bookings, forms, invoices, and clients, but source-specific actions and error responses still need completeness review against the endpoint implementations.
- `api/mcp.php` implements JSON-RPC initialize/tools-list/tools-call. Its 29 tools are scoped into business summary, products, bookings/forms, invoices, clients, templates, promos, and blog read/write. Tool definitions enforce the same API-key scopes; the AI UI displays connection snippets for Claude Code and Claude Desktop.
- Repository consumers include the admin dashboard's same-origin PHP API calls, public-site calls to public JSON endpoints, `curl` integration snippets, and the AI/MCP connection UI. Live third-party API-key consumers are not discoverable from source; verify the active key registry and consumer owners before retiring routes.
- Inbound Midtrans/Duitku callback endpoints are POST-only; outbound webhook subscriptions and deliveries are stored in `webhook_endpoints` / `webhook_deliveries` and dispatched by `cron/deliver_webhooks.php`. `cron/` is blocked from direct HTTP by root rules. Provider callback signatures/status behavior and actual cron invocation must be verified from provider/deployment configuration.

## Evidence limits

This inventory is based on source and the checked-in OpenAPI document. No production API key table, gateway dashboard, access logs, cron configuration, or external consumer list was available. Method/action/status and role behavior for internal file-dispatched APIs remains branch-specific; retain the endpoint source as the contract until each action is migrated and tested.
