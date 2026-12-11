# Legacy authorization matrix

This is a source-based migration map, not a recommendation to preserve every legacy permission. It records explicit role guards and the tenant/public boundaries visible in this checkout. An endpoint with mixed public and authenticated actions is split where the source establishes a boundary; individual branches without a verified guard are marked for source review rather than inferred from the UI.

## Roles and scope

| Principal | Observed access boundary | Tenant boundary |
| --- | --- | --- |
| `superadmin` | Global operational controls; explicit guard on global users/apps/activity, catalog, invoices, content administration, and selected site content. Can switch the dashboard between global and managed-app mode. | Global only when in global mode; managed-app mode must still resolve and authorize the selected app server-side. |
| `admin` | Staff operations explicitly guarded for booking forms, bookings, and billing reminders. Not a synonym for superadmin. | Operational actions carry an app target; verify target scope in each action before migration. |
| `designer` | Template Studio and template preview/edit surfaces. Studio publish explicitly requires `superadmin`. | Studio assets/layouts are global catalog resources in the observed code; confirm per action before migration. |
| `client` | Own invitation/content, guests, RSVP, services, bookings, integrations, and billing flows where the action accepts a client session. | Session `app_id` is the tenant. `requireAppAccess()` denies mismatched IDs for non-superadmins; invitation and guest-token actions have their own token boundary. |
| Public / guest | Public invitation, booking, invoice-token, registration/login, RSVP/token, and read-only site content actions only where explicitly exposed. | Slug, opaque invoice token, guest token, or public form identifier; never trust a caller-supplied `app_id` as authorization. |
| API key | Versioned API and MCP permissions are granted by per-key scopes. App keys are tenant-bound; global scopes are only available to eligible global keys. | Resolve tenant from the key/authorized resource server-side; query parameters do not grant a tenant. |

## Dashboard pages and actions

The dashboard is delivered by `admin/index.php` and client-side navigation in `assets/js/admin.js`; a visible menu item is not an authorization check. These are the observed capability boundaries to reproduce in route middleware and policies.

| Page / capability | `superadmin` | `admin` | `designer` | `client` | Required enforcement |
| --- | --- | --- | --- | --- | --- |
| Global users, tenants/apps, activity, dashboard-wide administration | Yes | No explicit global grant found | No | No | Server-side superadmin guard; managed-app mode must use an authorized target. |
| Booking queue, booking forms, billing reminders | Yes | Yes | No | No | Explicit `superadmin|admin` guards; tenant/target scope per action. |
| Template Studio edit and preview | Yes | No | Yes | No | Explicit `superadmin|designer` guard; scope asset/layout actions. |
| Template Studio publish | Yes | No | No | No | Explicit superadmin-only action guard, including API calls. |
| Client invitation editor, guests, RSVP, client services and billing | Yes when managing an authorized app | No general grant found | No general grant found | Own tenant only | Session plus tenant ownership policy; guest-token public actions use separate token validation. |
| Site catalog/content administration (products, invoices, promos, music, blog, portfolio) | Yes | No explicit grant found | No except template preview/edit | No | Explicit superadmin guards observed for administrative APIs. Public read endpoints remain public as described below. |
| Login, logout, password/account flows | Session owner; superadmin may administer users | Session owner | Session owner | Session owner | Authentication and CSRF; changing another user's credentials requires an explicit admin policy. |

## Session/internal endpoints

| Endpoint family | Observed roles / actions | Scope and migration rule |
| --- | --- | --- |
| `auth.php`, `public_login.php`, `public_register.php` | Public login/register; authenticated `me`, logout, and own password change. | Own session only. Registration must not grant a privileged role. |
| `users.php`, `apps.php`, `activity.php`, `dashboard.php` | Explicit superadmin guards on global administrative actions. | Global mode is superadmin-only; validate the managed-app target on every scoped action. |
| `booking_forms.php`, `bookings.php`, `billing_reminders.php` | Explicit `superadmin|admin` file-level guards; action branches include save/toggle/duplicate/delete/settings/test for forms. | Re-check each mutation's app target and business permission. Client-facing booking creation/status is handled by public or client endpoints separately. |
| `template_studio.php` | Explicit `superadmin|designer` file-level guard; publish branch is superadmin-only. | Designer may edit drafts; publishing must be checked in the action handler, not only the UI. |
| `templates.php`, `upload.php`, `demo.php` | Designer/superadmin preview/edit paths; upload endpoint has type-specific checks, and template preview is the designer exception. | Do not treat access to one upload type as permission for other upload categories. Public template/demo reads remain separately available. |
| `content.php`, `gallery.php`, `guests.php`, `rsvp.php`, `ics.php` | Mixed client-session and public/token branches. `content.php` has a superadmin administrative branch; guest list mutations and RSVP actions are not uniformly public. | Client writes must bind to the session tenant. Public guest operations must validate scoped tokens, rate limits, and allowed fields per action. |
| `services.php` | Session plus `requireAppAccess()` on the selected app. | Must resolve app ownership before reads or writes. |
| `products.php`, `promos.php`, `invoices.php`, `music.php`, `blog.php`, `portfolio.php` | Explicit superadmin checks on administrative operations; public JSON reads are separate endpoints for blog, portfolio, and templates. | Keep admin mutations behind role checks; public read behavior is limited to the public handlers. Invoice-token access is not a staff role. |
| `integrations.php` | API key create/revoke and webhook endpoint create/update/delete/rotate/test/resend action family. | Credential and endpoint ownership must be checked per action; store only hashed keys, reveal secrets once, audit mutations. Confirm exact role branch before implementing. |
| `cart.php`, `my_bookings.php`, `booking_public.php`, `public/invoice_pay.php` | Client-owned or public checkout/token flows. | Revalidate cart/booking/invoice ownership and price/status server-side; opaque public tokens are scoped capabilities, not role grants. |
| `midtrans_create.php`, `duitku_create.php` | Authenticated payment initiation for the owning invoice/booking flow. | Tenant and invoice ownership required. Provider callback handlers are not user-role endpoints. |
| `midtrans_webhook.php`, `duitku_callback.php` | Provider callbacks; no browser role. | Authenticate provider signature/credentials, verify amount/order, enforce idempotency, and record events before state transition. |
| `mcp.php` | API-key scopes on each of 29 tool definitions. | Enforce key scopes and target tenant at tool execution, not merely at connection setup. |

## Versioned API scopes

| Resource/action | Required scope | Key class / tenant rule |
| --- | --- | --- |
| Invitation read | `invitation:read` | App-scoped or eligible global key; target resolved by `apiTargetApp()`. |
| RSVP read/write | `rsvp:read`, `rsvp:write` | App-scoped or eligible global key; invitation resolves tenant server-side. |
| Guest read/write | `guests:read`, `guests:write` | App-scoped or eligible global key; tenant resolved from authorized key/resource. |
| Products read/write | `products:read`, `products:write` | Global key only. |
| Booking/form read and booking write/status/invoice actions | `bookings:read`, `bookings:write` | Global key only. Forms are read under `bookings:read`. |
| Invoice read | `invoices:read` | Global key only. |
| Client read/create | `clients:read`, `clients:write` | Global key only; API-created client records do not create login accounts. |
| MCP tools | Tool-specific scopes above | Same key and target checks as the corresponding API capability. |

Authentication failures return 401, missing scope/target access returns 403, invalid-key throttling can return 429, unsupported methods return 405, and CORS preflight returns 204. See [API-INVENTORY.md](API-INVENTORY.md) for source and evidence limits.

## Explicit follow-up before porting

- Several session API files mix public, client, staff, and superadmin branches. The matrix names the verified boundary, but each individual action must retain its source guard and tenant predicate until covered by a Laravel policy/feature test.
- The source does not make UI visibility authoritative. Verify every route and mutation server-side, including global versus managed-app superadmin mode.
- Live API key ownership, external webhook consumers, provider dashboard settings, and deployed cron authorization cannot be inferred from this checkout.
