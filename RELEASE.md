# Kandaga v3.1.81

Memperbaiki kompatibilitas pembaruan pada MariaDB, merapikan privasi lokasi, menambah modul **Laporan Terpadu** di admin, dan menghilangkan duplikasi kontrol filter pada tampilan mobile.

- Migrasi `026_location_privacy` diganti di manifest oleh `027_location_privacy_compat`. Isi `026_location_privacy.sql` sengaja tidak diubah agar checksum yang sudah tercatat pada instalasi lama tetap berlaku. Migrasi baru memakai `REGEXP_SUBSTR` dua argumen dan `[.]`, sehingga berjalan baik di MariaDB `>=10.11` maupun MySQL `>=8.0`. Jumlah migrasi additif tetap sebelas sejak baseline `3.1.70`.
- Instalasi yang sudah memiliki kolom `jenis_koleksi`, `izin_tampil_alamat`, dan `kota_kabupaten` akan menandai migrasi 027 sebagai `verified_existing` tanpa menjalankan ulang SQL. Instalasi baru MariaDB menjalankan 027 dengan benar. Nilai `kota_kabupaten` yang masih kosong diisi ulang dari alamat bila pola kota/kabupaten ditemukan; keputusan kurator yang sudah terisi tidak ditimpa.
- Tampilan detail lokasi pribadi kini hanya menampilkan kecamatan, kabupaten/kota, dan provinsi bila tercatat. Foto lokasi generik untuk koleksi `pribadi` ditampilkan, sedangkan lokasi `adat` tanpa izin tetap menyembunyikan foto. Narasi Disclaimer dan teks akses fisik `pemilik_naskah` diselaraskan: KANDAGA tidak menyatakan diri sebagai penghubung pemilik naskah dan pengunjung katalog.
- Editor admin setelah simpan tetap berada di halaman edit, menampilkan status “Perubahan tersimpan”, serta menyediakan tautan **Lihat Detail Naskah** di jendela baru dan **Kembali ke Daftar Naskah**.
- Modul admin baru **Laporan Terpadu** menyediakan tab domain Naskah, Lokasi & Koleksi, dan Penyedia Arsip; filter kombinasi; tampilan tabel/kartu; paginasi AJAX; serta cetak/Simpan PDF melalui browser dengan batas 500 baris. Modul ini admin-only, read-only, tidak memuat rute publik, dan tidak melakukan ekspor massal.
- Tautan “Pencarian lanjutan” pada hero pencarian hanya tampil di desktop. Pada mobile tombol **Kategori dan filter** menjadi satu-satunya pintu masuk modal filter, sehingga tidak ada duplikasi kontrol.

Untuk pembaruan dari v3.1.70 hingga v3.1.80, buka Pusat Pembaruan, unduh paket v3.1.81, lalu ikuti pratinjau migrasi seperti biasa. Karena paket memuat migrasi, backup database penuh wajib sebelum menjalankan pembaruan.
