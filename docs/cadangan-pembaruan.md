# Cadangan otomatis Pusat Pembaruan — v3.1.86

Saat memeriksa ZIP unggahan maupun unduhan, Pusat Pembaruan membandingkan migrasi paket dengan catatan `kandaga_schema_migrations`, checksum SQL, kolom, dan indeks yang disyaratkan manifest. Dua situs dengan versi yang sama dapat memperoleh rekomendasi berbeda.

| Kondisi | Tindakan |
|---|---|
| Tidak ada migrasi atau semua sudah tercatat dan struktur sesuai | Cadangkan kode saja jika kebijakan paket mengizinkan. Administrator tetap dapat memilih cadangan penuh jika tersedia. |
| Ada migrasi baru, kolom atau indeks belum sesuai, atau riwayat belum lengkap | Cadangkan kode dan seluruh tabel. Mode kode saja tidak tersedia. |
| Struktur tersedia tetapi riwayat belum lengkap | Sesudah cadangan penuh, catat struktur yang sudah tersedia tanpa menjalankan ulang SQL terkait. |
| Checksum SQL berbeda dari catatan migrasi | Hentikan pemeriksaan. Periksa riwayat dan paket sebelum melanjutkan. |
| Status migrasi berubah setelah pratinjau | Minta pratinjau baru sebelum pemeliharaan dimulai. |
| Periksa & Lengkapi saat semua migrasi sudah sesuai | Tidak membuat pekerjaan atau cadangan baru. |

Dalam mode kode saja, sistem tetap memeriksa metadata database, mencadangkan berkas yang diganti atau dihapus, dan memverifikasi hasil. Sistem tidak mengekspor isi tabel, menjalankan SQL migrasi, atau menulis riwayat migrasi. Pemulihan kode tidak mengembalikan data ke waktu pencadangan. Tetap jalankan cadangan database berkala di luar Pusat Pembaruan.

## Transisi dan kebijakan rilis

Pemasangan dari 3.1.85 menggunakan mesin versi lama dan tetap memerlukan cadangan penuh untuk migrasi 028. Deteksi otomatis digunakan oleh mesin 3.1.86 pada pembaruan berikutnya.

Pada paket kumulatif, `backup.default` bernilai `auto`, `allow_code_only` bernilai `true`, dan `database` bernilai `auto`. Izin ini bersyarat pada pemeriksaan lokal. Untuk rilis yang memerlukan cadangan penuh terlepas dari riwayat SQL, tetapkan `allow_code_only` ke `false` serta sesuaikan catatan paket sebelum menandatangani rilis. Jangan mengubah SQL migrasi yang telah diterbitkan.

## Pemeriksaan

Jalankan `php .github/check-backup-plan.php`. Uji di staging dengan skema lengkap, migrasi tertunda, dan riwayat belum lengkap. Bandingkan tahapan pekerjaan dan ketersediaan unduhan SQL; uji pula pilihan penuh manual dan kedua jenis pemulihan.
