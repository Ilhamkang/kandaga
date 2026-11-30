# Catatan perbaikan untuk update berikutnya

## Bug yang sudah terjadi: `REGEXP_SUBSTR` tidak kompatibel dengan MariaDB

- **Ditemukan saat**: deploy produksi `3.1.79 → 3.1.80`, 30 November 2026.
- **Gejala**: `Incorrect parameter count in the call to native function 'REGEXP_SUBSTR'` (`ERROR 1582`).
- **Lokasi**: `migrations/026_location_privacy.sql`, baris 72-76.
- **Penyebab**: SQL memanggil `REGEXP_SUBSTR(expr, pattern, 1, 1)`. MariaDB hanya menerima **2 argumen**; MySQL 8 menerima hingga 5. Manifest paket menyatakan dukungan MariaDB `>=10.11`, tetapi SQL memakai bentuk khusus MySQL.
- **Dampak**:
  - Instalasi baru di MariaDB gagal pada migrasi 026.
  - Karena `ALTER TABLE` sudah berhasil sebelum kegagalan, retry menandai migrasi sebagai `verified_existing` dan **melewati SQL**, sehingga seed `jenis_koleksi`, `izin_tampil_alamat`, dan `kota_kabupaten` tidak dijalankan.
  - `025_legal_distribution` sudah berhasil penuh sebelum kegagalan, jadi anonisasi IP dan retensi 90 hari tidak perlu diulang.
- **Status produksi**: SQL perbaikan `kota_kabupaten` dijalankan manual di phpMyAdmin, job di-retry, dan produksi terverifikasi berjalan di `v3.1.80`.

## Perbaikan untuk paket `v3.1.81`

1. **Jangan menyunting isi `migrations/026_location_privacy.sql`**. Mengubahnya akan mengganti checksum dan merusak instalasi yang sudah mencatat migrasi 026.
2. Dalam baseline `update-manifest.json`, **entri `026_location_privacy` sudah diganti dengan `027_location_privacy_compat`** yang memuat SQL setara dan kompatibel MariaDB maupun MySQL:
   - Gunakan `REGEXP_SUBSTR(COALESCE(alamat, ''), '(Kota|Kabupaten|Kab[.])[[:space:]]+[^,]+')` — **2 argumen**.
   - Gunakan `REGEXP_REPLACE(..., '^(Kota|Kabupaten|Kab[.])[[:space:]]+', '')` — 3 argumen.
   - Hindari backslash regex dengan `[.]` agar aman terhadap `sql_mode`.
   - Lanjutkan pola idempoten: hanya isi nilai yang masih kosong/default.
3. Pertahankan `checks` untuk tabel `tb_lokasi` dengan kolom `jenis_koleksi`, `izin_tampil_alamat`, dan `kota_kabupaten`.
4. Catatan dampak: situs yang sudah memiliki kolom tersebut (termasuk produksi saat ini) akan tetap ditandai `verified_existing` dan tidak menjalankan ulang SQL 027. Seed di produksi sudah dilakukan manual. Instalasi baru MariaDB akan menjalankan 027 dengan benar karena 026 tidak lagi ada di manifest.
5. Disertakan pula perubahan tampilan detail lokasi pribadi dan antarmuka berikut:
   - `includes/data-license.php`: helper `kandagaPublicLocationParts()` hanya menampilkan kecamatan, kabupaten/kota, dan provinsi bila tercatat; frasa “Alamat lengkap dan foto lokasi hanya tersedia di panel admin dan laporan internal katalog.” dihapus dari `catatan`.
   - Foto lokasi untuk `jenis_koleksi = 'pribadi'` kini ditampilkan karena bersifat generik; lokasi `adat` tanpa izin tetap menyembunyikan fotonya.
   - `pages/disclaimer.php`: narasi privasi lokasi diselaraskan dengan tampilan baru.
   - `includes/access-options.php`: teks akses fisik `pemilik_naskah` dipangkas menjadi “Naskah disimpan oleh pemilik naskah.” KANDAGA tidak menyatakan diri sebagai penghubung pemilik naskah dan pengunjung katalog.
   - `admin/form-edit.php`: setelah simpan, editor tetap berada di halaman edit (tidak redirect ke daftar naskah), menampilkan status “Perubahan tersimpan …”, serta menyediakan tautan header “Lihat Detail Naskah” (`target="_blank"`) dan “Kembali ke Daftar Naskah”.
   - Modul baru `admin/laporan.php` + endpoint read-only `admin/actions/laporan.php` serta aset `admin/assets/js/laporan.js` dan `admin/assets/css/admin-laporan.css`: tab domain naskah/lokasi/penyedia, filter kombinasi, toggle tabel/kartu, paginasi AJAX, dan cetak browser ke PDF dengan batas 500 baris. Akses admin saja; tidak ada rute publik atau ekspor massal.
   - `includes/public-page-header.php`: tautan “Pencarian lanjutan” di hero pencarian kini hanya tampil di layar desktop (`d-none d-md-flex`). Pada mobile tombol “Kategori dan filter” di panel samping menjadi satu-satunya pintu masuk modal filter, sehingga tidak ada duplikasi kontrol.
6. `RELEASE.md`, `CHANGELOG.md`, dan `version.json` sudah diperbarui ke `3.1.81`; `tools/build-release.php` dijalankan ulang oleh workflow dan checksum paket diverifikasi.
7. Rilis dipublikasikan melalui workflow GitHub Actions pada tag `v3.1.81`; paket dan kanal `gh-pages` dihasilkan otomatis dari commit ini.
