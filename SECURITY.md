# Kebijakan Keamanan KANDAGA

KANDAGA memandang laporan kerentanan sebagai kontribusi penting bagi pelestarian dan kepercayaan pengguna. Terima kasih atas bantuan Anda.

## Versi yang didukung

| Versi | Status |
|---|---|
| `3.1.x` | Didukung pada **patch terbaru** yang tersedia di kanal `gh-pages`. |
| `< 3.1` | Tidak lagi menerima perbaikan keamanan. |

Rilis terbaru dapat dicek di `version.json` pada kanal rilis GitHub.

## Cara melapor

**Utama — privat:** gunakan tombol **Report a vulnerability** pada tab *Security* repositori ini. Laporan tidak akan terlihat publik.

**Alternatif:** kirim email ke **info@kairaga.com** dengan subjek `[KANDAGA-SECURITY] <ringkasan singkat>`.

Mohon **jangan** membuka issue publik, diskusi, atau commit dengan detail exploit sebelum perbaikan tersedia.

Sertakan bila memungkinkan:

- versi KANDAGA yang terdampak;
- komponen/berkas yang terdampak;
- langkah reproduksi atau proof-of-concept;
- dampak yang mungkin terjadi;
- saran perbaikan bila Anda punya.

## Komitmen respons

- **3 hari kerja:** konfirmasi penerimaan laporan.
- **7 hari:** triage dan penentuan tingkat keparahan.
- **14 hari:** target patch untuk kerentanan *high/critical* bila memungkinkan; *low/medium* dijadwalkan pada rilis berikutnya.
- **Koordinasi disclosure:** detail dipublikasikan setelah patch rilis tersedia. Pelapor akan diberi kredit bila bersedia.

## Cakupan

Kebijakan ini mencakup **kode aplikasi** di repositori ini. Tidak termasuk:

- data naskah, metadata koleksi, gambar, dan materi yang dikelola Kairaga Project;
- kerentanan pada pustaka pihak ketiga — sebaiknya dilaporkan juga ke upstream, namun laporan ke KANDAGA tetap kami terima untuk koordinasi.

Daftar pustaka yang ikut terkemas ada di [`DEPENDENCIES.md`](DEPENDENCIES.md), dengan ringkasan lisensi di [`THIRD_PARTY_NOTICES.md`](THIRD_PARTY_NOTICES.md).

## Proses rilis keamanan

1. Terima laporan melalui kanal privat; jangan commit detail exploit ke `main`.
2. Siapkan perbaikan pada *private fork* atau branch privat.
3. Uji perbaikan, termasuk alur Update Center dan rollback.
4. Perbarui `RELEASE.md`, `version.json`, dan `CHANGELOG.md` dengan catatan tingkat tinggi tanpa PoC.
5. Commit, tag `vX.Y.Z`, lalu push sesuai prosedur rilis normal.
6. GitHub Actions membangun ZIP, SHA-256, dan kanal `gh-pages`; pengguna memperbarui lewat Update Center.
7. Setelah rilis tersedia, publikasikan advisory dan kredit pelapor.

Karena repositori ini public dan berlisensi AGPL-3.0, perubahan kode akhirnya tetap transparan — yang dijaga adalah **waktu**, bukan kerahasiaan permanen.

## Penandatanganan rilis sejak 3.1.84

Pengelola menyiapkan pasangan Ed25519 di lingkungan tepercaya menggunakan PHP Sodium. Buat seed acak `SODIUM_CRYPTO_SIGN_SEEDBYTES` (32 byte) dengan `random_bytes`, turunkan pasangan dengan `sodium_crypto_sign_seed_keypair` dan ambil kunci publik dengan `sodium_crypto_sign_publickey`. Simpan seed dan cadangan terenkripsi di pengelola rahasia. Jangan mencetak seed ke log atau menyimpannya di repositori.

Di GitHub **Settings → Secrets and variables → Actions**, atur:

- **Secret** `KANDAGA_SIGNING_SEED`: Base64 standar seed 32 byte.
- **Variable** `KANDAGA_RELEASE_KEYS`: larik JSON berisi satu hingga empat kunci **publik** Base64, misalnya `["<publik-A>","<publik-B>"]`. Nilai ini ikut diterbitkan dalam paket. Verifikasi sidik jari SHA-256 kunci publik melalui saluran terpisah.

Lindungi perubahan workflow dan pembuatan tag `v*`. Hanya langkah build menerima seed. `php tools/build-release.php` memerlukan kedua variabel dan berhenti bila kunci tidak cocok. Jalankan build dari checkout bersih. Paket pengujian dengan kunci sementara tidak boleh dipublikasikan.

Versi 3.1.84 menjadi titik awal kepercayaan. Verifikasi asal paket pertama secara terpisah. Pada pemasangan dari Git tanpa `release_keys` di manifest lokal, administrator harus memasang `KANDAGA_RELEASE_KEYS` dari sumber tepercaya di lingkungan PHP. Jangan mengambil kunci awal dari ZIP yang sedang diperiksa.

Untuk rotasi terencana, tanda tangani rilis peralihan dengan A dan sertakan A serta B. Setelah instalasi menerima B, tanda tangani rilis baru dengan B dan hapus A dari daftar. Simpan paket peralihan untuk instalasi yang melewatkannya. Rollback memulihkan daftar kunci versi lama. Jika kunci diduga bocor, hentikan publikasi dan distribusikan kembali kunci tepercaya melalui saluran independen.

## Pengerasan deployment

Operator disarankan untuk:

- tidak pernah menyimpan kredensial di `config/database.php`; gunakan `config/database.local.php` atau variabel `KANDAGA_DB_*`;
- memastikan `/.git`, `/config/*`, dan folder upload tidak bisa diakses/dieksekusi dari web;
- menjaga permission file upload tetap non-eksekutabel;
- membatasi akses `/admin` hanya untuk akun yang berwenang dan memakai rate-limit bila tersedia;
- segera menerapkan paket rilis yang menyertakan perbaikan keamanan.

## Catatan pengaktifan di GitHub

Fitur **private vulnerability reporting** dan **branch protection** diaktifkan dari GitHub UI:

```text
Settings → Security → Security policy / Private vulnerability reporting
Settings → Branches → Branch protection rules untuk main
```

File ini berisi kebijakannya; pengaktifan fitur perlu dilakukan oleh maintainer repo.
