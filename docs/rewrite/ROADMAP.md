# Roadmap — Rewrite Go Undangan

Fase menggunakan exit gates, bukan tanggal kalender. Hosting mandiri sudah dikonfirmasi sesuai kebutuhan; versi runtime dan batas resource dicatat saat staging. Tidak ada data produksi untuk dipindah. Fase adalah urutan engineering internal; seluruh fitur parity yang disepakati dan fitur baru yang diminta harus tersedia sebelum rilis publik pertama. Eksekusi memakai vertical slices: UX/domain/API contract dulu, lalu schema/backend dan UI diselesaikan bersama untuk satu alur.

| Tahap | Hasil | Dependensi | Exit gate |
|---|---|---|---|
| 0 Discovery/hosting | Route/API/role matrix, ERD, inventory tema/media, capability report | Source, hosting | Runtime/scope/compatibility disepakati; perilaku legacy dipahami |
| 1 Foundation | Laravel 13, MySQL, auth/policy, tenant boundary, dashboard shell, Anime.js adapter, CI/staging | Tahap 0; PHP >=8.3 | Staging deploy dan authorization lulus |
| 2 Public invitation | Slug, SSR, theme.json engine, motion presets, preview, RSVP/guest, media, ICS | Foundation dan inventories | URL/theme/reduced-motion checks disetujui |
| 3 Client dashboard | Custom Vue/Inertia, editor, picker, guests/RSVP, invoice/service | Foundation + view model | Client flow dan tenant isolation lulus |
| 4 Internal dashboard | Booking, billing, catalog, content, Template Studio/Builder, integrations | Role matrix, module models | Workflow aktif selesai dan audit aktif |
| 5 API/payments/jobs | Manual transfer review, Mayar V2, Midtrans/Duitku adapters, callbacks, compatibility API, webhooks, cron | Billing, provider sandbox/config | Settlement, reconciliation, replay/security/retry lulus |
| 6 Fresh initialization/launch readiness | Empty schema bootstrap, seed referensi, synthetic fixtures, asset/theme review, deploy/restore rehearsal, launch runbook | Semua fitur dan integrasi; staging | Bootstrap repeatable, acceptance lulus, backup/restore dan rollback siap |
| 7 Launch/hypercare | Rilis publik, monitoring, perbaikan mismatch, review kompatibilitas legacy | Tahap 6 | Tidak ada incident kritis; operasional stabil |

## Release increments

**A — Platform shell:** Deployable app, role-aware dashboard, tenant context, observability, schema conventions, asset pipeline, staging.

**B — First public invitation:** Vertical slice data tenant → editor minimum → theme render → personal link → RSVP → dashboard view. Fixture representatif; satu tema tidak menggantikan inventory.

**C — Feature-complete first release:** seluruh fitur legacy yang disetujui, dashboard admin/client, Template Builder, booking, invoice, produk, transfer manual dengan bukti wajib dan review admin/staf, Mayar, Midtrans/Duitku, webhooks, reminders, API keys, cron, blog/portfolio, theme.json, dan animasi Anime.js yang disepakati termasuk landing page. Fase-fase A–C adalah urutan implementasi; tidak ada rilis publik parsial. Payment design: [PAYMENT-DESIGN.md](PAYMENT-DESIGN.md).

**D — Greenfield launch:** deploy schema baru dari kosong, seed data referensi, bootstrap admin dengan aman, verifikasi aset/template dan kontrak URL terpilih, backup/restore, smoke checks, aktifkan callback/cron, rilis dan hypercare. Tidak ada importer atau final migration data produksi.

## Critical path

Hosting capability check → route/feature/theme reference inventory → foundation/tenant security → invitation SSR/theme.json engine → client dan admin dashboard termasuk Template Builder → payments/operations/API → empty-database bootstrap dan full acceptance → launch rehearsal → rilis pertama.

Design system dan dashboard shell dibuat awal, paralel dengan foundation backend. Mock/synthetic fixtures dipakai untuk memvalidasi visual, bukan sebagai pengganti backend sampai akhir. Setiap fitur kemudian dibangun end-to-end per vertical slice dengan kontrak request/response yang jelas. Marketing site boleh tetap static selama API compatibility disiapkan, tetapi motion landing page yang disepakati tetap masuk scope rilis pertama.

## Release gates

- **Security:** tenant/role boundaries, secret, uploads, callback signature.
- **Compatibility:** URL, API, webhook, theme, marketing.
- **Data:** fresh schema bootstrap/seed repeatability, synthetic fixtures, asset/file references and checksum, no secrets/PII in repository.
- **Operations:** restore, cron, logs, monitoring, deploy/rollback rehearsal.
- **Product:** visual sign-off dan admin/client workflow acceptance.
