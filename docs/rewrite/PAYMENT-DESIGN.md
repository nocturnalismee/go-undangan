# Payment System Design — Go Undangan

**Status:** Proposal untuk rewrite  
**Tanggal:** 10 Desember 2026  
**Dokumen terkait:** [PRD](PRD.md) · [Implementation Plan](IMPLEMENTATION-PLAN.md) · [Roadmap](ROADMAP.md) · [Task Backlog](TASKS.md)

## 1. Tujuan

Sediakan beberapa pilihan pembayaran invoice dalam satu alur:

- Transfer manual ke rekening bank/e-wallet Go Undangan, misalnya BCA atau DANA.
- Mayar sebagai payment gateway.
- Midtrans dan Duitku tetap dapat diaktifkan bila akun dan credential merchant tersedia.

Metode ditampilkan hanya ketika konfigurasi aktif. Transfer manual memberi jalur yang tidak bergantung pada aktivasi API gateway; dokumen ini tidak mengasumsikan persyaratan legal/onboarding Mayar atau institusi keuangan.

**Pemisahan penting:** rekening BCA/DANA penerimaan invoice Go Undangan berbeda dari rekening hadiah digital milik pasangan di halaman undangan.

## 2. Kondisi sistem saat ini

Invoice publik bertoken saat ini menampilkan pembayaran online, rekening transfer, berita transfer, dan konfirmasi/bukti via WhatsApp. Online payment memakai Midtrans atau Duitku dengan payment attempt dan callback. Pembayaran manual yang dicatat superadmin masuk ke invoice payment ledger dan dapat mengaktifkan service saat invoice lunas. Belum ada workflow review bukti transfer invoice yang terstruktur; upload bukti booking adalah flow berbeda.

Karena itu transfer manual rewrite meliputi instruksi rekening, submission referensi/bukti, antrean verifikasi, dan approval/rejection yang tercatat. Jangan mencampur rekening perusahaan pada invoice dengan rekening hadiah undangan.

## 3. Opsi pembayaran dan konfirmasi

| Opsi | Pembayar | Konfirmasi |
|---|---|---|
| BCA/manual bank | Lihat rekening, salin nomor/berita transfer, transfer, kirim referensi/bukti | Staf mencocokkan mutasi bank dan menyetujui |
| DANA/manual wallet | Lihat identitas penerima, transfer, kirim referensi/bukti | Staf mencocokkan transaksi dan menyetujui |
| Mayar | Buka hosted payment link | Webhook sebagai notifikasi; server verifikasi status transaksi melalui API |
| Midtrans/Duitku | Buka hosted checkout | Callback/status provider diverifikasi oleh adapter |

Payment option resolver hanya menampilkan metode aktif. Mayar dapat menjadi satu hosted checkout atau opsi per-channel bila channel aktif pada akun dan dapat dipilih API. Credential disimpan hanya di environment server. Perubahan rekening berlaku untuk attempt baru; attempt lama menyimpan snapshot informasi yang dilihat pembayar.

## 4. Domain design

Invoice → payment option resolver → payment attempt → confirmation workflow → confirmed payment ledger → invoice status recalculation → service activation once.

- **Invoice:** tagihan dan status bisnis.
- **Payment attempt:** upaya/metode checkout; belum berarti uang diterima.
- **Payment proof:** referensi/file yang dikirim pembayar; belum terverifikasi.
- **Invoice payment ledger:** hanya pembayaran terkonfirmasi dan sumber hitung total paid.
- **Provider adapter:** menerjemahkan request, response, callback, status query, dan error.
- **Service activation:** setelah invoice Paid, idempotent.

## 5. Alur transfer manual

1. Pembayar membuka invoice link bertoken/dashboard; server menghitung sisa invoice atau stage.
2. Pembayar memilih tujuan; sistem membuat attempt awaiting_payment dengan nominal, expiry, reference, dan snapshot rekening/instruksi.
3. Halaman menampilkan rincian transfer serta tombol salin.
4. Pembayar transfer di luar aplikasi, mengisi informasi transfer, dan wajib mengunggah bukti file; attempt menjadi awaiting_review hanya setelah bukti valid tersimpan. Reference transaksi boleh menjadi informasi tambahan.
5. Staf mencocokkan nominal, tanggal, reference, bukti dengan mutasi rekening/wallet.
6. Approval mengunci invoice, memeriksa saldo, membuat ledger payment, merekalkulasi status, mencatat reviewer, dan mengaktifkan service jika lunas.
7. Rejection wajib beralasan; invoice tetap outstanding dan pembayar dapat mengirim bukti lain atau memilih metode lain.

Bukti tidak otomatis menandai invoice lunas. File disimpan privat, MIME/ukuran dibatasi, akses dibatasi ke pembayar pemilik token dan admin/staf berwenang. Bukti file wajib; reference transaksi boleh menjadi informasi tambahan.

Hanya role `admin` dan `superadmin` yang boleh menyetujui atau menolak submission. Client dan designer tidak boleh melakukan review. Semua keputusan wajib menyimpan reviewer, waktu, alasan, dan audit event.

## 6. Alur Mayar dan gateway lain

1. Pembayar memilih provider; server mengecek provider aktif dan invoice masih payable.
2. Laravel membuat payment request melalui adapter dan menyimpan request ID, transaction ID, hosted URL, expected amount, expiry, dan internal correlation ID.
3. Pembayar dialihkan ke hosted checkout. Redirect browser hanya feedback UI.
4. Callback/webhook menjadi notifikasi; autentikasi callback, deduplication, amount/order matching, dan status read-back dilakukan sebelum settlement.
5. Di dalam transaction, sistem mengunci invoice/attempt, membuat ledger entry idempotent, menghitung ulang invoice, dan menjalankan service activation satu kali.
6. Scheduler merekonsiliasi attempt pending dengan provider API bila callback terlambat/gagal.

Mayar callback authentication belum dibuktikan dari dokumentasi yang diperiksa; sebelum terkonfirmasi, perlakukan webhook sebagai notifikasi tidak tepercaya dan verifikasi status via server-to-server API.

## 7. Nominal, duplicate, dan late payment

- Partial payment tidak didukung. Pembayaran harus melunasi seluruh nominal yang jatuh tempo pada invoice atau stage tersebut. Jika invoice memakai beberapa stage, tiap stage tetap harus dibayar penuh secara terpisah.
- Nominal kurang tidak disetujui sebagai settlement; minta pembayar mengirim pelunasan sesuai alur yang ditetapkan staf. Kelebihan nominal masuk reconciliation queue untuk penanganan manual dan tidak mengubah ledger otomatis.
- Nilai confirmed yang melebihi saldo masuk ke overpayment/reconciliation review; jangan buang transaksi atau mengaktifkan service dua kali.
- Callback dan approval manual dikunci per invoice/stage. Unique provider transaction/reference dan idempotency key mencegah posting ganda.
- Attempt lama dapat sukses terlambat setelah pembayar berpindah metode. Catat dan rekonsiliasi; jangan mengandalkan browser return.
- Invoice Paid/Cancelled tidak menerima attempt baru. Status invoice dihitung dari ledger, due date, dan cancellation rules; status attempt tidak langsung mengubah invoice.
- Ledger normal bersifat append-only. Koreksi memakai reversal/adjustment dan audit reason, bukan delete diam-diam.

State attempt yang disarankan: created, awaiting_payment, awaiting_review, pending, succeeded, rejected, failed, expired, cancelled, superseded, review_required.

## 8. Logical database design

| Entitas | Tujuan |
|---|---|
| invoices, invoice_stages | Tagihan dan nominal DP/cicilan/final |
| payment_destinations | Bank/e-wallet manual: type, label, institution, account identifier/name, instructions, enabled, sort, version |
| payment_attempts | Invoice/stage, method, provider, amount, status, internal reference, provider IDs, checkout URL, expiry, destination snapshot |
| payment_proofs | Attempt, private file key, sender/reference, stated amount/date, submit time, reviewer/result/reason |
| invoice_payments | Confirmed ledger: invoice/stage, amount, paid time, source/provider, unique attempt/provider reference, confirmer |
| provider_webhook_events | Provider, event ID/idempotency key, attempt correlation, processing state, safe payload reference/hash |
| payment_provider_settings | Enabled/environment metadata; API secrets tetap di environment |

Lock invoice/stage saat settle; saldo dihitung ulang dalam transaction. Bukti file tidak punya public URL. Nominal integer rupiah atau DECIMAL, jangan float. Rekening invoice perusahaan terpisah dari rekening hadiah pasangan. Pending manual attempts menyimpan snapshot rekening supaya perubahan konfigurasi tidak mengubah instruksi lama.

## 9. Mayar API

Dokumentasi awal yang diberikan mengarah ke API V1, tetapi Mayar menyatakan V1 deprecated per 1 Oktober 2026. Rewrite harus memakai **API V2**. V2 memakai Bearer API key, response envelope statusCode/messages/data, production base https://api.mayar.id/hl/v2, dan sandbox https://api.mayar.io/hl/v2.

Single payment request menggunakan POST /payments/create dan mengembalikan request ID, transaction ID, hosted link. Optional paymentMethod dapat membatasi QRIS, beberapa VA bank, dan e-wallet termasuk DANA; channel harus aktif pada merchant. Jangan hardcode channel sebelum memeriksa konfigurasi akun.

Mayar CLI adalah CLI Node untuk administrasi/testing, bukan dependency runtime Laravel. Laravel memanggil REST API V2 melalui HTTP client. CLI dapat membantu operator memeriksa akun, payment links, transaksi, QR, dan webhook.

**Production gate:** verifikasi mekanisme autentikasi/signature webhook, retry, expiry, channel availability, dan status query Mayar di docs/account terbaru. Sampai selesai, jangan percaya webhook saja: lakukan server-to-server transaction lookup sebelum membuat ledger.

Referensi:
- [API V2 introduction](https://docs.mayar.id/api-reference-v2/introduction)
- [V1 to V2 migration guide](https://docs.mayar.id/api-reference-v2/migration-from-v1)
- [Create single payment request](https://docs.mayar.id/api-reference-v2/reqpayment/create)
- [Get transaction detail](https://docs.mayar.id/api-reference-v2/transaction/detail)
- [Register webhook URL](https://docs.mayar.id/api-reference-v2/webhook/registerurlhook)
- [Mayar CLI](https://github.com/mayarid/mayar-cli)

## 10. Admin, buyer, rollout

**Superadmin settings:** enable/disable provider per environment; CRUD rekening bank/e-wallet, recipient, instructions, ordering; audit changes; pending attempt snapshots; lihat provider/webhook/reconciliation status tanpa menampilkan secret.

**Invoice page:** tampilkan hanya metode aktif; jelaskan manual review versus gateway auto-confirmation; tampilkan nominal, tujuan, instruksi, expiry, submission dan status bukti; browser return tidak berarti paid.

**Staff review:** filter invoice/tenant/method/status; buka bukti berizin; approve/reject dengan alasan; cegah concurrent duplicate approval; mismatch/late success/overpayment masuk reconciliation queue.

Rollout: payment domain dan ledger → manual destination/review flow → Mayar V2 sandbox/verification → Midtrans/Duitku behind feature flags → sandbox reconciliation/operational sign-off → production enablement.

Acceptance mencakup manual submit dengan bukti wajib, approval/rejection oleh admin/staf saja, nominal penuh tanpa partial payment, overpayment exception, duplicate proof/concurrent review, expiry, callback replay/invalid auth/amount mismatch, server-side status query, late success, invoice lock, service activation once, disabled provider, no secret leakage, network failure, dan manual-only mode tanpa gateway.

## 11. Keputusan operasional yang perlu dikonfirmasi

- Mayar account eligibility, channel, webhook auth/signature, retry, expiry dan status semantics di sandbox/production.
- Mayar satu hosted checkout atau opsi channel tersendiri.
- Owner rekonsiliasi/refund/overpayment.
