# v3.1.76 — Eksplorasi katalog, izin edit, dan pratinjau bagikan

- Menyapu literal biru aplikasi ke token tema Teal/slate pada halaman publik dan panel GA4 admin tanpa mengubah bundle Bootstrap lokal.
- Mendesain ulang `/search` menjadi hero centered “Eksplorasi Katalog Naskah”, satu modal filter terpusat, dan chip filter aktif yang tetap informatif.
- Membangun opsi filter lanjutan dari relasi database nyata dengan pembatasan silang berdasarkan kata kunci dan filter lain.
- Menambahkan hovercard metadata hasil pencarian dari satu query batch per halaman untuk perangkat hover dan fokus keyboard.
- Menyusun ulang kartu detail naskah menjadi **Akses Naskah** dan **Arsip Digital**, dengan lokasi penyimpanan tetap terlihat dan tautan eksternal aman.
- Membatasi tombol edit hanya untuk admin dan kontributor berhak, dengan validasi peran, status, dan kepemilikan dari database.
- Menambahkan token CSRF tersembunyi pada form edit dan pemeriksaan skema yang jelas sebelum penyimpanan metadata akses.
- Menghilangkan garis bawah tebal pada baris terakhir card detail tanpa mengubah garis antarbaris.
- Menyamakan `canonical`, `og:url`, dan URL share ke `/detail?id=...` serta menambahkan dimensi, `secure_url`, alt, fallback gambar, dan dukungan proxy HTTPS pada metadata Open Graph/Twitter.
- Mempertahankan manifest pembaruan pada baseline `3.1.70` agar paket tetap dapat dipasang dari v3.1.70 hingga v3.1.75.
