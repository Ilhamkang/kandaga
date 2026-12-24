# Kandaga v3.1.83

Rilis penguatan keamanan. Sesi login berakhir setelah 30 menit tanpa permintaan ke aplikasi atau 12 jam sejak login. Simpan pekerjaan sebelum meninggalkan editor. PHP atau penyimpanan sesi server dapat mengakhiri sesi lebih awal.

- Halaman dan aksi admin menggunakan pemeriksaan status akun bersama. Formulir melalui `kandagaPost()` memeriksa skema, host, dan port Origin serta token CSRF.
- Pemeriksaan unggahan gambar menggunakan ukuran berkas sementara dan mencocokkan tipe gambar dari dua pemeriksaan.
- Browser membatasi sumber URL dasar dan penyematan halaman ke origin yang sama. Kebijakan sumber daya lainnya tetap dalam mode pelaporan.
- Proses build memverifikasi SHA-256 setiap berkas dalam manifest sebelum menulis metadata kanal.

**Sebelum memasang:** bila HTTPS berakhir di reverse proxy dan PHP tidak menerima `HTTPS=on`, atur `KANDAGA_FORCE_HTTPS=1` pada lingkungan PHP. Pastikan proksi meneruskan Host dan port publik serta mengalihkan HTTP ke HTTPS. Opsi ini mengaktifkan cookie Secure dan HSTS termasuk subdomain; gunakan hanya jika semua subdomain siap HTTPS. Biarkan `KANDAGA_DEBUG` tidak disetel di produksi. Nilai `1` menampilkan galat PHP untuk pengembangan lokal.

Pembaruan dari 3.1.70–3.1.82 melalui Pusat Pembaruan. Tidak ada migrasi baru. Paket kumulatif tetap memuat migrasi terdahulu dan mensyaratkan cadangan penuh. Uji di staging dan pastikan cadangan dapat dipulihkan sebelum pemasangan produksi.
