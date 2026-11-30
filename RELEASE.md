# Kandaga v3.1.79

Merapikan identitas Importer Website agar tidak lagi memakai nama proyek pihak ketiga pada berkas, endpoint, dan label antarmuka, tanpa mengubah data katalog atau skema database.

- Modul importer web berganti nama menjadi **Importer Website**: `website-import.php` untuk action/engine/include, `website-importer.js` untuk aset JavaScript, selector `#website-importer` pada CSS/JS, serta template `website-normalized-template.csv`. Endpoint lama tidak lagi dipakai dan akan dihapus saat pembaruan.
- Label dan panduan kini memakai istilah **Importer Website**. Nilai internal `engine=web` dan alias `?engine=dreamsea` dipertahankan agar tautan lama serta batch yang sudah tersimpan tetap terbaca.
- File lama `admin/engines/proses-import-dreamsea.php` dihapus. Berkas ini tidak direferensikan, men-hardcode penyedia `DREAMSEA`, dan masih auto-create master; penghapusan ini mendukung aturan bahwa master Kandaga tidak dibuat otomatis.
- Skema identifier `dreamsea-msid` dan `dreamsea-ds` sengaja dipertahankan sebagai nilai warisan di `katalog_identifiers` karena dipakai deduplikasi dan pencarian entri induk. Nama penyedia `DREAMSEA`, URL repositori asli, dan atribusi proyek tetap dipertahankan sebagai provenansi, bukan sebagai klaim hosting atau kepemilikan.
- Manifest pembaruan menambahkan enam path lama ke daftar `delete` sehingga berkas hasil rename dan importer usang dibersihkan pada instalasi yang diperbarui. Tidak ada migrasi SQL baru pada rilis ini; sembilan migrasi bawaan dari baseline `3.1.70` tetap sama.

Untuk pembaruan dari v3.1.70 hingga v3.1.78, buka Pusat Pembaruan, unduh paket v3.1.79, lalu ikuti pratinjau migrasi seperti biasa. Karena paket masih menyertakan migrasi SQL, pastikan backup database penuh selesai sebelum menjalankan pembaruan.
