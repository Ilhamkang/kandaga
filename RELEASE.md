# Kandaga v3.1.77

Perapian integritas database pasca-recovery dan penyesuaian kode agar alur hapus serta pembaruan tetap aman.

- Migrasi baru `023_database_integrity.sql` membersihkan orphan relasi, menghapus enam tabel `tb_junct_*` yang kosong dan tidak dipakai, merapikan index ganda, menambah tiga index sekunder pada `katalog`, menyatukan collation ke `utf8mb4_unicode_ci`, serta menambah 12 foreign key `ON DELETE CASCADE` secara selektif.
- Foreign key sengaja tidak ditambahkan pada `katalog_import_audit`, `katalog_import_sources`, `user_logs`, dan `katalog.id_lokasi` agar arsip audit dan alur impor tetap detachable.
- Penghapusan naskah kini membersihkan struktur, identifier, riwayat lokasi, feedback, utas, dan balasan sebelum baris utama dihapus. Penghapusan kabar membersihkan galeri lebih dulu dan membungkus proses dalam satu transaksi.
- Pemeliharaan analitik lama dan resolver geolokasi kini menjadi stub nonaktif: tidak lagi membuka koneksi database, menghapus cache geo, atau memanggil layanan eksternal. Statistik agregat `kandaga_page_daily`/`kandaga_search_daily` tetap menjadi jalur aktif.
- Pemeriksa skema Pusat Pembaruan kini dapat memvalidasi index non-unik, sehingga migrasi `023` terdeteksi sebagai `pending` sebelum dijalankan dan `applied` sesudahnya, bukan sekadar `verify_existing`.
- `cek-localhost.php` (pemeriksaan lokal, tidak masuk paket) kini melaporkan status analitik lama yang retired dan keberadaan tabel statistik agregat.

Paket tetap membawa delapan migrasi additif bawaan manifest (`min_from 3.1.70`), termasuk `020_catalog_access_metadata.sql` dan `023_database_integrity.sql`. Pusat Pembaruan tetap mewajibkan backup database penuh sebelum pemasangan; jalankan migrasi 020 dan 023 setelah backup tersedia.

Untuk pembaruan dari v3.1.70 hingga v3.1.76, buka Pusat Pembaruan, unduh paket v3.1.77, lalu ikuti pratinjau migrasi seperti biasa.
