MIKA LIVE2D — HASIL PERBAIKAN STRUKTUR

Folder ini sudah berisi model Live2D tona dari ZIP asli yang kamu unggah.
Widget Study Planner memuat:
assets/live2d/schoolgirl_tona_Live2D/schoolgirl_tona.web.model3.json

Struktur penting:
- schoolgirl_tona.moc3
- schoolgirl_tona.model3.json (model settings asli)
- schoolgirl_tona.web.model3.json (settings yang dipakai widget web)
- schoolgirl_tona.4096/texture_00.png (tekstur lavender/ungu)
- schoolgirl_tona.4096/texture_00_original.png (backup tekstur asli)
- schoolgirl_tona.physics3.json
- schoolgirl_tona.cdi3.json
- exp/*.exp3.json (11 ekspresi)

Perubahan yang dilakukan:
1. Menghapus folder study_planner_mika yang keliru tersarang di dalam folder model.
2. Menghapus salinan patch warna yang keliru ditempatkan di dalam folder model.
3. Memasang ulang file model asli ke folder yang benar.
4. Menempatkan texture recolor pada path yang benar dan menyimpan backup.
5. Memastikan semua file yang dirujuk oleh schoolgirl_tona.web.model3.json tersedia.

Cara menjalankan:
1. Ekstrak ZIP proyek yang sudah diperbaiki ke C:\xampp\htdocs\.
2. Pastikan tidak ada folder study_planner_mika ganda di dalam assets/live2d.
3. Jalankan Apache dan MySQL di XAMPP.
4. Buka http://localhost/study_planner_mika/login.html
5. Login lalu buka Dashboard.

Catatan:
- Model ini tidak menyertakan file motion3.json. Idle sederhana dibuat lewat parameter JavaScript; physics dan ekspresi bawaan model tetap dipakai.
- Runtime JavaScript dan Cubism Core dimuat dari internet pada versi prototipe ini.
- Texture lavender adalah recolor otomatis; cek hasil render karena penilaian visual akhir tetap perlu dilakukan di browser.
- Kredit wajib: illust & Live2D: tona（砂漠のスポイト）.
- Lisensi model melarang redistribusi/penjualan ulang. Jangan mengunggah model asli ke repositori publik. Untuk embedding di website publik, konfirmasikan izin kepada kreator.
