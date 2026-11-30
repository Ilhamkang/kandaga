# Kandaga v3.1.78

Perapian identitas arsip digital dan penambahan master penyedia tanpa mengubah status akses maupun kepemilikan citra pihak lain.

- Viewer IIIF kini memakai satu panel ringkas berisi Penyedia, Label Manifest, Permalink, keterangan proyek, Web proyek, Informasi kontak, dan Atribusi. `Permalink` diambil dari URL repositori pada metadata kanonik KANDAGA, dengan fallback ke permalink manifest bila diperlukan.
- Logo proyek ditempatkan di sisi kanan panel. Tombol **Disclaimer** di bawahnya membuka modal yang menjelaskan bahwa KANDAGA tidak menyimpan, menyalin, atau mengelola citra digital proyek lain, tidak mengklaim hak atas citra tersebut, serta hanya menyampaikan informasi umum dari sumber yang dipublikasikan secara resmi. Ketentuan penggunaan tetap mengikuti penyedia repositori.
- Tautan viewer di halaman detail dan helper akses digital kini mengarah ke `/iiif-viewer?id=...`. Manifest terus diambil dari database, bukan dari parameter URL bebas. Label teks `PDF` dan `IIIF` dihapus; ikon serta `aria-label` tetap dipertahankan.
- Modul admin baru **Penyedia Arsip Digital** menyediakan CRUD nama, web proyek, logo, keterangan, email kontak, urutan, dan status aktif. Modul berada di menu Manajemen Data, memakai modal tengah, CSRF, validasi URL/email, serta menolak penghapusan bila penyedia masih dipakai naskah.
- Form input dan edit naskah kini dapat memilih penyedia dari master. Relasi `katalog.id_penyedia_arsip` disimpan dan `penyedia_akses` disamakan dengan nama master; data lama tetap dikenali lewat pencocokan nama.
- Migrasi `024_digital_provider.sql` menambah `tb_penyedia_arsip`, kolom/index/foreign key pada `katalog`, serta benih tujuh penyedia dari data yang sudah ada. Paket sekarang membawa sembilan migrasi additif bawaan manifest (`min_from 3.1.70`) dan tetap mewajibkan backup database penuh.
- Pencarian katalog, filter, dan halaman `tampil-naskah` admin dirapikan memakai helper kanonik, query prepared, state filter yang persisten, serta tampilan modal yang konsisten.

Untuk pembaruan dari v3.1.70 hingga v3.1.77, buka Pusat Pembaruan, unduh paket v3.1.78, lalu ikuti pratinjau migrasi seperti biasa. Pastikan backup database penuh tersedia sebelum menjalankan migrasi.
