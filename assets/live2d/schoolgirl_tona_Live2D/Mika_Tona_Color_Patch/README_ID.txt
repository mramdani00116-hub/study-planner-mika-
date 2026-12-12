MIKA — PATCH WARNA DAN KONFIGURASI WEB

Isi:
- texture/texture_00.png: atlas 4096x4096 yang diwarnai ulang secara selektif untuk nuansa rambut lavender dan iris ungu.
- config/schoolgirl_tona.web.model3.json: konfigurasi model untuk Web, dengan 11 ekspresi terdaftar serta parameter EyeBlink dan LipSync.
- PREVIEW_ICON.png: preview warna kepala (referensi visual, bukan screenshot hasil render Live2D).

Cara pasang:
1. Ekstrak ZIP asli schoolgirl_tona_Live2D.zip ke folder:
   assets/live2d/schoolgirl_tona_Live2D/
2. Backup texture_00.png asli.
3. Ganti file:
   schoolgirl_tona_Live2D/schoolgirl_tona.4096/texture_00.png
   dengan file texture/texture_00.png dari patch ini.
4. Salin config/schoolgirl_tona.web.model3.json ke folder utama model:
   assets/live2d/schoolgirl_tona_Live2D/schoolgirl_tona.web.model3.json
5. Jangan hapus atau ubah nama file .moc3, .physics3.json, .cdi3.json, folder texture, atau folder exp.

Catatan:
- Recolor adalah pass otomatis pada UV atlas; periksa hasil model setelah dirender. Jika ada helai rambut yang masih warna asli, perbaiki UV tersebut di editor gambar.
- Tidak ada file .motion3.json pada model sumber. Idle ringan akan dibuat oleh JavaScript (ParamBreath/Angle) dan physics model.
- Patch ini tidak menyertakan ulang model .moc3 atau seluruh aset sumber. Simpan ZIP asli secara terpisah.
- Wajib mempertahankan kredit kreator: illust & Live2D: tona（砂漠のスポイト）.
