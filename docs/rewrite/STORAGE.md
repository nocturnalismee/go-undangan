# File storage contract

`rewrite/` stores files through Laravel Filesystem and keeps only storage references in the database. A `stored_assets` row records `disk` and relative `key`, plus tenant, category, visibility, detected MIME type, byte size, checksum, and uploader. Provider URLs are generated at delivery time; application records must not store absolute provider URLs.

## Disks and access

- `local` is the persistent private disk rooted at `storage/app/private`. It is the default disk and supports temporary signed URLs.
- `public` is rooted at `storage/app/public` and is the only disk exposed by `storage:link`.
- Optional S3-compatible disks are `s3_public` and `s3_private`. Configure credentials and bucket names through environment variables. Use separate buckets and set `FILESYSTEM_PUBLIC_DISK` / `FILESYSTEM_PRIVATE_DISK`; private uploads are rejected if both disk names resolve to the same disk.
- Call `StoredAssetUrls::public()` only for public assets. `temporary()` checks the `StoredAssetPolicy` before creating an expiring URL. Controllers must authorize a file before returning or redirecting to a URL.

## Upload categories

`StoredAssetStorage` generates UUID keys under a tenant/category prefix, validates detected MIME type and size, calculates SHA-256, and records the disk/key reference. It removes the stored file if the database write fails and emits an audit event after commit.

| Category | Visibility | Accepted MIME | Maximum |
| --- | --- | --- | ---: |
| `invitation-image` | Public | JPEG, PNG, WebP | 10 MiB |
| `payment-proof` | Private | JPEG, PNG, WebP, PDF | 5 MiB |
| `private-document` | Private | PDF | 10 MiB |

SVG and arbitrary extensions are not accepted. Add a category only with an explicit visibility, MIME, and size policy. Private payment proofs must use private storage and temporary authorized delivery.

## Deployment

Keep `storage/app/private` outside the web document root and persistent across releases. Never create a symlink for it. Run `php artisan storage:link` only to expose the public disk. For S3-compatible storage, grant the app only the bucket permissions it needs and keep private bucket objects private. Verify public and private URLs from an unauthenticated browser during staging deployment.
