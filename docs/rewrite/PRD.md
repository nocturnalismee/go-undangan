# Product Requirements Document — Rewrite Go Undangan

**Status:** Draft | **Tanggal:** 10 Desember 2026  
**Dokumen terkait:** [Payment System Design](PAYMENT-DESIGN.md) · [Implementation Plan](IMPLEMENTATION-PLAN.md) · [Roadmap](ROADMAP.md) · [Task Backlog](TASKS.md)

## Overview

Go Undangan adalah platform undangan digital multi-tenant. Pengguna mengelola undangan pernikahan, membagikan URL publik, mengelola tamu/RSVP, serta menggunakan layanan berbayar yang dikelola tim internal.

Rewrite memindahkan sistem PHP procedural menjadi aplikasi modular yang lebih mudah dipelihara tanpa kehilangan data, URL publik, fitur aktif, atau tampilan undangan. Dashboard memakai UI custom; Filament tidak digunakan.

**Keputusan yang telah disepakati**
- Backend Laravel 13; database MySQL.
- Dashboard admin/client: Vue 3 + Inertia dengan UI custom.
- Anime.js v4 menjadi animation engine opsional untuk choreography kompleks pada tema undangan baru dan landing page.
- Undangan publik: Blade server-side rendering (SSR).
- Target cPanel/shared hosting; Node hanya untuk build aset, bukan runtime production.
- theme.json menjadi standar tema baru.
- Template legacy tetap didukung sementara dan direview setelah inventory pemakaian.
- Semua fitur yang masih digunakan masuk scope; migrasi dilakukan bertahap.

Laravel 13 memerlukan PHP 8.3 atau lebih baru. Source saat ini dikonfigurasi untuk PHP 8.1, sehingga upgrade dan verifikasi hosting menjadi prasyarat. Referensi: [Laravel 13 deployment requirements](https://laravel.com/php/docs/deployment) · [Laravel 13 starter kits](https://laravel.com/php/docs/13.x/starter-kits).

## Requirements

### Goals dan ukuran keberhasilan

1. Memindahkan aturan bisnis ke modul Laravel dengan batas tanggung jawab jelas.
2. Menjaga tenant isolation untuk data, file, aksi admin, dan endpoint.
3. Mempertahankan undangan aktif, konten, slug, media, RSVP, dan guest links.
4. Menyediakan dashboard custom responsif untuk superadmin, staf, dan client.
5. Mempertahankan pembayaran, booking, invoicing, API, webhook, cron, katalog, dan konten marketing yang masih dipakai.
6. Migrasi dapat diulang, direkonsiliasi, dipantau, dan dipulihkan.

Keberhasilan diukur dengan: aplikasi dapat dibangun berulang dari database kosong; tidak ada akses lintas-tenant; kontrak URL/API yang dipertahankan bekerja; callback pembayaran idempotent; seluruh fitur parity dan fitur yang disepakati lulus acceptance di staging; deploy cocok dengan limit hosting; backup/restore dan operasi pascarilis siap.

### Pengguna dan role

| Pengguna | Tujuan | Batas |
|---|---|---|
| Tamu/pengunjung | Membuka undangan, RSVP, melihat acara, mengirim ucapan/hadiah | Hanya data publik dan aksi yang diizinkan |
| Client | Mengelola undangan, tema, tamu, RSVP, layanan, invoice | Tenant milik/yang ditugaskan |
| Admin operasional | Booking, formulir, pengingat sesuai penugasan | Tidak otomatis berhak superadmin |
| Designer | Template studio dan aset sesuai izin | Terbatas ke modul desain |
| Superadmin | Tenant, user, katalog, payment, operasional, konten, konfigurasi | Mutasi sensitif tercatat |

Role target mencakup superadmin, admin/staf, designer, client. Pada workflow pembayaran manual, hanya superadmin dan admin/staf yang boleh menyetujui atau menolak bukti.

### Fungsional

- Registrasi/login/logout, pemulihan kredensial, session aman, rate limiting, role access.
- Tenant management dengan ownership check server-side pada setiap request tenant-scoped.
- Client mengubah konten, tema, theme options, preview, publish, dan status undangan.
- Halaman publik mendukung slug, redirect slug lama, metadata share/SEO, personalisasi tamu, guest token, RSVP/ucapan, galeri, video, musik, peta, wishlist/hadiah, ICS sesuai tema.
- Tamu mendukung fitur impor/ekspor yang ada, link personal, grup, pax, dan open tracking.
- RSVP mendukung baca, visibility/moderation, dan export sesuai izin.
- Booking dan form dinamis mendukung status, estimasi, bukti pembayaran, follow-up, client/invoice.
- Katalog produk/paket, cart bila masih digunakan, promo, invoice/items/stages, pembayaran manual/online dipertahankan.
- Pembayar dapat memilih transfer manual BCA/DANA (atau tujuan lain yang dikonfigurasi), Mayar, Midtrans, atau Duitku yang aktif.
- Transfer manual mendukung instruksi rekening, bukti upload privat yang wajib, antrean review, approval/rejection beralasan oleh admin/staf, nominal penuh tanpa pembayaran parsial, dan audit. Bukti upload tidak otomatis menandai lunas.
- Mayar V2 mendukung hosted payment request, callback/status reconciliation, idempotensi, dan status. Midtrans/Duitku tetap mendukung create, callback, signature check, payment attempts, dan status.
- Semua provider memakai payment attempt terpisah dari confirmed invoice payment ledger. Hanya ledger terkonfirmasi yang menentukan status lunas dan aktivasi service.
- API key berscope, webhook HMAC dengan retry, OpenAPI, dan MCP dipertahankan setelah usage inventory.
- Template/studio, musik, blog, portfolio, layanan, user, activity log, dan reminders dipertahankan sesuai penggunaan.
- Scheduled task dijalankan melalui cron cPanel tanpa worker daemon wajib.
- Upload memvalidasi MIME/ukuran, nama file, tenant authorization, persistent storage, dan URL kompatibel. Laravel Filesystem mengabstraksikan penyimpanan; local disk menjadi default, object storage S3-compatible dapat dikonfigurasi tanpa mengubah domain aplikasi.

### Non-fungsional

- Tenant isolation dijaga backend policy/query; UI bukan security boundary.
- Perubahan payment, invoice, tenant, role, key, webhook, dan publish punya audit trail.
- Secret/token/PII sensitif tidak masuk log atau response umum.
- Semua mutasi punya validation, CSRF/token auth yang sesuai, rate limit, error format konsisten.
- Halaman publik cepat di mobile; media dioptimalkan dan cache sesuai.
- Zona waktu eksplisit, default bisnis saat ini Asia/Jakarta, diverifikasi pada discovery.
- Backup database/file dapat dipulihkan pada staging.
- Production tidak perlu Node runtime permanen.
- Animasi menghormati prefers-reduced-motion dan tidak menunda konten utama.
- Migrasi menghasilkan laporan sukses/gagal per entitas dan aman dijalankan ulang.

## Core Features

### Undangan publik
Slug resolver dan redirect; publish/start/expiry gate; owner preview; SSR; share metadata; data tema/konten; guest personalization; RSVP/ucapan; galeri/media; maps; gift; ICS; status 404/403/410.

### Dashboard client
Ringkasan tenant; editor konten/settings; theme picker/options; preview/publish; upload/gallery; guests/RSVP; invoice/payment/service/booking/integrations/profile sesuai role.

### Dashboard internal/superadmin
Tenant/users/roles; booking/forms; catalog/products/promos; invoices/payments; services; blog/portfolio; template studio/music; integrations/API/webhooks; activity/reminders. UI terinspirasi gambar Spike Admin (sidebar/header/cards/charts/tables/panels), tetapi memakai brand Go Undangan.

**Template Builder / Template Studio adalah fitur admin inti**, bukan sekadar katalog. Parity mencakup katalog/demo; asset library untuk aset bawaan dan upload dengan kategori, search/filter, metadata, batch upload, replace/revert, dan safe delete; editor layout drag-and-drop per section/layer untuk posisi, ukuran, background, serta reveal/animasi; preview; undo/redo; draft, discard, dan publish; serta deteksi draft yang dibuat dari base layout version berbeda. Designer dapat mengedit draft, sedangkan publish mengikuti kebijakan saat ini (superadmin). Replacement aset bawaan harus memberi peringatan karena berdampak pada semua undangan yang memakai tema tersebut.

### Pembayaran, marketing, dan integrasi
Transfer BCA/DANA manual, Mayar, Midtrans, dan Duitku muncul sesuai konfigurasi aktif. Rekening perusahaan invoice terpisah dari rekening hadiah undangan. Marketing domain, pricing, theme catalog, login/register, blog, portfolio, legal pages, sitemap tetap berfungsi. ICS, OpenAPI, MCP, webhook, cron masuk compatibility matrix. Reminder tetap draft/manual bila itu perilaku aktual; pengiriman eksternal tidak berubah diam-diam. Detail state, skema, dan alur pembayaran ada di [Payment System Design](PAYMENT-DESIGN.md).

## User Flow

### Buat undangan
1. Client login dan masuk ke tenant sendiri.
2. Memilih tema; theme.json untuk tema baru, legacy didukung selama periode kompatibilitas.
3. Mengisi konten, mengunggah media, mengatur opsi, preview draft.
4. Server memvalidasi tenant, data, dan file; perubahan disimpan.
5. Publish memvalidasi slug, state, dan periode.
6. Client membagikan slug atau guest link.

### Tamu RSVP
1. Membuka slug/personal link.
2. Sistem menyelesaikan redirect dan memvalidasi publish state.
3. Server render konten dan nama tamu yang disanitasi.
4. RSVP/ucapan divalidasi, diberi rate limit, dan memakai duplicate policy yang diputuskan saat discovery.
5. Client melihat data pada dashboard.

### Booking/pembayaran
1. Pengunjung mengirim booking melalui form.
2. Tim memproses status, relasi client/produk, dan invoice.
3. Client membayar manual atau melalui gateway.
4. Callback diverifikasi dan diproses idempotent dalam transaksi database.
5. Payment/invoice/service/audit diperbarui; dashboard dan webhook/event menunjukkan state konsisten.

## Architecture

- Modular monolith Laravel, satu codebase/database; bukan microservices pada rewrite awal.
- Modul: Identity & Access, Tenants/Invitations, Themes/Studio, Guests & RSVP, Booking/CRM, Catalog & Billing, Payments, Integrations/Webhooks, Marketing Content, Operations.
- Controller HTTP; policy/form request untuk access/validation; service/action untuk business rules; transactions untuk mutasi multi-record.
- Vue 3 + Inertia untuk dashboard custom; Blade SSR untuk invitation dan public metadata pages.
- Vite menghasilkan bundle statis; Node hanya pada development/CI/build.
- Scheduler/queue dipanggil melalui cPanel cron. Driver DB/file atau synchronous dipilih menurut batas hosting; Redis/daemon bukan syarat awal.
- Laravel Filesystem memakai local persistent disk sebagai default dan dapat dikonfigurasi ke object storage S3-compatible; binary media tidak masuk database.
- Midtrans/Duitku adapter memisahkan domain payment dari payload provider.
- Payment option resolver menggabungkan metode manual dan provider yang aktif. Manual proof memerlukan review staf; online gateways tidak dianggap lunas dari browser redirect.
- Payment attempt, proof, confirmed ledger, dan invoice lifecycle dipisahkan; settlement manual/provider idempotent dan diproses dalam transaction.
- Callback memvalidasi signature/order/amount/idempotency; webhook outbound mencatat delivery, HMAC, retry/backoff, timeout, terminal status.
- API publik versioned, OpenAPI, API keys scoped/revocable.

### Kompatibilitas template

`theme.json` + shared engine adalah satu-satunya format tema runtime untuk rewrite. Setiap tema bawaan memiliki folder sendiri di repository, dengan `theme.json`, preview, aset, dan metadata lisensi. Shared renderer menghindari duplikasi fitur antar tema; manifest hanya merujuk path relatif tervalidasi. Aset rilis disajikan melalui URL versioned. Upload admin dan media undangan disimpan terpisah dari folder kode/release. Layout publish menjadi revision immutable agar perubahan tema tidak mengubah undangan aktif secara tak sengaja. **Tema lama tidak dibawa sebagai runtime/renderer kompatibilitas.** Desain dan aset tema lama digunakan sebagai bahan untuk membangun tema baru; aset yang dipertahankan atau diadaptasi harus melalui review lisensi dan sumbernya dicatat. Setiap tema baru wajib memakai nama tampilan dan theme key yang berbeda dari tema lama, dengan pemetaan nama lama → nama baru di inventory agar nama lama tidak terpakai ulang di katalog rewrite. Content view model digunakan oleh renderer baru. Registry memvalidasi manifest, sections, tokens, options, assets, dan version. Kontrak URL/DOM/event JS untuk RSVP, envelope, player, galeri ditinjau dan diimplementasikan ulang pada shared engine. Detail struktur ada di [Theme Asset Structure](THEME-ASSET-STRUCTURE.md).

Anime.js dipakai melalui shared animation adapter dan modular imports dari Vite. Tema hanya mendeklarasikan preset/opsi motion tervalidasi dalam manifest; jangan mengeksekusi JavaScript tema arbitrer dari database. Gunakan Anime.js untuk timeline, SVG, dan choreography ornamen yang memang memerlukannya. Efek sederhana tetap memakai CSS atau WAAPI. Hormati reduced motion, sediakan tampilan statis, dan lazy-load animasi dekoratif agar konten utama tidak tertunda.

Untuk ikon UI, utamakan Blade Icons yang sudah tersedia dan konsisten dengan design system. Jika dibutuhkan ikon tambahan, sumber yang diperbolehkan termasuk [Dashboard Icons](https://dashboardicons.com/icons) dan [SVG Repo](https://www.svgrepo.com/). Sebelum memasukkan aset, periksa lisensi/atribusi ikon yang dipilih, simpan sumber dan lisensinya di metadata/asset inventory, optimalkan ukuran SVG, dan sanitasi SVG sebelum digunakan atau diunggah. Jangan menyematkan SVG pihak ketiga mentah yang belum ditinjau.

Layout Builder terpisah dari editor konten client: layout menyimpan posisi/ukuran/animasi elemen per template sebagai draft/published dan menyimpan base revision untuk mendeteksi perubahan upstream. Asset metadata dan file references ikut dimigrasikan. Upload/SVG sanitization, replacement/revert, publish permission, dan cache invalidation termasuk security/compatibility boundary.

Landing page marketing dapat memakai Anime.js untuk animasi terpilih setelah performa baseline dan aksesibilitas diperiksa. Landing page berada pada situs/deploy terpisah saat ini, jadi animasi dibundle pada frontend marketing dan tidak menambah dependency runtime backend.

### Deployment

Hosting mandiri yang dipilih pengguna dinilai sesuai kebutuhan target. Sebelum deploy, catat versi PHP/ekstensi/MySQL aktual, cron, outbound HTTP, batas proses/disk, jalur deploy, dan pengaturan document root pada staging. Laravel 13 memerlukan PHP >=8.3; targetkan 8.5 hanya jika hosting menyediakannya. Secret ada di environment, bukan repo/artifact. Upload dan .env tidak ikut release package. Deploy punya backup, migration, smoke checks, monitoring, rollback. Jangan mengekspos source/vendor/storage privat.

## Database

### Prinsip

- MySQL/InnoDB tetap sumber kebenaran; versi/limit hosting diverifikasi.
- utf8mb4; indeks/unique constraints sesuai penggunaan; foreign keys bila cocok dengan data historis.
- Tenant ID konsisten pada data tenant-scoped; uang memakai tipe presisi dan satu aturan perhitungan.
- Mutasi lintas-record dalam transaction.
- Rewrite dimulai dengan database aplikasi kosong. Laravel migrations satu-satunya mekanisme schema; tidak ada import record pelanggan/transaksi produksi atau dual-write dari aplikasi lama.
- Seed hanya data referensi yang aman dan idempotent (mis. role/permission, konfigurasi dasar, katalog tema yang sudah ditinjau). Jangan masukkan PII, secret, akun default, atau transaksi ke seed. Buat akun superadmin pertama melalui bootstrap CLI/setup satu kali yang aman; gunakan fixture sintetis untuk development dan staging.
- JSON hanya untuk konfigurasi/struktur fleksibel, bukan pengganti relasi/constraint finansial.
- Referensi file menyimpan disk dan key relatif, bukan URL provider; private/public delivery dibedakan dan URL dihasilkan melalui storage URL service.
- Aturan penyimpanan dan konversi waktu eksplisit.

### Logical schema

| Domain | Entitas inti | Constraint/relasi |
|---|---|---|
| Identity/tenant | apps/tenants, users, sessions, login_attempts | Tenant punya client; akses internal via policy |
| Invitation | content sections, gallery, guests, rsvp, slug_redirects | Tenant scoped; slug/guest token unik sesuai rule |
| Themes | templates, studio_assets, studio_layouts, music_library | Theme key/version tervalidasi; aset punya scope |
| Catalog/billing | products, product_photos, cart_items, invoices, invoice_items, invoice_payments, invoice_stages, payment_destinations, payment_attempts, payment_proofs, promo_codes, app_services | Invoice punya items/stages; attempt/proof bukan confirmed payment; tujuan manual terpisah dari gift accounts |
| Booking/CRM | booking_forms, bookings, billing_reminders, followup_optouts | Booking terhubung form/client/invoice; reminder deduplicated dan menghormati opt-out |
| Integration/audit | api_keys, webhook_endpoints, webhook_deliveries, provider_webhook_events, activity_log, rate_limits | Secret aman; event/delivery idempotent; detail di Payment System Design |
| Marketing | web_blog, web_portofolio | Slug dalam scope unik; draft/published; preview token terbatas |

Source saat ini menyimpan konten pada content(section, app_id, data), dengan settings/theme options berbentuk JSON. Default rewrite: pertahankan section/payload dengan validasi/versioning; normalisasi hanya bila ada kebutuhan query/constraint. Discovery membuat field-level mapping dari schema produksi, yang tidak tersedia di workspace.

Database baru dibuat melalui Laravel migrations dari kondisi kosong. Data referensi dibuat dengan seed idempotent, sedangkan data demo/uji dibuat sintetis. Template dan aset legacy ditinjau lalu dipindahkan secara selektif dengan manifest/checksum dan validasi lisensi; record pelanggan, booking, RSVP, dan transaksi produksi tidak diimpor. Jika ada data nyata yang dibuat di sistem lama sebelum launch, perubahan scope memerlukan keputusan dan mapping terpisah.

## Tech Stack

| Area | Pilihan | Catatan |
|---|---|---|
| Backend | PHP 8.5 target, Laravel 13 | Minimum PHP 8.3; upgrade hosting adalah gate |
| Database | MySQL/InnoDB | Dipertahankan pada awal |
| Dashboard | Vue 3 + Inertia 3 + TypeScript | Custom UI, tanpa Filament |
| Public | Blade SSR | Invitation dan metadata share |
| CSS/build | Tailwind CSS 4 + Vite | Bundle statis, tokens brand |
| Animasi | Anime.js v4, modular imports | Tema baru dan landing page untuk motion kompleks; CSS/WAAPI untuk efek sederhana; reduced-motion fallback wajib |
| Session/cache/queue | Laravel drivers yang cocok hosting | Tidak mewajibkan Redis/daemon |
| Storage | Laravel Filesystem; persistent local default, S3-compatible object storage opsional | Simpan disk + key; pisahkan public/private dan kategori file; konfigurasi credentials melalui environment |
| Scheduled jobs | Laravel Scheduler/Artisan via cPanel cron | Tidak ada daemon permanen |
| API docs | OpenAPI | Pertahankan contract aktif |
| Payments | Manual bank/e-wallet transfer + Mayar API V2 + Midtrans + Duitku | Provider aktif berdasarkan konfigurasi; detail desain di Payment System Design |
| Tests | PHPUnit atau Pest; browser smoke/E2E sesuai kapasitas | Pilih satu saat bootstrap |

Laravel Vue starter kit resmi menggunakan Inertia 3/Vue 3 dan dapat dikustomisasi. Referensi: [Laravel starter kits](https://laravel.com/php/docs/13.x/starter-kits).

## Scope, asumsi, risiko, acceptance

- Tidak ada perubahan product rules besar yang disetujui; semua fitur aktif masuk compatibility scope.
- Gambar Spike Admin adalah referensi visual, bukan penyalinan brand/aset.
- Tema lama tidak menjadi bagian runtime rewrite; desain/asetnya menjadi bahan tema baru `theme.json`, dengan nama dan key berbeda serta review lisensi dan pencatatan sumber aset.
- Marketing site boleh tetap static pada fase awal selama API kompatibel.
- Tanggal, budget, traffic, versi MySQL, dan kapasitas hosting belum diketahui.
- Tidak ada dataset produksi untuk diimpor karena proyek baru akan dimulai. Strategi yang disarankan adalah fresh schema, seed referensi, dan data uji sintetis; inventarisasi perilaku, template, media, URL, dan kontrak integrasi legacy tetap diperlukan.
- Risiko: runtime hosting; cross-tenant leak; visual theme changes; payment callback loss/duplication; broken media/URLs; cron limits; unknown API consumers. Mitigasi dicatat di implementation plan dan launch gates.

Acceptance: seluruh role mengikuti izin; client edit-preview-publish; tema dan fitur parity diuji desktop/mobile; slug/guest token/RSVP/media/ICS mengikuti compatibility matrix yang dipilih; booking/invoice/manual transfer proof review/Mayar/Midtrans/Duitku/callback konsisten; API/webhook/OpenAPI/MCP/marketing/cron aktif lulus; bootstrap dari database kosong repeatable; backup/restore/deploy/rollback dicoba di staging.
