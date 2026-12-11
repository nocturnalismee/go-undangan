# Domain modules and coding conventions

Organize application code by business capability. Keep Laravel HTTP adapters at the edge and place capability rules in domain modules under `rewrite/app/Domain/`.

## Module layout

```text
app/Domain/<Capability>/
  Actions/       # one application use case per class
  Data/          # validated input/output DTOs where shape is reused
  Enums/         # capability states and categories
  Events/        # domain events, when an asynchronous consumer exists
  Models/        # owned Eloquent aggregates and entities
  Policies/      # resource authorization
  Services/      # reusable domain operations, not controller helpers
```

Start with only the directories a capability uses. Initial capability names are `Invitation`, `Booking`, `Billing`, `Payments`, `Catalog`, `Studio`, `Integrations`, and `Operations`. Account/authentication remains on Laravel/Fortify conventions until it needs application-specific use cases. Cross-cutting adapters live in `app/Http`, provider wiring in `app/Providers`, and small framework-independent support types in `app/Support`.

## Request-to-domain flow

1. A route selects a controller/action and declares authentication, tenant context, and coarse middleware role requirements.
2. A Form Request validates and normalizes untrusted input. It never assigns role, owner, tenant, payment state, or publish state from browser fields.
3. The policy checks the actor against the bound model and tenant. Each entry point (browser, API, webhook, command) enforces its own authorization.
4. An Action coordinates one use case and its transaction boundary. Keep multi-record state transitions and idempotency decisions here.
5. Models own relationships, casts, and persistence mapping; they do not send HTTP responses or read request globals.
6. Controllers adapt the result to an Inertia page, Blade response, redirect, JSON response, or job. Keep response status and payload consistent with the documented contract.

## Naming and behavior

- Use singular capability and class names (`CreateBooking`, `PublishInvitation`, `ApprovePaymentProof`). Use verbs for actions and nouns for models/DTOs.
- Use backed enums for finite internal states. Persist stable lowercase values; never accept arbitrary state transitions from clients.
- Use explicit foreign keys, unique constraints, and indexes in migrations. Name migration files with Laravel timestamps and one schema change each.
- Use `TenantContext` only after `tenant.context` middleware establishes it. Queries that list tenant-owned records must include tenant ownership in the query or policy path; do not rely on UI filtering.
- Wrap database state transitions in `DB::transaction`. Queue external side effects after commit and make retry behavior explicit.
- Store file references as disk + key and send audit events through `AuditTrail`. Keep logs free of raw request bodies and credentials.
- API public contracts are versioned under their route namespace and documented independently of internal Action class names.
- Prefer strict types, typed relation generics, Pint formatting, and passing PHPStan checks. Generated Wayfinder files remain generated and are not hand-edited.

## Review gates

Use [VERTICAL-SLICES.md](VERTICAL-SLICES.md) for each capability's contract, ownership, schema/service, UI states, and acceptance checklist. The CI check is `composer ci:check` from `rewrite/`, followed by the theme validator and Vite build in GitHub Actions. Do not mark a feature task complete until its capability-level acceptance checks pass.
