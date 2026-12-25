# Verifikasi email kontributor — v3.1.86

## Aktivasi

1. Buat cadangan penuh dan pasang migrasi `028_email_verification` melalui Pusat Pembaruan. Migrasi hanya menambah struktur. Akun lama dan akun yang dibuat lewat Tambah Pengguna tidak mendapat tanggal verifikasi fiktif.
2. Di Goah → Pengaturan → Pendaftaran kontributor, isi URL utama yang digunakan publik, termasuk subfolder instalasi. Contoh: `https://katalog.example.org/kandaga`. Jangan tambahkan `/login.php`. HTTP hanya diterima untuk localhost. Isi kotak surat penerima notifikasi admin.
3. Pilih **Tunggu persetujuan admin** (bawaan) atau **Setujui kontributor otomatis**. Mode dibaca ketika email dikonfirmasi. Mengubah mode tidak menyetujui akun yang sudah menunggu peninjauan.
4. Pastikan SMTP aktif melalui email uji. Gunakan SSL atau STARTTLS di produksi. Perubahan pengaturan SMTP memerlukan pengujian ulang.
5. Daftarkan akun uji dan periksa pengiriman ke kotak masuk pendaftar serta admin. Periksa pula domain, subfolder, dan akses ke `pages/verifikasi-email.php`.

## Alur

- Pendaftar publik baru berperan sebagai kontributor. Login menunggu konfirmasi email serta persetujuan akun. Pemblokiran akun tetap berlaku.
- Tautan berlaku 24 jam. Bagian setelah `#` dibaca oleh JavaScript dan dihapus dari bilah alamat. Membuka halaman saja tidak mengonfirmasi email. Pengguna harus menekan tombol **Konfirmasi email**. Jika layanan pemindai email menghapus bagian tautan ini, periksa pengaturan penulisan ulang tautan.
- Pengiriman ulang dapat diminta dari halaman login dengan CAPTCHA atau dari Daftar Pengguna. Jeda minimal 60 detik dan batas lima permintaan per akun dalam satu jam berlaku bersama. Gunakan tautan terbaru. Kegagalan pengiriman ulang tidak membatalkan tautan yang masih berlaku.
- Akun tetap tersimpan jika pengiriman gagal. Setelah konfigurasi diperbaiki, kirim ulang dari Daftar Pengguna. Administrator dapat melihat status pengiriman terakhir. Status terkirim berarti SMTP menerima pesan, tanpa jaminan bahwa pesan masuk ke kotak masuk.
- Notifikasi persetujuan atau penolakan dikirim kepada pemilik email yang sudah dikonfirmasi. Catatan internal hanya terlihat oleh administrator. Kegagalan pengiriman tidak membatalkan keputusan; belum ada antrean percobaan ulang otomatis.

## Uji sebelum rilis

- Ulangi migrasi di salinan MySQL dan MariaDB. Periksa akses admin lama, kontributor lama, dan akun buatan admin.
- Uji kedua mode dengan SMTP uji. Periksa badge dan filter **Siap ditinjau**, persetujuan, penolakan, dan login.
- Periksa tautan setelah kedaluwarsa, sesudah konfirmasi, dan sesudah kirim ulang. Uji SMTP nonaktif lalu pulihkan pengiriman.
- Uji pemasangan paket bertanda tangan, backup dan rollback penuh di staging. Saat kembali ke versi sebelum fitur ini, hentikan pendaftaran publik sampai versi yang sesuai dipasang kembali.
