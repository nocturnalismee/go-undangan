# Implementation Plan — Rewrite Go Undangan

**Sumber:** [PRD](PRD.md) · [Roadmap](ROADMAP.md) · [Task Backlog](TASKS.md)

Desain pembayaran lintas provider dan workflow transfer manual ada di [Payment System Design](PAYMENT-DESIGN.md); gunakan sebagai sumber kebenaran payment domain.

## Prinsip

1. Inventory sebelum replacement: routes, roles, schema, cron, callbacks, templates, storage, API consumers; tidak ada import record produksi.
2. Satu source of truth per fase; jangan dua aplikasi menulis record sama tanpa sync protocol.
3. Pertahankan public contracts: slug, guest links, payment URLs/callbacks, API, webhooks, marketing domain.
4. Tetap modular monolith dengan policy, validation, ownership, service, dan route boundaries.
5. Fresh bootstrap dari database kosong repeatable; fixtures sintetis dan seed referensi idempotent.
6. Fitur selesai setelah authorization, validation, error states, audit, mobile, dan old data diperiksa.
7. Hindari waterfall frontend/backend. Tetapkan user flow, domain model, dan request/response contract terlebih dahulu; setelah itu implementasikan tiap capability sebagai vertical slice schema/model → policy/service → endpoint/action → UI → acceptance.
8. UI shell dan design system dibuat awal agar arah visual dashboard cepat tervalidasi. Gunakan synthetic fixtures atau mock responses hanya untuk eksplorasi UI; sambungkan ke backend nyata saat vertical slice dikerjakan dan hapus mock yang tidak dipakai.

## Fase 0 — Discovery/hosting

Inventory routes, query params, APIs, auth/roles, cron, callbacks, webhooks, uploads, marketing dependencies. Petakan schema, indexes, constraints, JSON, lazy DDL, tenant relations untuk memahami behavior dan kebutuhan parity, bukan untuk menyalin record pengguna. Inventaris desain dan aset tema lama untuk membangun/adaptasi tema `theme.json` baru; review lisensi, catat sumber, dan tetapkan display name/theme key baru yang berbeda dari tema lama. Format/renderer lama tidak dipertahankan. Pengguna mengonfirmasi hosting mandiri sesuai kebutuhan; verifikasi versi PHP/extensions, MySQL, Composer/SSH, docroot, cron, outbound HTTP, limits, disk, backup/restore, deployment path pada staging.

**Gate:** route/API matrix, role matrix, ERD/data dictionary, asset/theme manifest, hosting capability report, dan daftar kompatibilitas URL tersedia. Runtime mismatch memblokir bootstrap; tidak ada gate impor atau cutover data produksi.

## Fase 1 — Foundation

Bootstrap Laravel 13/MySQL, Vue/Inertia custom dashboard, Blade public rendering, Vite build dan environment config. Tambahkan Anime.js v4 modular imports melalui shared adapter; tetapkan reduced-motion, static fallback, cleanup, lazy loading, dan kapan memakai CSS/WAAPI. Buat identity/session, roles/policies, tenant context, audit, errors, CSRF, rate limits. Gunakan Laravel Filesystem dengan persistent local disk sebagai default, storage URL service, referensi database disk/key, serta konfigurasi disk S3-compatible opsional; pisahkan public/private/kategori file dan rencanakan migrasi storage terverifikasi. Tetapkan schema/factory/fixture conventions, seed referensi idempotent, bootstrap superadmin satu kali tanpa kredensial default, synthetic fixtures, logging, backup, deployment artifact, CI checks.

**Gate:** fresh database dapat dipasang dan di-seed berulang; operator awal dapat dibuat melalui proses aman; login/logout/role/tenant isolation lulus; staging deploy berulang; secret/source tidak publik.

Pada fase ini, frontend dan backend berjalan paralel pada shell saja: backend menyiapkan auth, policy, tenant context, serta kontrak data; frontend menyiapkan tokens, navigasi, responsive shell, dan state loading/error/empty. Jangan membangun seluruh halaman dengan mock API sebelum kontrak domain disepakati.

## Fase 2 — Public invitation

Implementasikan slug resolver/redirects, invitation lifecycle/access gate, owner preview, SSR, dan content view model. Bangun theme.json registry dari folder tema per key; validasi referensi path relatif, sections, options, tokens, lisensi, dan versioned asset URLs. Tidak membuat legacy theme renderer. Pilih tema/aset lama yang relevan untuk dibuat ulang atau dipindahkan setelah review lisensi. Pisahkan built-in theme assets, admin studio uploads, dan client invitation media; jangan simpan upload pada release code. Hubungkan allowlisted theme motion presets ke Anime.js adapter. Implementasikan ulang guest links, RSVP, wishes, media, maps, gifts, share metadata, dan ICS pada shared engine. Ikuti [Theme Asset Structure](THEME-ASSET-STRUCTURE.md).

**Gate:** URL priority berfungsi; RSVP tenant-correct; theme inventory dibanding baseline; mobile/visual disetujui.

Kerjakan sebagai slice per capability, misalnya theme catalog/preview, invitation render, guest link, RSVP, lalu media. Setiap slice menyertakan manifest/data contract, server-side validation, tampilan Blade/UI yang diperlukan, dan acceptance yang dapat diperiksa end-to-end.

## Fase 3 — Client dashboard

Bangun custom design system dan responsive layout; dashboard, editor, template picker/options, preview/publish, media, guests, RSVP, invoice, booking, integrations, profile. Semua mutations memakai server-side policy/validation.

**Gate:** client menyelesaikan edit-preview-publish dan guest/RSVP; tenant lain tidak terbaca/terubah.

Bangun alur client satu per satu: baca ringkasan → edit konten → simpan draft → preview → publish; kemudian guests/RSVP, media, dan billing. UI boleh diprototipekan lebih awal dengan synthetic fixtures, tetapi keputusan persistensi dan validasi tetap diselesaikan bersama backend pada slice yang sama.

## Fase 4 — Staff/superadmin

Implementasikan role-aware menus; migrasikan tenant/user, booking/forms, products/cart bila aktif, billing, promo, services, portfolio/blog, studio/music, activity, API keys, webhooks, reminders. Definisikan dashboard metrics dari sumber data yang diverifikasi.

Template Studio parity mencakup katalog/demo, asset library built-in/upload, search/filter, metadata, batch upload, safe delete, replace/revert, drag-and-drop layout editor per section/layer, position/size/background/reveal animation, preview, undo/redo, draft/discard, base revision conflict handling, dan publish. Pertahankan permission designer untuk edit draft dan superadmin untuk publish sampai authorization review menyetujui perubahan.

**Gate:** workflow aktif parity atau perubahan disetujui; audit mutasi aktif; role boundaries dites.

Untuk Template Builder, mulai dari asset library dan manifest preview sampai publish revision end-to-end. Lanjutkan ke layout drag-and-drop setelah kontrak layout, versioning, konflik revision, dan renderer preview ditetapkan.

## Fase 5 — API/payment/jobs

Implementasikan payment option resolver, rekening manual BCA/DANA dan bukti wajib untuk direview admin/staf, nominal penuh tanpa parsial, unified attempts/confirmed ledger; Mayar API V2 adapter dan status reconciliation; pertahankan Midtrans/Duitku adapters; callback auth/order/amount/idempotency/transaction; API scopes; webhook delivery/retry; MCP/public auth bila terpakai; Artisan scheduled commands via cPanel cron dengan lock, batch, dry-run, timeout, log. Rujuk [Payment System Design](PAYMENT-DESIGN.md).

**Gate:** bukti manual wajib dan hanya admin/staf dapat review; nominal penuh/overpayment exception; Mayar V2 sandbox and transaction read-back; duplicate/replay/invalid callbacks; Midtrans/Duitku sandbox; expired payments; webhook retry; API permission; cron lulus.

## Fase 6 — Fresh initialization dan launch readiness

Bangun database target melalui migration Laravel dari kosong. Seed hanya role/permission, konfigurasi dasar, dan referensi katalog yang ditinjau; jangan seed PII, secret, akun default, atau transaksi. Sediakan factory/fixture sintetis, bootstrap superadmin sekali pakai, dan pemeriksaan bahwa seed aman dijalankan ulang. Inventaris aset/template legacy untuk porting hanya yang diperlukan dan lisensinya jelas. Validasi routing/domain, deployment, backup/restore sistem baru, pembayaran sandbox, smoke checks, cron, monitoring, serta rollback. Bila data nyata dibuat di sistem lama sebelum launch, perlakukan sebagai perubahan scope dan setujui mapping/import secara eksplisit.

**Gate:** fresh setup repeatable; semua fitur yang disepakati lulus acceptance; asset/theme/URL review selesai; staging restore dan launch runbook disetujui.

## Fase 7 — Hypercare/review

Pantau errors, login, RSVP, payment callbacks, webhooks, cron, DB, disk, latency. Rekonsiliasi payment/provider. Review template/aset legacy: keep/convert/retire dengan approval dan lisensi. Pertahankan redirect/endpoint lama hanya sesuai compatibility decision dan traffic/consumer check.

## Migration dan rollback

Staging berjalan terpisah dari production. Karena tidak ada data pelanggan produksi yang perlu dipindah, tidak dibutuhkan importer, dual-write, freeze window, atau final reconciliation data lama. Sebelum launch, backup database dan files baru, uji restore, gunakan schema migrations expand/contract, dan tetapkan rollback triggers termasuk tenant data leak, financial mismatch, atau critical route error. Callback gateway tetap diverifikasi.

## Quality strategy

- Unit: tenant context, roles, uang, slug, theme manifest/options, payment states, booking transitions.
- Feature: auth/policies, CRUD/publish, guests/RSVP, uploads, booking, invoice, API/webhook.
- Integration: gateway sandbox fixtures, signatures, retry, filesystem, scheduled jobs.
- Bootstrap: migrate/seed dari database kosong berulang, seed idempotency, fixture sintetis, backup/restore.
- Browser: admin/client, responsive, themes, keyboard/focus, form/loading/error states.
- Motion: reduced-motion/static fallback, cleanup, off-screen/tab visibility behavior, lazy-loaded decorative animation, dan dampak bundle.
- Security: IDOR/cross-tenant, CSRF/XSS, upload path/MIME, rate limit, secret leaks, webhook spoof/replay.
- Performance targets ditetapkan setelah production baseline tersedia.

## Keputusan discovery terbuka

1. Versi PHP/MySQL dan extensions aktual yang tersedia di hosting serta batas resource.
2. API/route/webhook/URL legacy yang wajib kompatibel dan sunset policy.
3. Mapping desain/aset tema lama ke tema baru, nama/key unik, lisensi, dan sumber aset sebelum masuk katalog rewrite.
4. Duplicate RSVP/guest, login identity, reserved slug, retention policies.
5. Marketing tetap static atau dimigrasi sebagai bagian release pertama.
6. Backup retention, rollback thresholds, domain dan jadwal launch.
