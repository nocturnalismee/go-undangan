# Legacy media inventory

This report covers the checked-out filesystem only. It does not connect to a live database or provider account. Exact filenames for `uploads/` are intentionally excluded from tracked documentation because those files may be customer-owned or contain personal information.

## Built-in media

[`MEDIA-MANIFEST.csv`](MEDIA-MANIFEST.csv) lists each static image, SVG, audio, video, and font file under `templates/` and shared `assets/`, with legacy relative path, logical owner, observed URL, byte size, SHA-256, and reference-review status. `theme:<directory>` is a logical catalog owner only; actual creator/rights holder is unverified unless a license notice exists. Observed paths map to `/templates/...` and `/assets/...`.

The theme inventory separately verifies manifest and preview checksums. For other media, source references and whether the asset is used by an active theme remain unverified; a file existing on disk does not prove it is referenced.

## Uploads

[`MEDIA-UPLOAD-SUMMARY.csv`](MEDIA-UPLOAD-SUMMARY.csv) records each upload category's path, file count, bytes, extension counts, and deterministic tree checksum without disclosing filenames. The local checkout contains 300 files totaling 241,465,296 bytes. Ownership, row references, broken references, and per-file checksums require the matching database; they are unknown in this checkout. Do not import or republish these files by default.

| Upload category | Source owner/reference | URL or access rule |
| --- | --- | --- |
| `uploads/gallery/` | `gallery.app_id` plus `filename`; invitation content can also refer to gallery paths. Tenant-scoped. | Public invitation image URLs are `/uploads/gallery/{filename}`; access policy must follow published invitation. |
| `uploads/audio/`, `uploads/video/` | Per-tenant invitation settings in `content.data` (JSON). | Invitation setting stores a relative `uploads/...` URL. |
| `uploads/booking/` | Booking attachment path fields (`bookings.files`); `bookings.app_id` may be null. | Explicitly saved as private; no direct public URL. |
| `uploads/blog/` | `web_blog.thumbnail`; global site content. | `/uploads/blog/{filename}`. |
| `uploads/portfolio/` | `web_portofolio.thumbnail` and serialized `images`; global site content. | `/uploads/portfolio/{filename}`. |
| `uploads/products/` | `product_photos.filename`; global catalog. | `/uploads/products/{filename}`. |
| `uploads/music/` | `music_library.file`; catalog item with license/source columns. | Stored as `uploads/music/{filename}`. |
| `uploads/templates/` | Template preview field/config; global catalog. | Stored as `uploads/templates/{filename}`. |
| `uploads/studio/` | `studio_assets.path`; Studio metadata distinguishes built-in from upload and template. | Uploaded SVG uses `/studio-asset.php`; override assets replace a built-in `templates/...` URL. |

## Completion status

The file-level static manifest and upload category summary are complete for this checkout. The full task remains unchecked until upload paths can be matched to database owners/references and broken references can be verified. That requires a safe, authorized database snapshot or staging database; no credentials or live database were used for this inventory.
