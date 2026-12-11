# Discovery Inventory — Legacy Go Undangan

**Status:** Initial source inventory  
**Scope:** Routes, APIs, roles, schema, and assets in the current PHP application.  
**Hosting:** User confirmed selected hosting is suitable; this inventory does not re-open that assessment.

See [HOSTING-CAPABILITY.md](HOSTING-CAPABILITY.md) for the confirmation and the runtime/deployment values that remain to be recorded during staging.

This document maps what is visible in the repository. Exact production route traffic, installed database drift, API consumer usage, media ownership/broken references, and license approval still need verification where noted. No production database was available in this workspace.

## 1. Routes and entry points

The application is served from `app.go-undangan.id/`. Root `.htaccess` is the route table and blocks direct requests to sensitive directories (`includes/`, `install/`, `cron/`, tools, internal template engine/sections, hidden files, and backup/dump extensions).

| URL / entry | Current behavior |
|---|---|
| `/` | `index.php`; landing/unavailable handling and invitation entry behavior |
| `/{slug}` | Rewrites to `index.php?app={slug}` for public invitation SSR; QSA keeps query parameters such as guest personalization (`to`) |
| `/booking`, `/booking/{form-slug}` | Public booking form (`booking.php`) |
| `/invoice?t={token}` | Token-addressed public invoice (`invoice.php`) |
| `/katalog.php` | Product/template catalog page |
| `/demo.php?t={template}` | Template demo/preview entry |
| `/admin/`, `/admin/login.php`, `/admin/logout.php` | Admin dashboard and authentication entry points |
| `/api/*.php` | Internal/public JSON endpoints listed below |
| `/api/v1/*.php` | Versioned integration API |
| `/studio-asset.php?o=...` | Serves a replaced built-in template asset when an override exists |
| `/cron/*.php` | Billing reminders and webhook delivery; direct HTTP path is blocked by root rules, so operational invocation needs confirmation against current deployment configuration |

Slug resolver allows 2–60 lowercase alphanumeric/underscore/hyphen characters with alphanumeric first/last characters. Reserved system paths are excluded before the slug rewrite. `index.php` handles invitation lifecycle/slug resolution; redirects are represented by `slug_redirects`. `demo.php`, invoice, booking, admin, and catalog are direct PHP entry points. See [ROUTE-COMPATIBILITY.md](ROUTE-COMPATIBILITY.md) for public URL/query/redirect and observed response-code details.

### URL / compatibility surface to preserve or explicitly retire

- Invitation slug and guest query/personalization links.
- Invoice token URL `/invoice?t=...`.
- Booking routes and form slugs.
- API endpoints and any integrations consuming them.
- Midtrans/Duitku callback URLs, outbound webhook payloads, and cron invocation.
- Theme/demo/catalog URLs and asset URLs referenced by published invitations.

## 2. API inventory

### Internal/session-authenticated endpoints

Files under `app.go-undangan.id/api/` (excluding `public/` and `v1/`):

- Identity and dashboard: `auth.php`, `dashboard.php`, `users.php`, `apps.php`, `activity.php`.
- Invitation/content: `content.php`, `gallery.php`, `guests.php`, `rsvp.php`, `upload.php`, `ics.php`.
- Booking: `booking_forms.php`, `bookings.php`, `my_bookings.php`, `booking_public.php`.
- Catalog and billing: `products.php`, `cart.php`, `services.php`, `promos.php`, `invoices.php`, `billing_reminders.php`.
- Themes/studio/marketing: `templates.php`, `template_studio.php`, `music.php`, `blog.php`, `portfolio.php`.
- Integrations: `integrations.php`, `mcp.php`, `midtrans_create.php`, `midtrans_webhook.php`, `duitku_create.php`, `duitku_callback.php`.
- Public account flows also present at this level: `public_login.php`, `public_register.php`.

Endpoint behavior is generally selected by HTTP method plus an `action` query value or request body. The exact action, validation, status-code, and permission matrix must be extracted endpoint by endpoint before compatibility contracts are finalized.

See [API-INVENTORY.md](API-INVENTORY.md) for the endpoint families, observed auth/scope boundaries, OpenAPI/MCP coverage, repository consumers, and external-consumer evidence limits.

### Public API endpoints

Under `api/public/`: `blog.php`, `invoice_pay.php`, `portfolio.php`, `templates.php`.

Other public-facing API flows include `booking_public.php`, `public_login.php`, `public_register.php`, `rsvp.php`, and selected public reads/actions in `content.php`, `gallery.php`, `guests.php`, and `ics.php`; each requires per-action auth/rate-limit review.

### Versioned API

`api/v1/` contains `bookings.php`, `clients.php`, `forms.php`, `guests.php`, `invitation.php`, `invoices.php`, `products.php`, and `rsvp.php`. `app.go-undangan.id/docs/openapi.yaml` documents only a subset of this surface (invitation, RSVP, guests, products, bookings, forms, invoices, clients). Confirm spec completeness against source and actual consumers.

### Authentication and integration contracts

- Browser dashboard requests use session cookies and CSRF token on mutating requests.
- API keys are supported through `includes/apikey.php`, scoped to actions, with `apiTargetApp()` determining the target tenant.
- API CORS currently allows any origin and selected auth headers/methods; review whether consumers rely on this before changing it.
- Midtrans and Duitku create/callback routes exist. Webhook endpoints and delivery queue are represented in `webhook_endpoints` / `webhook_deliveries`; scheduled delivery is in `cron/deliver_webhooks.php`.
- MCP endpoint exists at `api/mcp.php`; inventory its active tools and consumers before carrying it over.

## 3. Roles and access boundaries

See [AUTHORIZATION-MATRIX.md](AUTHORIZATION-MATRIX.md) for the role × dashboard capability × endpoint action map, including explicit guards, tenant boundaries, and action-level evidence gaps that must be preserved or resolved before porting.

Role values recognized by the application: `superadmin`, `admin`, `designer`, `client`. `includes/auth.php` provides login/session, role normalization, `requireRole`, `requireSuperadmin`, `requireAppAccess`, and current-user tenant helpers. The role column is also altered by runtime schema code, so this is a current-state model rather than a clean declarative migration.

| Role | Observed/intended scope |
|---|---|
| `superadmin` | Global operations and administration; can switch between global and managed-app mode in dashboard UI |
| `admin` | Internal staff workflows; booking/forms/reminders and other explicitly allowed operational tasks; not implicitly superadmin |
| `designer` | Template Studio editing; current Studio API explicitly allows `superadmin` and `designer`; publish remains restricted by current product policy and needs action-level confirmation |
| `client` | Own invitation, guests/RSVP, services/billing and account; tenant ownership enforced through `app_id`/`requireAppAccess` patterns |
| Public/guest | Only public invitation/booking/invoice and explicitly exposed RSVP/guest-token actions |
| API key | Per-key scopes and target app, independent of browser role |

Observed explicit guards include: billing reminder and booking form endpoints allow `superadmin`/`admin`; booking operations allow these roles with comments distinguishing invoice operations; Template Studio allows `superadmin`/`designer`. Build a complete route/action × role × tenant matrix as the next discovery step; do not infer permission from menu visibility or `app_id` query parameters.

## 4. Schema inventory

See [SCHEMA-INVENTORY.md](SCHEMA-INVENTORY.md) for the source data dictionary, declared indexes, logical relationships, lazy DDL, and installer/migrator/runtime drift.

No standalone `.sql` dump/schema file is present. Initial schema is created by `install/index.php` and `migrate/index.php`; additional tables/columns are created lazily by include helpers at runtime. Treat this as a distributed schema source and reconcile all DDL before Laravel migration design.

### Tables declared in installer/migrator or runtime helpers

**Identity, tenant, invitation:** `users`, `apps`, `content`, `gallery`, `guests`, `rsvp`, `login_attempts`, `slug_redirects`, `rate_limits`.

**Catalog and billing:** `products`, `product_photos`, `cart_items`, `invoices`, `invoice_items`, `invoice_payments`, `invoice_stages`, `payment_attempts`, `app_services`, `promo_codes`.

**Booking/operations:** `booking_forms`, `bookings`, `billing_reminders`, `followup_optouts`, `activity_log`.

**Themes, content, and integrations:** `templates`, `studio_assets`, `studio_layouts`, `music_library`, `web_blog`, `web_portofolio`, `api_keys`, `webhook_endpoints`, `webhook_deliveries`.

The initial scan found **33 distinct table names** across installer, migrator, and runtime DDL. Provider event/reconciliation tables, manual payment destinations/proofs, and other entities in the rewrite PRD are target design additions; they are not all represented by current schema tables.

### Data model notes

- Tenant aggregate is `apps.app_id`; invitation content/settings are section payloads in `content`, with settings/theme fields serialized as JSON.
- Guests and RSVP are separate tenant-scoped data; slug redirect table supports changed invitation slugs.
- Billing centers on `invoices`, items/stages, `invoice_payments`, and `payment_attempts`; attempt and confirmed payment semantics need field-level review.
- Booking has dynamic form definitions (`booking_forms.fields`) and submitted `bookings`; booking proof behavior is separate from invoice payment proof.
- Template Studio uses asset metadata and draft/published JSON layout rows, plus built-in files in template folders.
- Runtime DDL observed for role enum, invoice public tokens, promos, Studio assets/layouts, booking layout, reminders/opt-outs, and package fields. Schema drift and installer-vs-migrator ordering need reconciliation.
- The PRD's target schema starts empty and must use Laravel migrations; no customer/payment record import is planned.

## 5. Theme and asset inventory

See [THEME-INVENTORY.md](THEME-INVENTORY.md) for per-theme files, manifest and preview checksums, source/license evidence, and proposed unique rewrite names/keys. The missing source/license records are documented as unresolved asset clearance, not as permission to reuse.

Repository inventory at scan time:

- 21 template directories contain `theme.json` (current shared-engine manifests).
- 9 template directories contain `template.php` (legacy renderer candidates); the current theme registry recognizes these without `theme.json` as legacy engine entries.
- 13 template directories contain `layout.json`.
- 7 files match license/attribution naming under the template tree; this does not establish that every asset's license/source is documented or approved.
- Shared template engine lives under `templates/_engine/`, with shared sections under `templates/_sections/`; root rules block direct access to these implementation directories.
- Shared frontend resources are under `assets/css`, `assets/js`, `assets/fonts`, `assets/img`, and `assets/music`.
- Upload folders present: `audio`, `blog`, `booking`, `gallery`, `music`, `portfolio`, `products`, `studio`, `templates`, `video` (300 files in this checkout at scan time). This is a filesystem count only; ownership, active references, privacy, broken links, and production parity have not been verified.
- Template Studio built-in overrides are served through `studio-asset.php`; Studio metadata is in `studio_assets`, draft/published layouts in `studio_layouts`.
- The rewrite PRD explicitly makes `theme.json` the only new runtime format, with legacy designs/assets selectively adapted after source/license review; no legacy renderer in rewrite.

### Asset follow-up inventory

The filesystem-only asset report is in [MEDIA-MANIFEST.md](MEDIA-MANIFEST.md), with a per-file static media CSV and a privacy-safe upload-category summary. Upload ownership/references and broken-file checks are still pending a database snapshot, so **DISC-06 remains open**.

The theme manifest/mapping is recorded in [THEME-INVENTORY.md](THEME-INVENTORY.md). Do not copy user uploads into release assets by default.

## 6. Discovery gaps and next work

See [BASELINE-INVENTORY.md](BASELINE-INVENTORY.md) for the result of the available error/performance evidence check; no production baseline was supplied or stored in tracked source.

1. Extract exact route/API action, method, request/response, status, auth, scope, and rate-limit contracts; reconcile OpenAPI and MCP.
2. Build an action-level authorization matrix, including global vs tenant-scoped superadmin mode, designer draft/publish boundary, and guest token behavior.
3. Reconcile all schema DDL and field/index/relationship definitions across installer, migrator, and runtime helpers. Compare to a clean local database only if one can be safely provisioned; no production DB assumed.
4. Enumerate theme assets with checksums and license/source evidence; determine the 21 theme.json themes and legacy renderer set's disposition under PRD's new-name/key requirement.
5. Reconcile upload files against DB references and public/private exposure; identify orphaned or broken file references without exposing personal content.
6. Confirm live API consumers, webhook URLs/events, gateway callback settings, and cron invocation from deployment records/logs when available.

The hosting capability check is considered satisfied per user confirmation; runtime/version details may still be recorded during staging setup if needed for implementation.

See [LAUNCH-COMPATIBILITY.md](LAUNCH-COMPATIBILITY.md) for the selected staging URL, gate-based release timing, URL compatibility policy, and rollback triggers.
