# Authentication and session security

This document records the authentication controls in `rewrite/` and the production settings required when deploying it.

## Browser authentication

- Fortify owns registration, login, email verification, password reset, two-factor authentication, and passkeys. Sensitive two-factor and passkey changes require password confirmation.
- Fortify routes use Laravel's `web` middleware group. This provides cookie-backed sessions and CSRF validation for state-changing browser requests.
- Login attempts are limited to five per minute per normalized email and IP address. Two-factor challenges are limited to five per minute per pending login. Passkey requests are limited to ten per minute per credential/session and IP. Password changes are limited to six per minute.
- The default session store is the database with a 120-minute idle lifetime. The session cookie is HTTP-only and SameSite=Lax. Laravel encrypts cookies; session payload encryption can be enabled with `SESSION_ENCRYPT=true`.
- Keep `APP_KEY` private and stable for each environment. Set `APP_DEBUG=false` in staging and production. Set `SESSION_SECURE_COOKIE=true` on HTTPS deployments, and configure trusted proxies to match the hosting/load-balancer topology.

## Errors and logs

- Laravel validation errors use the normal Inertia redirect/session flow for browser requests. Requests under `api/*` and requests expecting JSON receive JSON exception responses.
- Do not log request bodies, passwords, reset tokens, two-factor secrets/recovery codes, payment credentials, or uploaded file contents. Use stable identifiers and status values for operational context.
- `AuditTrail` persists security actions separately from application logs. Its structured log includes identifiers and an explicit allowlist of metadata fields; arbitrary metadata keys are discarded. Audit log output is emitted after the database transaction commits.

## Review checklist for deployment

- Confirm HTTPS is enforced and `SESSION_SECURE_COOKIE=true` is present in the deployed environment.
- Confirm `APP_DEBUG=false`, `APP_KEY` is configured, and secrets are not in source control.
- Confirm the database session table exists and session cleanup is scheduled for the chosen hosting environment.
- Keep login, two-factor, passkey, password update, CSRF, and exception behavior in the release smoke checklist.
