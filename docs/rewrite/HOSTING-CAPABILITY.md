# Hosting capability report

The selected hosting is user-confirmed as suitable for the rewrite's core requirements (target: cPanel/shared hosting, PHP 8.3 or newer with 8.5 preferred, MySQL, and cPanel cron). This is a capacity decision from the user, not a runtime measurement by this repository session.

## Capability and staging record

| Requirement | Target / evidence | Status |
| --- | --- | --- |
| Hosting model | cPanel/shared hosting per PRD; user confirms provider capability is suitable. | Confirmed at capability level. |
| PHP runtime | PHP >= 8.3; target 8.5. | Exact host version must be recorded in staging rehearsal. |
| PHP extensions | Composer/Laravel required extensions, including PDO MySQL and Intl. | Exact enabled extension list to capture in staging. |
| Composer / SSH | Needed for release preparation or deployment workflow. | Exact access method and permissions to verify in staging. |
| MySQL | MySQL target database, empty-schema migration. | Exact engine/version and configured limits to capture in staging. |
| Document root | Must point to Laravel `public/`; application source and private storage stay outside web root. | Verify in staging deployment. |
| Cron / outbound HTTP | cPanel scheduler; outbound provider/API requests required. | Invocation, network access, and logs to verify in staging. |
| Resource limits / disk | Must fit build artifact, uploads, backups, and request workload. | Record actual quotas and limits during staging. |
| Backup / restore | Database and file restore must be demonstrated before launch. | Rehearsal is tracked by BASE-12 / INIT-07. |

No production host, control panel, database, or provider credentials were accessed. The capability assessment is complete based on the user's confirmation; the values above are operational deployment checks, not claims that staging has already passed. See [TASKS.md](TASKS.md) for staging and backup tasks.
