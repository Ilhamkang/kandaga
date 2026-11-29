# Kandaga v3.1.76

Penyempurnaan eksplorasi katalog, detail naskah, izin edit, dan pratinjau bagikan dengan tema Teal yang konsisten.

- Seluruh literal biru pada halaman publik disapu ke token Teal/slate pada navbar, tombol, tautan, fokus, pagination, badge, footer, kartu koleksi, katalog, indeks lokasi, statistik, diagram, dan panel GA4 admin. Bundle Bootstrap lokal tetap tidak diubah.
- Halaman `/search` kini memakai hero centered berjudul “Eksplorasi Katalog Naskah” tanpa eyebrow, lead, contoh chip, atau ikon kaca pembesar di atas judul. Chip filter aktif tetap tampil dan satu `#searchFiltersModal` dipakai bersama desktop serta mobile.
- Filter lanjutan kini dibangun dari relasi database nyata: `naskah_aksara`, `naskah_bahasa`, `naskah_alas_tulis`, dan `katalog.id_lokasi`. Opsi ikut terbatasi silang dan kata kunci; nilai yang konflik tetap ditampilkan agar dapat dibatalkan.
- Kartu dan baris hasil pencarian memiliki hovercard metadata berisi judul, kode inventaris, lokasi, bahasa, aksara, alas tulis, dan akses digital. Datanya diambil sekali per halaman lewat query batch, tanpa AJAX berulang, serta hanya aktif pada perangkat hover dan fokus keyboard.
- Detail naskah menampilkan dua card berdampingan: **Akses Naskah** berisi akses fisik dan lokasi koleksi, serta **Arsip Digital** berisi properti digital. Pada mobile kedua card tersusun vertikal. Tautan IIIF/PDF divalidasi dan memakai `target="_blank" rel="noopener noreferrer"`; label **Advance viewer** diganti **Viewer digital**.
- Tombol edit pada detail hanya muncul untuk admin atau kontributor yang berhak sebagai kurator lokasi, `penginput_awal`, atau `penyunting_terakhir`. Status dan user divalidasi ulang dari database, lalu diarahkan ke editor admin.
- Jalur simpan editor kini memakai hidden `csrf_token` di form. Pemeriksaan skema memberi pesan jelas bila migrasi `020_catalog_access_metadata.sql` belum dijalankan, sehingga tidak lagi menghasilkan 500 generik.
- Garis tebal horizontal di bawah tabel card detail dihilangkan dengan membersihkan `border-bottom` pada sel baris terakhir; garis antarbaris lain tetap terjaga.
- Metadata bagikan disatukan: `canonical`, `og:url`, dan URL tombol share memakai satu rute ramah `/detail?id=...`. `og:image`/`twitter:image` selalu dihasilkan, memakai gambar naskah asli atau fallback placeholder, lengkap dengan `og:image:width`, `og:image:height`, `og:image:secure_url`, dan dukungan `X-Forwarded-Proto` untuk server balik proxy HTTPS.

Paket tetap membawa seluruh migrasi additif bawaan manifest (`min_from 3.1.70`), termasuk `020_catalog_access_metadata.sql`. Pusat Pembaruan tetap mewajibkan backup database penuh sebelum pemasangan. Pastikan migrasi 020 dijalankan pada database online sebelum menyunting metadata akses naskah.

Untuk pembaruan dari v3.1.70 hingga v3.1.75, buka Pusat Pembaruan, unduh paket v3.1.76, lalu ikuti pratinjau migrasi seperti biasa.
