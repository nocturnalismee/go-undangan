# Theme dan Template Asset Structure

## Keputusan

Setiap tema bawaan memiliki satu direktori sumber di repository. Manifest `theme.json` menjadi entry point tema; aset visual diletakkan di dalam direktori tema yang sama. Komponen dan perilaku umum memakai shared renderer supaya tiap tema tidak menggandakan fitur RSVP, galeri, musik, aksesibilitas, dan SEO. Desain/aset tema lama boleh dipakai sebagai bahan dan diadaptasi ke struktur ini, tetapi setiap tema hasil rewrite harus mempunyai display name dan theme key baru yang berbeda dari nama/key lama.

```text
resources/themes/
  klasik-jawa/
    theme.json
    preview.webp
    assets/
      images/
      fonts/
      icons/
      decorations/
    license.json
  modern-minimal/
    theme.json
    preview.webp
    assets/
      images/
      fonts/
      icons/
      decorations/
    license.json
```

Isi folder adalah sumber tema yang version-control: manifest, preview, aset bawaan, dan metadata lisensi. Hindari menyimpan aset yang sama berulang di banyak tema; aset bersama dapat berada di shared asset catalog dan dirujuk melalui key yang tervalidasi.

## Registry dan URLs

- Registry membaca manifest tema pada build/deploy, memvalidasi schema, key unik, versi, section/component yang diizinkan, opsi, serta semua file yang direferensikan.
- `theme.json` menyimpan path relatif seperti `assets/decorations/flower.svg`, bukan absolute URL atau path filesystem.
- Pipeline release menyalin aset bawaan ke lokasi statis versioned, misalnya `public/themes/{theme-key}/{theme-version}/...`. URL publik dihasilkan oleh helper theme asset; view tidak merakit path sendiri.
- Jangan menulis upload atau hasil edit admin ke folder repository, `resources/`, atau release directory. Folder kode dapat read-only dan tiap deploy mengganti release.
- Jangan mengeksekusi JavaScript dari manifest atau database. Manifest hanya memilih komponen, token, opsi, asset, dan preset motion yang sudah di-allowlist.

Contoh referensi dari manifest:

```json
{
  "key": "klasik-jawa",
  "version": 1,
  "preview": "preview.webp",
  "assets": {
    "heroDecoration": "assets/decorations/flower.svg",
    "displayFont": "assets/fonts/display.woff2"
  }
}
```

Manifest sesungguhnya juga mendefinisikan metadata, sections, options, tokens, dan motion presets sesuai schema yang ditetapkan registry.

## Asset dari Template Builder

Pisahkan tiga jenis asset:

1. **Built-in theme assets:** file repository, immutable pada satu versi tema, dipakai banyak undangan.
2. **Admin-uploaded studio assets:** file di private/source storage terkelola, metadata di database, memakai UUID/key acak; akses dan publish dikontrol policy. File tidak ditulis ke folder kode.
3. **Client invitation media:** foto/video/audio undangan milik tenant, terpisah dari asset studio dan tema bawaan, dengan quota, policy akses, dan lifecycle masing-masing.

Asset upload harus melewati validasi MIME dan ukuran, nama/path hasil generate server, sanitasi SVG sebelum dapat dipreview atau dipublikasikan, serta audit untuk upload, replace, delete, dan publish. SVG yang tidak perlu dipertahankan sebagai SVG dapat dirasterisasi. Jangan percaya extension atau MIME dari browser saja.

Layout/theme edits disimpan sebagai draft revision. Saat publish, buat versi immutable baru untuk konfigurasi layout/asset references; undangan yang sudah dipublikasikan tetap memakai versi yang dipilih sampai pemilik/admin meng-upgrade. Ini mencegah perubahan template membuat undangan aktif berubah tanpa sengaja. Asset bawaan dengan lisensi/sumber dicatat dalam `license.json` atau asset inventory. Inventory tema menyimpan nama/key lama sebagai referensi dan nama/key baru yang menggantikannya; validasi katalog harus menolak penggunaan ulang nama/key lama maupun duplikasi di katalog baru.

## Cache dan deployment

- Asset bawaan memakai URL yang memuat versi atau fingerprint konten agar cache panjang aman dan perubahan menghasilkan URL baru.
- Private uploads tidak diberi public URL permanen; layani melalui authorization-aware route atau signed URL dengan masa berlaku.
- Deployment memvalidasi setiap referensi asset dan gagal lebih awal bila file hilang, path traversal, key duplikat, atau MIME/format tidak sesuai.
- Rollback release mempertahankan versi asset yang masih dirujuk konfigurasi published. Hapus versi lama hanya setelah tidak direferensikan dan melewati retention.
- Template preview thumbnail boleh di-cache publik; jangan sertakan data undangan/client di dalamnya.

## Storage abstraction dan object storage

Aplikasi memakai Laravel Filesystem sebagai satu-satunya API untuk membaca, menulis, menghapus, dan membuat URL file. **Default deployment menggunakan local persistent storage** di luar document root untuk file privat; file yang memang harus tampil pada undangan publik dapat disajikan melalui controlled public disk atau route yang memeriksa akses. Jangan mengakses `storage/app` secara langsung dari domain logic.

Rancang konfigurasi disk supaya dapat dialihkan ke object storage S3-compatible tanpa mengubah model/domain:

- Local adalah default dan cocok untuk instalasi awal/self-hosted; pastikan lokasi upload persisten di luar release directory dan punya backup.
- Object storage menjadi opsi per environment melalui Laravel disk config; credentials, bucket, endpoint, region, path-style option, custom public URL/CDN, dan visibility diisi melalui environment/secret manager, bukan database atau source control.
- Gunakan disk/prefix atau bucket berbeda untuk media publik, upload privat (mis. bukti pembayaran), dan asset studio. Default file upload bersifat private; perubahan menjadi public harus eksplisit.
- Simpan `disk` dan `key` relatif sebagai referensi canonical file di database, bukan absolute URL provider. Simpan metadata seperlunya seperti MIME, ukuran, checksum, visibility, owner/tenant, dan waktu upload. URL publik atau signed URL dibuat lewat URL service dari disk/key saat dibutuhkan.
- Untuk provider yang tidak mendukung signed URL dengan cara yang kompatibel, gunakan route download berotorisasi atau adapter delivery khusus; provider-specific URL logic tidak boleh tersebar di komponen UI/domain.
- Object storage credentials tidak pernah dikirim ke browser. Akses browser langsung, bila diperlukan untuk upload besar, memakai signed upload dengan expiry, batas ukuran/content type, dan verifikasi server setelah upload.
- Terapkan timeout/retry terbatas, logging tanpa secret, checksum/size verification, orphan cleanup, quota, dan backup/retention policy sesuai kategori file.

Perpindahan local ↔ object storage harus berupa operasi eksplisit yang dapat dilanjutkan: copy satu file, verifikasi ukuran/checksum, lalu perbarui referensi disk/key; jika gagal, file sumber dan referensi database tetap utuh. Sediakan dry-run, progress/error report, retry, dan cleanup terpisah setelah cutover sukses. Jangan menganggap dua storage tersinkron otomatis atau mengubah disk default sebelum semua file tervalidasi.

## Aturan implementasi

- Theme key baru stabil, lowercase kebab-case, dan tidak berasal dari input bebas; jangan gunakan ulang key dari tema lama.
- Display name tema rewrite harus berbeda dari display name tema lama dan unik dalam katalog baru.
- Hanya path relatif di dalam root tema yang diterima; tolak `..`, symlink keluar root, URL eksternal arbitrer, dan file yang tidak terdaftar.
- Lisensi, atribusi, sumber, serta referensi tema lama disimpan per aset atau per bundle tema.
- Optimize gambar/font saat pipeline asset; subset/font yang dibutuhkan saja, lazy-load dekorasi di bawah fold, dan hormati reduced motion.
- Rewrite hanya menjalankan tema berbasis `theme.json`; format dan renderer tema lama tidak dibawa sebagai runtime compatibility layer. Tema/aset lama boleh dijadikan referensi dan dipindahkan/dibuat ulang secara selektif setelah review lisensi. Jika kelak ada kebutuhan impor data nyata, pemetaan konten ke schema tema baru menjadi scope terpisah.
