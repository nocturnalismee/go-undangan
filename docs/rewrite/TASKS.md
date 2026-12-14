# Task Backlog — Rewrite Go Undangan

System design untuk transfer manual, Mayar, Midtrans, Duitku, ledger, dan payment reconciliation: [Payment System Design](PAYMENT-DESIGN.md).

Checklist awal; [ ] belum dikerjakan. P0 memblokir fase berikutnya. Task selesai setelah hasil ditinjau dan acceptance criteria terverifikasi.

## 0 — Discovery

- [x] **DISC-01 P0** Inventory public routes, slugs/query, redirects, booking, invoices, marketing, response codes.
- [x] **DISC-02 P0** Inventory APIs (internal/public/v1), OpenAPI, MCP, API scopes, consumers, webhooks.
- [x] **DISC-03 P0** Map roles to pages/endpoints/actions; produce authorization matrix.
- [x] **DISC-04 P0** ERD/data dictionary seluruh schema installer/migrator/runtime; temukan lazy DDL/schema drift.
- [x] **DISC-05 P0** Inventaris desain/aset tema lama untuk membangun tema baru; cek lisensi/sumber dan tetapkan mapping nama/key lama → nama/key baru yang unik. Tidak ada legacy renderer.
- [x] **DISC-11 P1** Tetapkan katalog ikon UI: Blade Icons sebagai sumber utama; ikon tambahan dari Dashboard Icons/SVG Repo dengan lisensi/atribusi dan sumber tercatat. Kebijakan lintas Vue/Blade dan metadata ada di [icon pipeline](ICON-ASSET-PIPELINE.md).
- [ ] **DISC-06 P0** Media manifest: path, size, owner, URL, broken references, checksum.
- [x] **DISC-07 P0** Verify PHP >=8.3 (target 8.5), extensions, Composer/SSH, MySQL, docroot, cron, outbound HTTP, limits, disk, backup.
- [x] **DISC-08 P0** Catat keputusan greenfield: tidak ada customer/payment records untuk import; gunakan fresh schema, seed referensi, dan fixture sintetis.
- [x] **DISC-09 P1** Collect error/performance baseline bila tersedia.
- [x] **DISC-10 P0** Tetapkan staging, domain/URL compatibility, jadwal launch, dan rollback triggers; tidak perlu cutover/import data produksi.

**Done:** keputusan/bukti untuk design, compatibility, hosting dan launch tersedia; blocker diketahui.

## 1 — Foundation

- [x] **BASE-18 P0** Tetapkan pola vertical slice: domain/request-response contracts, ownership/policy, schema/service, UI states, dan acceptance checklist per capability.
- [x] **BASE-01 P0** Bootstrap Laravel 13/MySQL/environments/secrets.
- [x] **BASE-02 P0** Setup Vue 3 + Inertia 3 + TypeScript + Vite.
- [x] **BASE-03 P0** Blade SSR public layouts.
- [x] **BASE-04 P0** Domain modules dan coding conventions.
- [x] **BASE-05 P0** Session/auth lifecycle, CSRF, rate limits, errors.
- [x] **BASE-06 P0** Roles, policies, tenant resolver/context.
- [x] **BASE-07 P0** Audit trail dan safe logging.
- [x] **BASE-08 P0** Public/private filesystems, upload policy, URL mapping.
- [x] **BASE-17 P1** Laravel Filesystem abstraction dengan local persistent default, S3-compatible disk config, storage URL service, dan database reference disk/key.
- [x] **BASE-16 P1** Tetapkan pipeline ikon/SVG: optimasi file, sanitasi sebelum penggunaan/upload, dan metadata sumber/lisensi. Upload SVG tetap ditolak sampai sanitizer server-side tersedia; lihat [icon pipeline](ICON-ASSET-PIPELINE.md).
- [x] **BASE-09 P0** Laravel migrations dari schema kosong, factories, fixture sintetis, seed referensi idempotent, schema rules.
- [x] **BASE-15 P0** Buat bootstrap superadmin satu kali yang aman tanpa kredensial default; verifikasi seed dapat dijalankan ulang.
- [x] **BASE-10 P0** CI checks: tests, static/format, theme validation, build, dependency review, artifact.
- [ ] **BASE-11 P0** Staging cPanel deployment dan verify private files/source tidak public.
- [ ] **BASE-12 P0** Backup/restore, release, cron, logs, rollback, smoke runbook.
- [x] **BASE-13 P1** Tambahkan Anime.js v4 via modular imports dan shared adapter; catat bundle impact serta kapan memakai CSS/WAAPI.
- [x] **BASE-14 P1** Implementasikan motion lifecycle: reduced-motion fallback, cleanup, visibility/off-screen pause, static rendering, lazy loading dekorasi.

**Done:** repeatable staging deploy; auth/policy works; direct cross-tenant requests denied.

## 2 — Invitation

- [x] **INV-01 P0** Slug resolver, reserved names, redirects, canonical URL, 404/403/410.
- [x] **INV-02 P0** Publish/start/expiry, owner preview, noindex draft.
- [x] **INV-03 P0** Content view model dan legacy payload mapping. Contract: [invitation content](INVITATION-CONTENT-CONTRACT.md).
- [x] **INV-04 P0** Theme registry: manifest validation/inheritance/sections/options/tokens/version cache. Contract: [theme manifest](THEME-MANIFEST-CONTRACT.md).
- [x] **INV-15 P0** Tetapkan folder per tema (`theme.json`, preview, `assets/`, license metadata), validasi path-relative aman, build output versioned, dan helper URL aset. Contract: [theme manifest](THEME-MANIFEST-CONTRACT.md).
- [x] **INV-05 P0** Shared `theme.json` renderer untuk tema baru; render seluruh tema terpilih dari katalog rewrite. Tema pertama yang orisinal: `rw-purnama-pesisir`.
- [x] **INV-06 P0** Shared sections/helpers/theme asset URL.
- [x] **INV-07 P0** Guest tokens, personalization, tracking, privacy/fallback. Contract: [guest links](INVITATION-GUEST-LINKS.md).
- [x] **INV-08 P0** RSVP/wishes validation, rate limit, duplicate policy, tenant scope.
- [x] **INV-09 P1** Gallery/video/music/gifts/maps dan optional-media fallback.
- [x] **INV-10 P1** Open Graph/SEO, sitemap dependencies, ICS.
- [x] **INV-11 P0** Visual fixtures untuk semua tema aktif dan legacy yang diperlukan.
- [x] **INV-12 P1** Responsive/mobile, reduced motion, keyboard, media optimization.
- [x] **INV-13 P1** Hubungkan allowlisted theme motion presets dari theme.json ke adapter; jangan eksekusi JavaScript tema arbitrer.
- [x] **INV-14 P1** Terapkan timeline/ornament motion pada tema baru yang membutuhkannya; konten dan kontrol tetap berfungsi tanpa animasi.
- [ ] **INV-16 P1** Rancang ulang visual tema `rw-purnama-pesisir`: arah seni, tipografi, komposisi cover, ornamen pesisir, kepadatan section, dan tampilan dengan foto asli maupun fallback.

**Done:** seluruh tema katalog baru menggunakan `theme.json`; URL/guest links/RSVP memenuhi compatibility contract yang dipilih.

## 3 — Client dashboard

- [ ] **CLI-01 P0** Go Undangan design tokens dari dashboard reference.
- [ ] **CLI-13 P0** Bangun dashboard shell lebih awal dengan synthetic fixtures untuk validasi layout; sambungkan setiap screen ke backend sesuai vertical slice dan hapus mock yang tidak digunakan.
- [ ] **CLI-02 P0** Role-aware sidebar/header/breadcrumb/responsive nav/profile/loading/error/empty.
- [ ] **CLI-03 P1** Cards/charts/tables/forms/dialogs dengan keyboard/focus.
- [ ] **CLI-04 P0** Client dashboard ringkasan invitation/RSVP/guests/services/billing.
- [ ] **CLI-05 P0** Editor settings/couple/family/events/timeline/gallery/wishlist/bank/sections.
- [ ] **CLI-06 P0** Theme catalog/options/preview/publish/legacy display.
- [ ] **CLI-07 P0** Guest CRUD/import/export/personal links sesuai parity.
- [ ] **CLI-08 P0** RSVP list/visibility/filter/export/pagination.
- [ ] **CLI-09 P1** Invoice/payment/service/booking/integration screens.
- [ ] **CLI-10 P1** Profile/password/session/logout.
- [ ] **CLI-11 P0** Verify IDOR/tenant spoofing on all client actions.
- [ ] **CLI-12 P2** Tambahkan motion feedback dashboard secara selektif; hormati reduced motion dan hindari dekorasi yang mengganggu.

**Done:** edit-preview-publish dan guest/RSVP flows desktop/mobile; tenant isolation enforced.

## 4 — Staff/superadmin

- [ ] **OPS-01 P0** Superadmin tenant/user/role management.
- [ ] **OPS-02 P0** Booking queue/forms/status/export/payment proofs.
- [ ] **OPS-03 P1** Products/photos/promos/cart bila confirmed used.
- [ ] **OPS-04 P0** Invoice/items/stages/manual payment/overdue/cancel rules.
- [ ] **OPS-05 P0** Payment attempt history/reconciliation.
- [ ] **OPS-06 P1** Blog/portfolio/draft preview/publish/slug.
- [ ] **OPS-07 P1** Services/music/theme catalog dan demo/preview.
- [ ] **OPS-12 P1** Template Studio asset library: built-in/upload assets, categories/search/filters, metadata, batch upload, validation/SVG sanitization, safe delete.
- [ ] **OPS-18 P0** Pisahkan storage built-in theme assets, admin studio uploads, dan client invitation media; implementasikan policy dan lifecycle masing-masing.
- [ ] **OPS-19 P1** Rancang/runbook migrasi file local ↔ object storage: dry-run, resumable copy, checksum verification, reference switch, rollback, dan cleanup.
- [ ] **OPS-13 P1** Template asset replacement/revert dengan impact warning, cache behavior, dan compatibility checks.
- [ ] **OPS-14 P1** Drag-and-drop layout editor per theme/section/layer: position, size, background, reveal/animation, preview.
- [ ] **OPS-15 P1** Layout draft workflow: undo/redo, save/discard, base revision conflict handling, preview, publish permission (designer edit; superadmin publish sesuai policy saat ini).
- [ ] **OPS-16 P1** Published layout renderer, versioning/cache invalidation, dan visual fixtures untuk tema yang memakai layout data.
- [ ] **OPS-17 P1** Preview motion/timeline di Template Builder dengan Anime.js adapter; stop/cleanup saat preview ditutup dan sediakan reduced-motion preview.
- [ ] **OPS-08 P1** Reminder/follow-up drafts, opt-out, dry-run, deduplication.
- [ ] **OPS-09 P0** Activity log search/filter with safe scope.
- [ ] **OPS-10 P0** API key scopes/create/revoke/rotate/secret policy/audit.
- [ ] **OPS-11 P0** Admin/designer route/action restrictions.

**Done:** active workflows parity/approved; transitions validated; sensitive changes audited.

## 5 — Integrations/payment/jobs

- [ ] **INT-01 P0** API compatibility/versioning/deprecation from usage inventory.
- [ ] **INT-02 P0** API auth/scopes/rate limit/error format/tenant selection.
- [ ] **INT-03 P0** OpenAPI source and contract verification.
- [ ] **INT-04 P1** MCP tools permission/context.
- [ ] **PAY-01 P0** Provider interface + Midtrans adapter.
- [ ] **PAY-02 P0** Duitku adapter + sandbox/production config.
- [ ] **PAY-03 P0** Callback signature/order/amount/idempotency/event log/transaction.
- [ ] **PAY-04 P0** Uji duplicate/delayed/invalid/expired/underpaid/overpaid/failed/cancelled/paid; partial payment ditolak.
- [ ] **PAY-05 P0** Rancang/migrasikan payment options, destinations BCA/DANA, attempts, proofs, webhook events, dan confirmed ledger; pisahkan rekening invoice dari gift account undangan.
- [ ] **PAY-06 P0** Implementasikan instruksi transfer manual, bukti upload wajib, reference tambahan opsional, private storage, review queue, approve/reject hanya oleh admin/superadmin dengan alasan, nominal penuh tanpa partial, audit, dan duplicate/overpayment handling.
- [ ] **PAY-07 P0** Implementasikan Mayar API V2 adapter (sandbox/live config, create payment request, hosted link, transaction IDs, expiry, status query); jangan gunakan API V1 atau Mayar CLI sebagai runtime.
- [ ] **PAY-08 P0** Verifikasi Mayar callback authentication/signature dari sumber/account terbaru; sampai verified, callback harus memicu server-to-server status lookup sebelum settlement.
- [ ] **PAY-09 P1** Buat payment option resolver dan UI checkout yang hanya menampilkan metode aktif; kelola konfigurasi admin dan snapshot instruksi pada attempt.
- [ ] **PAY-10 P0** Uji manual-only mode tanpa gateway, Mayar sandbox, Midtrans/Duitku, callback replay/late success, ledger idempotency, dan activation-once.
- [ ] **WH-01 P0** Outbound HMAC/delivery/retry/lock/timeout/attempt cap.
- [ ] **JOB-01 P0** Artisan cron commands with overlap lock/dry-run.
- [ ] **JOB-02 P1** cPanel scheduler invocation/log/monitor.
- [ ] **JOB-03 P1** ICS/public invoice routes confirmed active.

**Done:** sandbox/replay/security/retry/scopes/cron scenarios pass; no duplicate payment state.

## 6 — Fresh initialization/launch readiness

- [ ] **INIT-01 P0** Bootstrap seluruh Laravel schema dari database kosong; verifikasi migration repeatability.
- [ ] **INIT-02 P0** Seed role/permission, konfigurasi dasar, dan katalog referensi yang disetujui secara idempotent.
- [ ] **INIT-03 P0** Bootstrap akun superadmin pertama melalui proses aman satu kali, tanpa default credentials.
- [ ] **INIT-04 P0** Buat synthetic fixtures untuk local/staging; pastikan tidak ada data pribadi/rahasia.
- [ ] **INIT-05 P0** Adaptasi 29 tema lama ([theme inventory](THEME-INVENTORY.md): 27 adapt + 2 menunggu review visual) ke tema `theme.json` baru; catat lisensi/sumber, pastikan nama/key berbeda dari tema lama dan unik, lalu validasi checksum dan URL. Task ini butuh plan gelombang sendiri sebelum dieksekusi; urutan tema dan batas tiap gelombang ditetapkan di plan tersebut.
- [ ] **INIT-06 P0** Rehearsal deploy dari database kosong, storage kosong, dan konfigurasi environment baru.
- [ ] **INIT-07 P0** Uji backup/restore database dan files, dokumentasikan launch/rollback runbook.
- [ ] **INIT-08 P0** Validasi compatibility matrix URL/API/webhook dan smoke checks sebelum DNS/domain launch.
- [ ] **INIT-09 P0** Konfirmasi payment providers, webhook/status lookup, cron, monitoring, dan secrets pada environment target.
- [ ] **LAUNCH-01 P0** Release pertama hanya setelah semua fitur parity dan fitur yang disepakati lulus acceptance.
- [ ] **LAUNCH-02 P0** Hypercare monitoring errors/payment/RSVP/API/webhook/cron/disk/DB.
- [ ] **LAUNCH-03 P1** Pensiunkan route/credential lama setelah traffic/consumer review dan approval.
- [ ] **LEG-01 P1** Review tema/aset legacy; putuskan port, convert, atau retire.

**Done:** fresh initialization repeatable; acceptance dan owner sign-off tercatat; rollback/hypercare readiness met.

## Marketing landing page — bagian rilis pertama

- [ ] **MKT-01 P1** Terapkan Anime.js secara terukur pada hero/section landing page sesuai motion design; load bundle hanya pada halaman marketing dan verifikasi LCP, mobile, keyboard/accessibility, serta reduced-motion fallback.

## Definition of Done

- Acceptance criteria verifiable.
- Authorization, tenant scope, validation, failures, audit, observability considered.
- Automated tests added for changed behavior and relevant suite passes.
- UI checked at target viewports and keyboard.
- Docs/contracts/schema/runbooks updated at source of truth.
- No secrets, production PII, or sensitive fixtures in commit/artifact.
- Staging deployment and rollback match task risk.
