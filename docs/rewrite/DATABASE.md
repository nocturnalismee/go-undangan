# Database initialization contract

All application schema is created by ordered Laravel migrations under `rewrite/database/migrations`. A new database must be initialized with `php artisan migrate --force`; the schema must not depend on runtime DDL or legacy tables.

## Runtime and secrets

- The scaffold requires PHP `^8.3` and Laravel `^13.17`; `.env.example` selects MySQL with placeholder connection values.
- Database credentials and `APP_KEY` are environment-specific. The local `.env` is ignored by Git and must never be included in a deployment artifact.
- PHPUnit overrides the database to in-memory SQLite for isolated CI tests. Production/staging use the MySQL connection supplied by their environment.
- The rewrite is a greenfield app; create its MySQL database and run migrations rather than pointing it at the legacy schema.

## Schema rules

- Model relationships use foreign keys. User tenant membership and audit/file ownership become nullable when the referenced account/tenant is deleted; session and job tables follow Laravel's database driver schema.
- Tenant slugs, user emails, bootstrap keys, asset disk/key references, and other natural identifiers have database uniqueness constraints.
- Role and tenant assignment are server-controlled. Registration always creates a `client` user and a tenant; callers cannot submit a role or tenant ID.
- `system_bootstraps` contains the one-time superadmin bootstrap marker. Its seed uses insert-if-absent and never clears a completed marker.
- Stored files use relative `disk` + `key` references. Asset category and visibility are validated by the upload service before insertion.

## Seeding and fixtures

- `php artisan db:seed` only ensures reference/bootstrap rows and is safe to repeat. It never creates a superadmin account or default password.
- `php artisan app:bootstrap-superadmin` is the separate interactive, one-time account flow.
- `php artisan db:seed --class=SyntheticFixturesSeeder` creates synthetic `.test` data and refuses to run outside `local` or `testing`. The generated fixture password is random and not emitted. Do not use this seeder for production data.
- Factories generate synthetic tenant/user records for local development and automated feature work.

After schema changes, verify both an empty-database migration and repeatable seeding before marking the corresponding backlog item complete.
