# Kandaga v3.1.84

Rilis transisi tanda tangan digital Pusat Pembaruan. Paket memuat manifest bertanda tangan Ed25519 dan kunci publik untuk pembaruan berikutnya.

- Aktifkan ekstensi PHP Sodium pada server web sebelum memperbarui. Gunakan paket resmi dari kanal tepercaya dan cocokkan SHA-256 melalui saluran terpisah. Pemasang 3.1.83 dan sebelumnya belum memeriksa tanda tangan pada pemasangan pertama ini.
- Setelah 3.1.84 terpasang, unduhan dan unggahan ZIP wajib memiliki tanda tangan tepercaya. Pratinjau menampilkan ID kunci penerbit. Sistem memeriksa kembali manifest sebelum memulai pencadangan.
- Tidak ada migrasi SQL baru. Paket kumulatif dari 3.1.70 tetap memerlukan cadangan penuh.

Petunjuk pengelola rilis dan rotasi kunci tersedia di `SECURITY.md`.
