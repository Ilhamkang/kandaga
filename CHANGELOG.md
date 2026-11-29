# v3.1.77 — Integritas database dan alur hapus yang aman

- Menambah `023_database_integrity.sql` untuk membersihkan orphan relasi, menghapus enam tabel `tb_junct_*`, merapikan index ganda, menambah index sekunder `katalog`, menyatukan collation, dan memasang 12 foreign key selektif `ON DELETE CASCADE`.
- Membiarkan `katalog_import_audit`, `katalog_import_sources`, `user_logs`, dan `katalog.id_lokasi` tanpa foreign key agar arsip audit dan alur impor tetap detachable.
- Melengkapi penghapusan naskah dengan cleanup struktur, identifier, riwayat lokasi, feedback, utas, dan balasan.
- Menghapus galeri kabar lebih dulu dan membungkus penghapusan kabar serta log aktivitas dalam satu transaksi.
- Menonaktifkan `tools/analytics-maintenance.php` dan resolver geolokasi agar tidak lagi menyentuh database atau layanan eksternal; statistik agregat tetap aktif.
- Menambah dukungan pemeriksaan index non-unik pada `checkSchema()` sehingga migrasi baru terdeteksi dengan benar oleh Pusat Pembaruan.
- Memperbarui `cek-localhost.php` lokal untuk melaporkan status analitik retired dan tabel statistik agregat.
- Mempertahankan baseline manifest `3.1.70` agar paket dapat dipasang dari v3.1.70 hingga v3.1.76.
