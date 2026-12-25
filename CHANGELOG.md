# v3.1.86 — Verifikasi email dan pencadangan otomatis

- Menambahkan migrasi 028, tautan konfirmasi 24 jam, pengiriman ulang terbatas, dan notifikasi SMTP.
- Memisahkan status email dan persetujuan kontributor dengan moderasi manual sebagai bawaan.
- Menentukan kebutuhan cadangan dari struktur dan riwayat migrasi pada pratinjau dan sebelum pemasangan.

# v3.1.85 — Daftar Pustaka dan Preferensi Katalog

- Menambahkan tab kategori, jenis publikasi, filter relasi, dan jumlah naskah pada Daftar Pustaka.
- Menggabungkan Penyedia Arsip Digital ke Preferensi Katalog, mempertahankan tautan lama dan bagian Koleksi Naskah.
- Menambahkan pencarian, pengurutan, filter penggunaan, validasi nama, dan pemeriksaan relasi sebelum penghapusan data acuan.
- Menampilkan 30 entri per halaman dan memuat rincian relasi bertahap dalam modal bersama.
- Mengecualikan formulir dengan metode GET eksplisit dari penambahan token CSRF otomatis.

# v3.1.84 — Tanda tangan digital Pusat Pembaruan

- Menandatangani manifest beserta checksum berkas, daftar migrasi, penghapusan, dan kunci publik untuk rilis berikutnya.
- Memverifikasi Ed25519 saat pratinjau dan sebelum instalasi, serta memeriksa checksum manifest saat penulisan.
- Menampilkan ID kunci di pratinjau dan menguji rotasi kunci sebelum publikasi.

# v3.1.83 — Penguatan keamanan

- Membatasi masa sesi login, memusatkan pemeriksaan akun admin, dan memperketat verifikasi Origin pada formulir admin.
- Memeriksa ukuran aktual serta kesesuaian MIME unggahan gambar.
- Mengaktifkan CSP untuk `base-uri` dan `frame-ancestors`, mengatur debug web secara eksplisit, serta menyediakan opsi HTTPS untuk reverse proxy.
- Menambahkan uji kebijakan sesi dan Origin pada workflow rilis serta verifikasi SHA-256 isi ZIP sebelum metadata kanal ditulis.

# v3.1.82 — Perbaikan statistik, kolasi kontributor, dan relasi bibliografi admin

- Memperbaiki fatal error `/statistik` karena `kandagaBibliographyRelationStats()` dipanggil sebelum `includes/catalog-filters.php` dimuat.
- Memperbaiki "Illegal mix of collations" pada `/kontributor`, `/detail-kontributor`, dan `admin/status-pengguna.php` dengan `COLLATE utf8mb4_unicode_ci` pada perbandingan `users.username`/`user_logs.username`.
- Mengekstrak helper statistik facet/bibliografi ke `includes/catalog-facets.php` dan memakai `kandagaBibliographyRelationStats()` bersama.
- Menyinkronkan card admin dengan statistik publik, menambah modal relasi bibliografi admin, dan menambah filter `relasi_bibliografi` pada `admin/tampil-naskah.php`.

# v3.1.81 — Kompatibilitas MariaDB, Laporan Terpadu, dan privasi lokasi

- Mengganti entri migrasi `026_location_privacy` dengan `027_location_privacy_compat` pada manifest; berkas 026 tidak diubah agar checksum lama tetap valid.
- Migrasi baru memakai `REGEXP_SUBSTR` dua argumen dan `[.]`, kompatibel dengan MariaDB `>=10.11` dan MySQL `>=8.0`, serta mengisi ulang hanya `kota_kabupaten` yang masih kosong.
- Menyesuaikan tampilan detail lokasi pribadi hanya pada wilayah administratif, menampilkan foto generik koleksi `pribadi`, dan tetap menyembunyikan foto lokasi `adat` tanpa izin.
- Menyelaraskan narasi Disclaimer dan teks akses fisik `pemilik_naskah`; KANDAGA tidak menjadi penghubung pemilik naskah dan pengunjung katalog.
- Mengubah editor admin agar tetap berada di halaman edit setelah simpan, dengan tautan detail pada jendela baru dan tautan kembali ke daftar naskah.
- Menambah modul admin **Laporan Terpadu** dengan tab naskah/lokasi/penyedia, filter kombinasi, tampilan tabel/kartu, paginasi AJAX, dan cetak browser ke PDF maksimal 500 baris; akses admin saja dan read-only.
- Menyembunyikan “Pencarian lanjutan” di mobile agar tombol **Kategori dan filter** menjadi satu-satunya kontrol filter.

# v3.1.80 — Lisensi data, privasi, dan penyempurnaan antarmuka

- Menambahkan halaman Kebijakan Lisensi Data dan menyatukan narasi distribusi pada Disclaimer: fakta/inventaris `CC BY 4.0`, teks asli KANDAGA `CC BY-NC-SA 4.0`, teks katalog cetak tetap © sumber, dan hak citra tetap pada penyedia.
- Menonaktifkan tag GA4 publik, menghentikan log IP/user-agent mentah, dan menerapkan retensi 90 hari dengan masking; statistik agregat lokal tetap aktif.
- Menambahkan gerbang publikasi, kepekaan adat/FPIC, bukti persetujuan, perlindungan lokasi pribadi/adat, serta panel Log Takedown dengan kontak `info@kairaga.com`.
- Menambahkan migrasi `025_legal_distribution.sql` dan `026_location_privacy.sql` sehingga total sebelas migrasi sejak baseline `3.1.70`.
- Merapikan robots.txt, README, TEI, footer, dan ekspor yang kini memuat `Sumber`, `Lisensi`, serta `Rights`.
- Mengubah tooltip pencarian menjadi instan, mengambang dekat kursor, dan tetap menempel pada kartu yang dihover; menambah checkbox filter IIIF/PDF pada pencarian lanjutan.
- Menyesuaikan tombol alfabet indeks judul, label kategori kabar, dan modal Disclaimer viewer IIIF; logo penyedia tidak lagi dapat diklik.

# v3.1.79 — Importer Website dan pembersihan modul warisan

- Mengganti berkas, endpoint, aset, selector, dan label modul importer web dari `dreamsea-*` menjadi `website-*` tanpa mengubah data katalog.
- Menghapus `admin/engines/proses-import-dreamsea.php` yang tidak dipakai, men-hardcode penyedia, dan auto-create master.
- Mempertahankan skema identifier `dreamsea-*` serta nama/URL penyedia sebagai nilai warisan dan provenansi agar deduplikasi serta atribusi tetap benar.
- Menambahkan enam path lama ke daftar `delete` pada manifest pembaruan agar berkas hasil rename dan modul usang dibersihkan saat update.

# v3.1.78 — Identitas arsip digital yang ringkas dan master penyedia

- Merapikan panel identitas arsip digital pada viewer IIIF menjadi satu kartu ringkas dengan Permalink dari URL repositori kanonik dan fallback ke permalink manifest.
- Menambah panel logo penyedia di sisi kanan serta tombol **Disclaimer** bermodal yang menjelaskan bahwa KANDAGA tidak menyimpan/mengelola citra pihak lain dan tidak mengklaim hak atasnya.
- Mengarahkan tautan viewer ke `/iiif-viewer?id=...`, mempertahankan manifest yang dibaca dari database, serta menghapus label teks `PDF`/`IIIF` tanpa menghilangkan ikon.
- Menambah modul admin **Penyedia Arsip Digital** beserta CRUD, validasi, CSRF, dan pengamanan penggunaan.
- Menyimpan `katalog.id_penyedia_arsip` dari form input/edit naskah dan menyamakan `penyedia_akses` dengan nama master.
- Menambah `024_digital_provider.sql` ke paket migrasi bawaan sehingga total sembilan migrasi additif sejak baseline `3.1.70`.
- Merapikan pencarian, filter, dan `tampil-naskah` admin dengan helper kanonik, query prepared, dan state filter yang persisten.

# v3.1.77 — Integritas database dan alur hapus yang aman

- Menambah `023_database_integrity.sql` untuk membersihkan orphan relasi, menghapus enam tabel `tb_junct_*`, merapikan index ganda, menambah index sekunder `katalog`, menyatukan collation, dan memasang 12 foreign key selektif `ON DELETE CASCADE`.
- Membiarkan `katalog_import_audit`, `katalog_import_sources`, `user_logs`, dan `katalog.id_lokasi` tanpa foreign key agar arsip audit dan alur impor tetap detachable.
- Melengkapi penghapusan naskah dengan cleanup struktur, identifier, riwayat lokasi, feedback, utas, dan balasan.
- Menghapus galeri kabar lebih dulu dan membungkus penghapusan kabar serta log aktivitas dalam satu transaksi.
- Menonaktifkan `tools/analytics-maintenance.php` dan resolver geolokasi agar tidak lagi menyentuh database atau layanan eksternal; statistik agregat tetap aktif.
- Menambah dukungan pemeriksaan index non-unik pada `checkSchema()` sehingga migrasi baru terdeteksi dengan benar oleh Pusat Pembaruan.
- Memperbarui `cek-localhost.php` lokal untuk melaporkan status analitik retired dan tabel statistik agregat.
- Mempertahankan baseline manifest `3.1.70` agar paket dapat dipasang dari v3.1.70 hingga v3.1.76.
