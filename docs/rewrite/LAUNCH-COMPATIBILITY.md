# Staging, launch, and rollback contract

## Environments and URL compatibility

- Staging URL: `https://staging.go-undangan.id` (selected by the user). Configure DNS and cPanel document root only as part of the authorized staging deployment; the document root must point to Laravel `public/`.
- Existing public compatibility domains remain `go-undangan.id` and `app.go-undangan.id` as currently deployed. Preserve the reviewed public invitation, booking, invoice, marketing, and API paths from [ROUTE-COMPATIBILITY.md](ROUTE-COMPATIBILITY.md) and [API-INVENTORY.md](API-INVENTORY.md).
- Staging is isolated from production data and provider credentials. Use synthetic records and sandbox payment credentials only.
- No production DNS cutover, data import, or customer/payment migration is planned. The rewrite starts with a fresh MySQL schema.

## Release schedule and gates

There is no calendar launch date yet. The release window is set only after the launch gates pass and the user approves the production release. At minimum, require:

1. All P0 backlog acceptance criteria are complete, including route/API compatibility, tenant and role enforcement, payment/security flows, and private-file access.
2. Fresh-schema bootstrap, idempotent reference seed, and one-time admin bootstrap pass on staging.
3. Backup and restore have been rehearsed for database and files; rollback artifact and operator are identified.
4. Compatibility smoke checks pass for the public routes, APIs, callbacks, scheduled tasks, and authentication flows selected for release.
5. Staging uses the production PHP/MySQL/extensions and cPanel constraints; secrets and private files are outside the public document root.

## Rollback triggers

Stop release or roll back the deployed code if any of these occurs:

- A critical smoke check fails twice consecutively for login, public invitation, booking, invoice, or a required API route.
- Any cross-tenant access, role bypass, private-file exposure, secret/source exposure, or unexpected access to staging/production data is observed.
- A payment callback can settle the wrong order/amount, a duplicate callback causes a second settlement/activation, or reconciliation state cannot be trusted.
- Migration or seed fails, data integrity checks fail, or the tested database/file restore cannot be completed.
- Required cron or provider callbacks cannot run reliably and would leave payments, reminders, or webhooks in an unsafe state.

On trigger: stop new writes or disable the affected integration, capture sanitized logs and the release identifier, restore the last known-good code artifact, and restore database/files from the paired pre-release backup only when schema/data compatibility requires it. Verify the affected smoke checks before reopening traffic. Do not delete the failed release's database or files until reconciliation is complete.

## Decisions still needed at release time

- Confirm the production release window after all gates pass.
- Confirm the operator and final go/no-go procedure.
- Verify DNS, TLS, cPanel document root, cron invocation, and backup retention during staging; this document does not claim they are already configured.
