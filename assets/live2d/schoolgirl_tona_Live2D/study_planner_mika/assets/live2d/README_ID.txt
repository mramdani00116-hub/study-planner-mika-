MIKA LIVE2D — PETUNJUK PEMASANGAN (XAMPP)

A. HASIL PEMERIKSAAN MODEL
Model tona yang diunggah berisi:
- schoolgirl_tona.moc3
- schoolgirl_tona.model3.json (asli)
- schoolgirl_tona.4096/texture_00.png
- schoolgirl_tona.physics3.json
- schoolgirl_tona.cdi3.json
- 11 file ekspresi di exp/
- Tidak ada file motion3.json.

Konfigurasi web yang disediakan:
- schoolgirl_tona.web.model3.json
  * mendaftarkan 11 ekspresi,
  * mengaktifkan group EyeBlink (ParamEyeLOpen, ParamEyeROpen),
  * mengaktifkan group LipSync (ParamMouthOpenY).

B. CARA MEMASANG MODEL
1. Backup folder proyek Study Planner.
2. Ekstrak ZIP asli `schoolgirl_tona_Live2D.zip` ke:
   `assets/live2d/`
   Pastikan hasilnya:
   `assets/live2d/schoolgirl_tona_Live2D/schoolgirl_tona.moc3`
3. Jangan menghapus file asli model.
4. File `schoolgirl_tona.web.model3.json` dari patch ini sudah berada di folder target pada paket proyek. Jika menyalin manual, taruh file itu di:
   `assets/live2d/schoolgirl_tona_Live2D/`
5. Opsional: untuk warna rambut lavender dan iris ungu, buka ZIP `Mika_Tona_Lavender_Color_Patch.zip`, lalu ganti:
   `assets/live2d/schoolgirl_tona_Live2D/schoolgirl_tona.4096/texture_00.png`
   dengan file `texture/texture_00.png` dari patch warna.
   Backup tekstur asli dahulu.
6. Jalankan Apache dari XAMPP dan buka Dashboard Study Planner.

C. RUNTIME
Widget menggunakan:
- `live2d-web` sebagai wrapper JavaScript browser (diambil dari esm.sh pada prototype).
- Cubism Core for Web dari domain resmi Live2D:
  `https://cubism.live2d.com/sdk-web/core/06/live2dcubismcore.min.js`

Prototype ini membutuhkan koneksi internet untuk mengambil runtime dan Core. Untuk build offline/produksi, bundel runtime dan self-host Core sesuai ketentuan lisensi Live2D.

D. PERILAKU YANG DISEDIAKAN
- Model full-body dirender dalam floating widget.
- Eye blink menggunakan group EyeBlink di model settings.
- Physics menggunakan schoolgirl_tona.physics3.json yang sudah dirujuk model.
- Gerakan idle ringan dibuat lewat parameter ParamBreath, ParamAngleX/Y/Z, ParamBodyAngleZ.
- Tombol UI dipetakan ke 11 ekspresi bawaan: smile, cheek, angry, sad, panic, jitome, heart, dia, kakkome, shirome, aozameru, plus neutral.
- Mulut bergerak mengikuti durasi teks jawaban (pseudo lip-sync). Ini belum sinkron dengan audio/TTS.

E. CATATAN PENTING
- Model sumber tidak memiliki file motion3.json, jadi tidak ada motion animasi bawaan yang dapat diputar. Idle procedural dan physics digunakan sebagai pengganti.
- Pastikan folder dan nama file yang dirujuk di schoolgirl_tona.web.model3.json tetap sama.
- Jika karakter tidak muncul: cek DevTools Console dan Network; pastikan semua file model bisa diakses dan browser mendukung WebGL2.
- Kredensial, chat, dan data tugas tidak diubah oleh integrasi Live2D ini.

F. KREDIT DAN LISENSI MODEL
Wajib cantumkan:
`illust & Live2D: tona（砂漠のスポイト）`

Lisensi yang disertakan kreator mengizinkan penggunaan pribadi/perusahaan, aplikasi/game, penggunaan komersial, serta perubahan warna yang mempertahankan bentuk asli. Dilarang menjual ulang, mengalihkan, atau mendistribusikan ulang data model. Karena itu paket patch ini tidak menyertakan ulang file .moc3 dan seluruh aset asli.
Untuk embedding pada website publik, sebaiknya konfirmasi langsung ke kreator. Simpan ZIP asli untuk penggunaan pribadi di proyekmu dan jangan unggah model mentah ke repositori publik.
