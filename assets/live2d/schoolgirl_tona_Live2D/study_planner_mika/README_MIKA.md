# Mika — Anime Edition untuk Study Planner

## Hasil integrasi

Mika sudah dipasang sebagai floating companion pada halaman yang memerlukan login:
- `index.php` (Dashboard)
- `tugas.php`
- `jadwal.php`
- `pengaturan.php`

Karakter memakai gaya anime: rambut abu-abu lavender, mata ungu, kemeja putih tertutup, dasi ungu, rok panjang di bawah lutut, tights gelap, dan sepatu cokelat.

## Fitur yang tersedia

- Full-body anime sprite, dari kepala sampai sepatu.
- Tujuh ekspresi: normal, senang, malu, kesal, sedih, terkejut, dan berpikir.
- Ekspresi bisa dipilih manual dari panel chat.
- Ekspresi dapat berubah otomatis mengikuti pesan.
- Animasi floating dan breathing berbasis CSS.
- Widget responsif desktop dan HP.
- Chat companion lokal yang membaca tugas, jadwal, dan progress dari data Study Planner.
- Riwayat chat disimpan di `localStorage` per `user_id`.

## Cara menjalankan

1. Backup folder proyek lama.
2. Ekstrak ZIP ini ke folder web server (mis. `htdocs/study_planner_mika`) atau salin file hasil update ke proyek yang sudah ada.
3. Pastikan konfigurasi PHP/MySQL proyek tetap sama.
4. Buka `login.html`, login, lalu masuk ke Dashboard.
5. Mika muncul di kanan bawah. Klik karakter untuk membuka chat.
6. Coba pertanyaan:
   - `Tugas apa yang paling dekat deadline-nya?`
   - `Ada jadwal apa hari ini?`
   - `Berapa progress tugasku?`
   - `Kasih aku motivasi belajar dong!`

## Catatan arsitektur

Pada source yang diunggah, PHP/MySQL dipakai untuk autentikasi akun melalui `db.php`, sedangkan data tugas, jadwal, dan profil disimpan di `localStorage` melalui `script.js`. Mika membaca data melalui fungsi frontend yang sudah ada, bukan menganggap data tugas tersimpan di MySQL.

Widget tidak mengubah atau menghapus data tugas. Fitur chat saat ini adalah companion lokal berbasis aturan, bukan AI generatif/Gemini. Integrasi ini tidak menambahkan tabel MySQL baru.

## Live2D: status dan kebutuhan

Versi ini adalah **sprite-based 2D anime companion**, bukan model Live2D Cubism yang sudah di-rigging. Sprite sheet berisi tujuh gambar full-body yang ditukar sesuai ekspresi; CSS menambahkan gerakan floating dan breathing. Untuk Live2D sungguhan, karakter perlu file layer/PSD yang sesuai, rigging, model `.model3.json`, `.moc3`, textures, motions/expressions, Cubism Core for Web, runtime/renderer, dan lisensi aset/runtime.

Jangan hanya menaruh file `.model3.json`; semua aset pendukung yang dirujuk model juga diperlukan.

## Ukuran storage aktual pada build ini

| Komponen | Ukuran |
|---|---:|
| Sprite sheet anime WebP | 251,842 byte (245.9 KB) |
| Widget PHP + markup | 3,510 byte (3.4 KB) |
| CSS | 8,368 byte (8.2 KB) |
| JavaScript | 11,052 byte (10.8 KB) |
| **Total aset Mika** | **274,772 byte (268.3 KB)** |

Angka di atas adalah ukuran file aset yang ditambahkan/dipakai oleh Mika, bukan seluruh ukuran proyek dan bukan estimasi transfer setelah kompresi HTTP.

## File integrasi

- `includes/mascot-widget.php` — markup widget dan kontrol ekspresi.
- `assets/mascot/mascot.css` — layout, sprite positioning, animasi, dan responsive rules.
- `assets/mascot/mascot.js` — chat, pembacaan data Study Planner, dan kontrol ekspresi.
- `assets/mascot/mika-anime-sprites.webp` — sprite sheet 4×2 berisi tujuh ekspresi full-body.
- `README_MIKA.md` — dokumentasi.

Tidak ada tabel MySQL baru dan tidak ada perubahan terhadap CRUD tugas/jadwal yang sudah ada.


## Mika Live2D Integration

Lihat `README_MIKA_LIVE2D_INTEGRATION.md` dan `assets/live2d/README_ID.txt` untuk memasang model Live2D tona. ZIP model asli tidak disertakan ulang dalam patch karena lisensinya melarang redistribusi. Kredit wajib: `illust & Live2D: tona（砂漠のスポイト）`.
