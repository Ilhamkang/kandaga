# Kandaga v3.1.80

Menguatkan narasi hukum dan distribusi KANDAGA, menerapkan kebijakan lisensi data serta privasi, dan merapikan beberapa perilaku antarmuka publik tanpa mengubah data katalog atau menambah klaim akses terbuka.

- Menambahkan halaman **Kebijakan Lisensi Data** (`/data-license`) dan menyatukan narasi distribusi di **Disclaimer**: fakta/inventaris `CC BY 4.0`, teks asli KANDAGA `CC BY-NC-SA 4.0`, teks katalog cetak tetap © sumber dan hanya diatribusikan, serta hak atas citra tetap pada penyedia. Kode aplikasi tetap `AGPL-3.0` dan pustaka pihak ketiga mengikuti lisensinya masing-masing.
- Menonaktifkan tag GA4 publik, menghentikan penyimpanan IP dan user-agent mentah pada log analitik, serta menerapkan retensi 90 hari dan masking melalui `tools/analytics-retention.php`. Statistik agregat lokal tetap tersedia; tidak ada banner persetujuan baru.
- Menambah **gerbang publikasi** dan kepekaan adat/FPIC: status `izin_publikasi`, `sensitif_adat`, dan bukti persetujuan. Entri suci/terbatas/menunggu menampilkan metadata saja sampai bukti persetujuan tercatat. Lokasi pribadi/adat disembunyikan detail alamatnya sampai diizinkan.
- Menambahkan panel admin **Log Takedown** beserta pencatatan permintaan dan keputusan; kontak penanganan tetap `info@kairaga.com`. Tidak ada ekspor dataset massal atau API publik; ekspor per entri tetap tersedia.
- Menyesuaikan `robots.txt` dan perilaku anti-scraping agar konsisten dengan kebijakan distribusi, serta merapikan narasi README, TEI, dan logo/footer. Penerbit TEI tetap **KANDAGA Union Catalog**; semua format ekspor kini menyertakan `Sumber`, `Lisensi`, dan `Rights`.
- Menambahkan dua migrasi SQL baru, `025_legal_distribution.sql` dan `026_location_privacy.sql`, sehingga paket memuat sebelas migrasi additif sejak baseline `3.1.70`. Karena paket menyertakan migrasi, backup database penuh wajib sebelum pembaruan.

Antarmuka publik yang ikut dirapikan:

- Tooltip metadata pada hasil pencarian kini muncul instan, mengambang di dekat kursor, dan selalu tetap bersentuhan dengan kartu yang dihover; kursor dapat masuk ke tooltip tanpa menutupnya.
- Filter pencarian lanjutan mendapat checkbox **Memiliki gambar IIIF** dan **Memiliki PDF** yang berlaku sebagai union (IIIF, PDF, atau keduanya), termasuk pada jumlah facet.
- Tombol alfabet pada indeks judul hanya ditampilkan untuk huruf yang benar-benar memiliki entri. Halaman kabar memakai satu label kategori berikon tanpa pengulangan judul.
- Logo penyedia pada viewer IIIF ditampilkan tanpa tautan klik; seluruh catatan provenansi dan penafian disatukan dalam modal **Disclaimer**. Provenansi pada halaman detail dipindahkan ke popover info di atas viewer.

Untuk pembaruan dari v3.1.70 hingga v3.1.79, buka Pusat Pembaruan, unduh paket v3.1.80, lalu ikuti pratinjau migrasi seperti biasa. Pastikan backup database penuh selesai sebelum menjalankan pembaruan.
