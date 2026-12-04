# Kandaga v3.1.82

Memperbaiki error pada halaman statistik dan kontributor, lalu menyelaraskan statistik relasi bibliografi antara halaman publik dan admin.

- Memperbaiki fatal error `/statistik` akibat pemanggilan `kandagaBibliographyRelationStats()` sebelum `includes/catalog-filters.php` dimuat.
- Memperbaiki error "Illegal mix of collations" pada `/kontributor`, detail kontributor, dan monitor status pengguna admin dengan mematok kolasi perbandingan `users.username` dan `user_logs.username`.
- Mengekstrak helper agregat facet/statistik bibliografi ke `includes/catalog-facets.php` dan memakai agregat relasi bibliografi bersama untuk publik dan admin.
- Menyinkronkan angka card admin dengan statistik publik dan menampilkan panel relasi bibliografi admin dengan modal rincian/filter sebelum menuju daftar koleksi `tampil-naskah`.
- Menambah filter `relasi_bibliografi` pada `admin/tampil-naskah.php` (katalog, penelitian, keduanya, hanya katalog, hanya penelitian, belum terhubung) beserta chip aktif.

Rilis ini tidak menambah migrasi SQL. Untuk pembaruan dari v3.1.70 hingga v3.1.81, pasang paket v3.1.82 melalui Pusat Pembaruan.
