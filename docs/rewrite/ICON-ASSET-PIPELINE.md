# UI icon catalog and SVG pipeline

This document defines the source and review process for icons used by the rewrite. It does not grant rights to legacy artwork or enable SVG uploads.

## Catalog policy

- Use the existing Vue Lucide package (`@lucide/vue`) for Vue/Inertia UI icons. For Blade-only UI, use the Blade Icons package and its registered sets where available. Keep icon meaning and stroke/fill treatment consistent across both surfaces.
- Additional standalone icons may come from [Dashboard Icons](https://dashboardicons.com/icons) or [SVG Repo](https://www.svgrepo.com/), only after the exact icon's license and attribution requirements have been checked. A site's general license is not a substitute for the selected asset's terms.
- Keep a catalog record beside each added asset with: stable catalog ID, repository path, icon name, source page, collection/creator, license identifier and license URL, required attribution text, source version or retrieval date, original SHA-256, optimized SHA-256, reviewer, and review date. Do not copy an asset into the product until this record is complete.
- Do not treat legacy theme SVGs as cleared assets. Their provenance and rights must be confirmed independently; see [theme inventory](THEME-INVENTORY.md) and [media manifest](MEDIA-MANIFEST.md).

## Processing and use

1. Prefer package-provided components for interface icons; do not download duplicate files when an existing icon component covers the use.
2. For an approved standalone SVG, retain the source separately, optimize a working copy with the team's configured SVG optimizer, then sanitize it with a maintained SVG sanitizer using an explicit allowlist. Remove scripts, event-handler attributes, `foreignObject`, external references, and unsafe CSS. Reject files with elements or attributes outside the allowlist; do not repair them by hand and silently accept them.
3. Review the sanitized result and its visual output, record the optimized checksum and tool versions, then commit the catalog record and asset together. Render only the reviewed sanitized file. Rasterize instead when vector behavior is unnecessary.
4. Never preview or publish an unreviewed third-party SVG in the application. SVG upload remains disabled: current upload categories accept raster images/PDF only. Enabling SVG upload requires a server-side sanitizer integrated before storage, preview, or delivery, plus category MIME/size policy and security review.

## Current implementation boundary

The rewrite has `@lucide/vue` for Vue UI and its upload service rejects SVG. This task establishes the catalog and handling gate for curated assets; it does not claim that an SVG sanitizer or upload path has been implemented. Until a sanitizer is selected, pinned, integrated, and reviewed, use package icons or reviewed raster assets only for product UI.
