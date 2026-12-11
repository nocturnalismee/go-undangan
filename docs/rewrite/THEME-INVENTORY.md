# Legacy theme and asset inventory

Source inventory for theme adaptation into the rewrite catalogue. It records checkout files only; it does not establish production usage, copyright ownership, or whether every image/font has permission for redistribution. The rewrite uses the shared `theme.json` renderer only; a legacy PHP renderer is never carried forward.

## Inventory and evidence

The scan found 21 directories with `theme.json`, 9 with `template.php`, and 13 with `layout.json`; `noir` appears in both manifest and legacy-renderer sets. There are 29 distinct theme directories in this inventory. Each manifest key is checked against its containing directory, manifest checksum is SHA-256, and a declared preview is checked for existence and checksum. File count and bytes cover files beneath each theme directory at scan time.

| Old key / directory | Display name | Engine files | Declared preview | Theme files / bytes | Manifest SHA-256 | Preview SHA-256 | License/source evidence in directory |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `akuarel` | Akuarel | theme.json, layout.json | thumb.jpg (present) | 32 / 731,681 | `32e51d016dd268c9b1a096d9998babf986d6dd816cb572420c1f6eab13060779` | `64b3de2691492031ba55d1a80c476437eadb7701b56c970b7ee5d3dd31197bce` | No per-theme license/source metadata found |
| `asri` | Asri | theme.json | thumb.jpg (present) | 8 / 93,249 | `b3c9167bbe01efc96c8125802afb318ebba450905c123514259b53e3d6bc166f` | `e30fc02be573a04b857bde1b6b8531387a5262f1842981cb703dfed97dc90a47` | No per-theme license/source metadata found |
| `aurora` | Aurora | theme.json | thumb.jpg (present) | 5 / 70,633 | `3000c7ba6e59cb4e7ca6ddc8b8d69434a81775152649aab5b0989357bf465093` | `ce82b04d2691c105baf5b1ad79b4130d5a04691c767d73aa6f4a10b3ca2ac4e9` | No per-theme license/source metadata found |
| `basic` | (no manifest) | template.php | not declared | 2 / 57,245 | `—` | `—` | No per-theme license/source metadata found |
| `botani` | Botani | theme.json, layout.json | thumb.jpg (present) | 24 / 561,878 | `f802305921a09689c341bd448bf5484c1760f41bca122d4b67584095b60a46e6` | `91122bd4d74499a2c9a69783efa9ab58d3c85ce68567acddf3159f4ca4e582b5` | No per-theme license/source metadata found |
| `candi` | Candi | theme.json, layout.json | not declared; `thumb.jpg` exists | 26 / 416,952 | `ff078d5b92c141325995785b52385370242dd6a8757c9595cd8774e583a74714` | `eacae87e6483156404fe3bd7c44d8419c7529e2f9eeb47f36daf41e4079bb8a8` | No per-theme license/source metadata found |
| `elegant` | (no manifest) | template.php | not declared | 3 / 98,943 | `—` | `—` | No per-theme license/source metadata found |
| `elegant-light` | (no manifest) | template.php | not declared | 3 / 111,264 | `—` | `—` | No per-theme license/source metadata found |
| `gadang` | Gadang | theme.json, layout.json | thumb.jpg (present) | 16 / 191,204 | `ed2640b7f0403a7ab3904f057832c9673fb9a8ab4f51b3ba2374e0e9ae05777b` | `79030994da88702a12b4786e8fab3aa28d6df696fd17b16abe64405874d75dd4` | No per-theme license/source metadata found |
| `garis` | Garis | theme.json, layout.json | not declared; `thumb.jpg` exists | 25 / 458,857 | `61be3c6939a2e2dc1a5bff20a7a47a073be09eefb95044f40c573bdb95533e55` | `8acb6733f22e0397b700cca58f99fe4cc98d002371495edcbfc2d9cc1228d332` | No per-theme license/source metadata found |
| `ivory` | Ivory | theme.json | thumb.jpg (present) | 3 / 51,260 | `56823c6e975162566aaad379013483ff5d45814f305527e3811dcab591dbc563` | `aeb1167d6925e6084818d79168d0cd6e6153966f9b2d41d6dc3238be3ce9cc3e` | No per-theme license/source metadata found |
| `kawung` | Kawung | theme.json | thumb.jpg (present) | 3 / 97,899 | `6fc842c8c6293754fc729dec4212da95057113c3a81c762b201f824bc9561fcb` | `476133f37fd8639adfb3c3a0edc443796209b2c27acf57e15828c93da7255e5c` | No per-theme license/source metadata found |
| `lentera` | Lentera | theme.json, layout.json | not declared; `thumb.jpg` exists | 64 / 1,123,200 | `17655367e31080021b2cffe4b5864a9ba96ad439afd46353d9fab7de41a5048a` | `ab39af97b00034c3141e55171c9fa8876e64bd869b8ccc5d3d8915e1aa7a61a8` | No per-theme license/source metadata found |
| `lukis` | Lukis | theme.json, layout.json | thumb.jpg (present) | 37 / 1,047,476 | `dfc95315ad923a72ef9c911b7f94ed0adf9dfafd274f1865d380269d3785add2` | `7006001153885661a611fd5904822a45721daaeb8e45a69b7afbac83a2948513` | No per-theme license/source metadata found |
| `mawar-malam` | Mawar Malam | theme.json, layout.json | not declared; `thumb.jpg` exists | 26 / 537,393 | `c8467ff3b767de8f7eb7cf567f53de65df5b9cdce89e22db973a818991a1fc57` | `fd7dc5834da2236bae82a2eae93add97e201475dfbe0d559ebf36c20d956d28d` | No per-theme license/source metadata found |
| `mono` | Mono | theme.json | thumb.jpg (present) | 10 / 82,765 | `32196999656e69f8742cdb381df27c9aad7021eddce16513388ab9388d8d8537` | `39969202e85d8b0f7c8d2443567e6d8f77876e47cb333ba503db79c5e7786ebf` | No per-theme license/source metadata found |
| `noir` | Noir | theme.json, template.php | thumb.jpg (present) | 4 / 86,736 | `28bbd765254d514f3ad1cd67d45f7791a3d14e659266843e8486722abc018b7e` | `a013701422ce5ec830517294656e68d5358bd70a563c53543d17895d11e618ac` | No per-theme license/source metadata found |
| `noirold` | (no manifest) | template.php | not declared | 2 / 52,729 | `—` | `—` | No per-theme license/source metadata found |
| `nusantara` | Nusantara | theme.json, layout.json | thumb.jpg (present) | 21 / 713,312 | `6bf29f438bec9c9e96cc0ebaf24a85c8e5d81ef1bdc503c65afe36521d90be64` | `7f8c2b8354c0c018c7f8bf6db7d5d16a8d314500bcab228e217e7af38ddb4c4c` | No per-theme license/source metadata found |
| `platinum` | (no manifest) | template.php | not declared | 3 / 110,091 | `—` | `—` | No per-theme license/source metadata found |
| `platinum_` | (no manifest) | template.php | not declared | 2 / 70,715 | `—` | `—` | No per-theme license/source metadata found |
| `premium` | (no manifest) | template.php | not declared | 461 / 34,122,078 | `—` | `—` | `assets/fonts/license.txt` |
| `rimbun` | Rimbun | theme.json, layout.json | thumb.jpg (present) | 27 / 612,988 | `5105118d68d96887546d2d1d628a397e86e2c3d9b028b339add237df47a44007` | `ed1bc874dfcb9762b3527548e0f08895da084c392c97759ab61cd527c7a085fe` | No per-theme license/source metadata found |
| `sage` | Sage | theme.json | thumb.jpg (present) | 3 / 53,513 | `105d5d8dfb19b0c8dc7bd676a0fc224fe764f89ca83f7618d24f3140d8a70de7` | `555cade24d05c960023cd52c3b4c2a979f7f81ebc198d821a0af2cac1eee6d4b` | No per-theme license/source metadata found |
| `samudra` | Samudra | theme.json, layout.json | not declared; `thumb.jpg` exists | 26 / 955,680 | `4a480d6afab1565d68c07fccb166e2fb05be9594d0c655644d1f2600ab964633` | `fa2a2d73f72e6513dbfa0b80c3f6d3ed7c4b07760c61bc5a4ffc64dbc4dc334c` | No per-theme license/source metadata found |
| `sekar` | (no manifest) | template.php | not declared | 222 / 81,893,418 | `—` | `—` | `vendor/video.js/LICENSE`, `vendor/videojs-youtube/LICENSE`, `vendor/swiper/LICENSE`, `vendor/phosphor/LICENSE`, `vendor/tsparticles/LICENSE`, `vendor/tsparticles/tsparticles.bundle.min.js.LICENSE.txt` |
| `senja` | Senja | theme.json, layout.json | thumb.jpg (present) | 18 / 379,898 | `a343731407bea645aa00e173208e3a6a8cc55e39ea1bd2c6e3429a0134cf8d70` | `951bdd476e4851a436298b7051ba972a343a90521c2551c42b5bbba820c532e5` | No per-theme license/source metadata found |
| `taman` | Taman | theme.json, layout.json | not declared; `thumb.jpg` exists | 26 / 687,480 | `42f4d656707bf8051d6059faadf69b5f58626a67476e19013f01e537e91ff968` | `8e15f5719b87875a402b78dde87850314fc0e6c22a0fb330291e85c9562348af` | No per-theme license/source metadata found |
| `terra` | Terra | theme.json | thumb.jpg (present) | 6 / 71,451 | `a10c8c52dc4ce9d1e2c27112aa108bde1d36fd331aab6a30afca36dadb4b28dc` | `01918115f7f56e0e8a53217dcfd32dfda22db796270b88dd9d27abd8a67b9bcf` | No per-theme license/source metadata found |

## Manifest design notes

- **Akuarel** (`akuarel`): Cat air pastel di atas kertas cold-press: setiap bagian adalah kartu scrapbook miring berselotip washi yang 'dibagikan' satu per satu saat digulir, noda cat air mekar di balik judul, galeri berupa tumpukan polaroid yang bisa digeser, dan amplop bersegel…
- **Asri** (`asri`): Adat Jawa ilustrasi: lanskap pegunungan berkabut, rumah joglo, dedaunan bergerak.
- **Aurora** (`aurora`): Modern futuristik: aurora bergerak, kartu kaca 3D melayang, cincin orbit di foto.
- **Botani** (`botani`): Jurnal botani editorial: lempeng lukisan bunga Redouté (domain publik) di atas kertas krem hangat, tipografi label Latin, penomoran spesimen, angka besar, dan sampul map herbarium yang terbuka.
- **Candi** (`candi`): Adat Jawa yang anggun: siluet candi di kala fajar, rangkaian melati dan kantil, warna sogan cokelat dengan aksen emas.
- **Gadang** (`gadang`): Adat Minang: rumah gadang & rangkiang ilustrasi, bunga dusty rose, bingkai oval.
- **Garis** (`garis`): Minimalis modern: ilustrasi bunga garis tipis berwarna emas di atas kertas putih, panel lengkung krem, banyak ruang kosong yang lega.
- **Ivory** (`ivory`): Varian terang dari Noir: krem lembut, aksen emas, huruf serif klasik.
- **Kawung** (`kawung`): Adat Jawa tanpa foto: motif batik kawung, bingkai emas, biru malam.
- **Lentera** (`lentera`): Oriental klasik: panel navy berbingkai emas, lukisan gunung, lampion merah, peony dan teratai yang bergoyang pelan, polaroid foto, dan kertas krem.
- **Lukis** (`lukis`): Galeri seni: lukisan taman & teratai impresionis (Monet, Renoir, Pissarro — domain publik) dalam bingkai emas di dinding galeri hangat, plakat kuningan berukir, bingkai yang meluncur masuk saat digulir.
- **Mawar Malam** (`mawar-malam`): Mewah dan gelap: mawar merah tua beludru, aksen emas antik, panel burgundy berpola, dan nuansa malam yang romantis.
- **Mono** (`mono`): Modern editorial: tipografi besar ala majalah, foto berbingkai, galeri geser horizontal.
- **Noir** (`noir`): Cinematic dark: foto penuh layar dengan slideshow, kartu kaca, huruf naskah.
- **Nusantara** (`nusantara`): Adat Jawa bernuansa museum: lukisan panorama Raden Saleh & Abdullah Suriosubroto (domain publik) bergulir berlapis seperti gulungan lukisan, panel kertas beras dengan garis emas kawung-parang, sampul pintu kayu ukir yang terbuka 3D.
- **Rimbun** (`rimbun`): Botanical krem dan hijau hutan beraksen emas: pintu pembuka, bunga emas, daun berguguran, kupu-kupu, dan menu navigasi bawah. Gaya desain partner Fajar Story.
- **Sage** (`sage`): Botanical lembut: hijau sage, ranting daun, foto slideshow.
- **Samudra** (`samudra`): Pernikahan tepi pantai: bunga kamboja putih, daun palem dan monstera, panel biru laut, dan pemandangan laut yang memudar ke pasir.
- **Senja** (`senja`): Satu hari berlalu dari fajar hingga senja: latar lukisan langit klasik (Turner, Constable, Friedrich) yang berganti pelan saat digulir, matahari terbit di balik nama, dan garis cakrawala yang tergambar sendiri.
- **Taman** (`taman`): Taman pastel bergaya cat air: mawar dan peony merah muda, dedaunan sage, panel lengkung hijau lembut, dan foto taman yang memudar ke kertas krem.
- **Terra** (`terra`): Modern boho: bingkai lengkung (arch), matahari terbenam, warna terakota & pasir.

Manifest descriptions are design notes, not proof of image ownership or license. Legacy-only renderer directories have no theme manifest; their visual review remains part of implementation selection.

### Source/license findings

- All 21 `theme.json` manifests lack a license/source/author/copyright field. No per-theme license/readme/notice file was found in those manifest directories. Descriptions mentioning public-domain artwork are not sufficient attribution/source records for the actual bundled files.
- `premium/assets/fonts/license.txt` attributes an IcoMoon Free icon font and declares CC BY-SA 3.0. Confirm the exact font files and required attribution/share-alike treatment before adapting them.
- `sekar/vendor/` has notices for Video.js (Apache-2.0), videojs-youtube (MIT), Swiper (MIT), Phosphor Icons (MIT), and tsParticles (MIT), plus a tsParticles bundle notice. These notices cover the named vendor components only; they do not establish rights for Sekar theme artwork/fonts.
- The repository-wide scan found no theme provenance for the other template artwork, photos, SVGs, fonts, or illustrations. The Rimbun manifest names Fajar Story as a design partner, but no permission or asset-level attribution is present. Keep these assets out of the rewrite release until their origin and reuse rights are confirmed or replace them with documented assets.
- `_engine/README.md` describes the old shared engine and its legacy fallback; it is implementation context, not a license grant.

## Proposed rewrite mapping

The new keys below deliberately use the `rw-` namespace and differ from every old key; the proposed new display labels are also distinct from the old labels. These are catalogue decisions for the rewrite, not renames applied to the legacy app. Adapt means recreate the design with the new shared renderer and allowlisted assets, without copying renderer PHP. Retire means keep no target theme.

| Old key | Old display name | Action | New display name | New key | Reason / direction |
| --- | --- | --- | --- | --- | --- |
| `akuarel` | Akuarel | adapt | Cat Air Purnama | `rw-cat-air-purnama` | Recreate the design concept; clear asset rights before reuse. |
| `asri` | Asri | adapt | Rona Puspa | `rw-rona-puspa` | Recreate the design concept; clear asset rights before reuse. |
| `aurora` | Aurora | adapt | Langit Aurora | `rw-langit-aurora` | Recreate the design concept; clear asset rights before reuse. |
| `basic` | Basic | adapt | Putih Sederhana | `rw-putih-sederhana` | Recreate the design concept; clear asset rights before reuse. |
| `botani` | Botani | adapt | Arsip Botani | `rw-arsip-botani` | Recreate the design concept; clear asset rights before reuse. |
| `candi` | Candi | adapt | Candi Pagi | `rw-candi-pagi` | Recreate the design concept; clear asset rights before reuse. |
| `elegant` | Elegant | adapt | Anggun Klasik | `rw-anggun-klasik` | Recreate the design concept; clear asset rights before reuse. |
| `elegant-light` | Elegant Light | adapt | Pendar Klasik | `rw-pendar-klasik` | Recreate the design concept; clear asset rights before reuse. |
| `gadang` | Gadang | adapt | Ruang Minang | `rw-ruang-minang` | Recreate the design concept; clear asset rights before reuse. |
| `garis` | Garis | adapt | Garis Arunika | `rw-garis-arunika` | Recreate the design concept; clear asset rights before reuse. |
| `ivory` | Ivory | adapt | Gading Seri | `rw-gading-seri` | Recreate the design concept; clear asset rights before reuse. |
| `kawung` | Kawung | adapt | Kawung Sari | `rw-kawung-sari` | Recreate the design concept; clear asset rights before reuse. |
| `lentera` | Lentera | adapt | Nyala Lentera | `rw-nyala-lentera` | Recreate the design concept; clear asset rights before reuse. |
| `lukis` | Lukis | adapt | Kanvas Rona | `rw-kanvas-rona` | Recreate the design concept; clear asset rights before reuse. |
| `mawar-malam` | Mawar Malam | adapt | Mawar Larut | `rw-mawar-larut` | Recreate the design concept; clear asset rights before reuse. |
| `mono` | Mono | adapt | Monokrom Sari | `rw-monokrom-sari` | Recreate the design concept; clear asset rights before reuse. |
| `noir` | Noir | adapt | Arang Malam | `rw-arang-malam` | Foundational dark design and parent for other themes; recreate as a new shared-renderer theme. |
| `noirold` | Noir Old | adapt pending visual review | Arang Arsip | `rw-arang-arsip` | Its CSS matches `noir`, but its PHP differs; compare rendered designs before deciding to merge. |
| `nusantara` | Nusantara | adapt | Nusa Citra | `rw-nusa-citra` | Recreate the design concept; clear asset rights before reuse. |
| `platinum` | Platinum | adapt | Platina Berkelas | `rw-platina-berkelas` | Recreate the design concept; clear asset rights before reuse. |
| `platinum_` | Platinum underscore variant | adapt pending visual review | Platina Nuansa | `rw-platina-nuansa` | CSS and PHP differ from `platinum`; compare rendered designs before deciding to merge. |
| `premium` | Premium | adapt | Gala Emas | `rw-gala-emas` | Recreate the design concept; clear asset rights before reuse. Third-party license notices exist; verify artwork/font reuse rights separately. |
| `rimbun` | Rimbun | adapt | Rimbun Rasa | `rw-rimbun-rasa` | Recreate the design concept; clear asset rights before reuse. |
| `sage` | Sage | adapt | Sage Anggun | `rw-sage-anggun` | Recreate the design concept; clear asset rights before reuse. |
| `samudra` | Samudra | adapt | Pesisir Biru | `rw-pesisir-biru` | Recreate the design concept; clear asset rights before reuse. |
| `sekar` | Sekar | adapt | Sekar Puspa | `rw-sekar-puspa` | Recreate the design concept; clear asset rights before reuse. Third-party license notices exist; verify artwork/font reuse rights separately. |
| `senja` | Senja | adapt | Cakrawala Senja | `rw-cakrawala-senja` | Recreate the design concept; clear asset rights before reuse. |
| `taman` | Taman | adapt | Taman Sore | `rw-taman-sore` | Recreate the design concept; clear asset rights before reuse. |
| `terra` | Terra | adapt | Terakota Senja | `rw-terakota-senja` | Recreate the design concept; clear asset rights before reuse. |

## Asset follow-up before implementation

- Resolve each `rw-*` mapping to a visual fixture and list of exact asset files/checksums when that theme is selected for implementation.
- Confirm license/source for all artwork and fonts; add attribution metadata with each adopted asset. The current evidence is incomplete, so this inventory does not authorize copying assets.
- Add the existing `thumb.jpg` as each manifest's declared thumbnail for `candi`, `garis`, `lentera`, `mawar-malam`, `samudra`, and `taman`; verify that each image is cleared for reuse before it appears in catalogue QA.
- Retain the new unique display/key mapping; never add legacy `template.php` fallback to rewrite.
