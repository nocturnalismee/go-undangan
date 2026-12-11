# Vertical slice implementation contract

Implement one capability end to end. A slice is ready for review when its request/response contract, authorization boundary, persisted state, UI states, and acceptance checks can be reviewed together.

## Slice planning template

Copy this section into the capability design or implementation task before changing code.

### Capability and contract

- **Actor and goal:** role, user intent, and tenant context.
- **Entry points:** page, route, API endpoint, webhook, and/or scheduled command.
- **Request:** method, route parameters, query, body schema, validation limits, and idempotency key if needed.
- **Response:** success status and payload/redirect; validation errors; unauthenticated, unauthorized, missing, conflict, throttled, and unavailable behavior.
- **Compatibility:** public URL, query, webhook/API consumer, and redirect requirements.

### Ownership and authorization

- Identify the owning aggregate and how ownership is resolved from the authenticated principal or bound model.
- Define which roles may list, read, create, update, transition, and delete each resource.
- Define tenant boundary and global-staff exceptions explicitly. Never trust a tenant ID or role supplied by the browser.
- Enforce policy in server code for every entry point; hiding a UI action is not authorization.
- Record sensitive actions through `AuditTrail` with only allowlisted metadata.

### Persistence and domain behavior

- Add migrations with foreign keys, uniqueness, indexes, and database invariants for the contract.
- Store external files as `disk` + relative `key`; classify visibility and category explicitly.
- Put multi-record transitions in a transaction-backed domain/service operation. Keep controllers and UI adapters thin.
- Define duplicate/retry behavior and side effects (audit, notifications, webhooks, jobs) at the service boundary.
- Keep failures safe: no secrets or sensitive payloads in logs, and no partial persisted state.

### UI states

- Loading/submitting and disabled states.
- Empty and first-use states.
- Field-level validation feedback.
- Permission-denied and not-found states where the user can reach the page directly.
- Recoverable server failure with retry guidance; success confirmation and next action.
- Keyboard, focus, responsive viewport, and reduced-motion behavior.

### Acceptance checklist

- [ ] Request and response behavior matches the documented contract, including edge statuses.
- [ ] Allowed roles can perform the action; disallowed roles and cross-tenant users are denied on direct requests.
- [ ] Validation, uniqueness, ownership, and transaction behavior are checked against a fresh schema.
- [ ] Retries/duplicates do not repeat a one-time transition or side effect.
- [ ] Audit entries and logs contain the expected safe identifiers and omit secrets/payloads.
- [ ] UI loading, empty, success, validation, failure, and permission states are reviewed at target viewports and by keyboard.
- [ ] Relevant feature tests, static checks, formatting, theme validation, and production build pass in CI.
- [ ] Migration, API/URL contract, and operations documentation are updated with the slice.

## Current foundation examples

- **Tenant dashboard context:** browser routes use `auth` + `verified` and `tenant.context`; the middleware resolves the signed-in client's tenant and `TenantPolicy` denies other tenants.
- **Asset upload:** `StoredAssetStorage` applies the category's MIME/size/visibility policy, generates a key, records `disk` + `key`, and removes the stored file if database persistence fails. Private delivery uses `StoredAssetUrls::temporary`, which checks the asset policy.

These are infrastructure examples, not full product capability acceptance. Future invitations, bookings, invoices, payments, and studio tasks must each use this template and add capability-level tests before their backlog item is checked.
