<?php
require_once __DIR__ . '/../config/bootstrap.php';
ini_set('display_errors', 0);
error_reporting(E_ALL);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/version.php';
require_once __DIR__ . '/../includes/public-page-header.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Ketentuan Penggunaan dan Penafian - KANDAGA</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style-tentang.css?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>">

    <style>
        body { background-color: var(--kandaga-surface); color: var(--kandaga-text); font-family: var(--kandaga-font-ui); line-height: 1.6; }
        .wrapper-disclaimer { background: white; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); padding: 45px; }

        h4 { color: #0f172a; font-weight: 700; margin-top: 35px; margin-bottom: 15px; display: flex; align-items: center; border-bottom: 2px solid #f1f5f9; padding-bottom: 8px; }
        h4 i { color: var(--kandaga-primary, #0f766e); margin-right: 12px; font-size: 1.3rem; }

        h5 { color: #1e293b; font-weight: 600; margin-top: 20px; margin-bottom: 10px; }
        p, li { color: #475569; font-size: 0.95rem; text-align: justify; }
        ul, ol { padding-left: 22px; }
        li { margin-bottom: 10px; }
        .wrapper-disclaimer hr { border-color: #e2e8f0; }

        .alert-notice { background-color: var(--kandaga-primary-soft, #ccfbf1); border-left: 4px solid var(--kandaga-primary, #0f766e); border-radius: 8px; padding: 20px; margin-bottom: 30px; }
        .table-matrix { font-size: 0.9rem; margin-top: 15px; margin-bottom: 20px; }
        .table-matrix th { background-color: #f8fafc; color: #1e293b; font-weight: 600; }
        .license-badge { font-size: 0.8rem; }
    </style>
<?php include __DIR__ . '/../includes/module-head.php'; ?>
</head>

<body class="kandaga-module kandaga-special-page kandaga-disclaimer-page">
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<?php kandagaPublicHeader('Ketentuan Penggunaan & Penafian', 'fa-scale-balanced', 'Kebijakan penggunaan data, atribusi, dan tanggung jawab platform KANDAGA.', '', 'Tentang Proyek'); ?>

<div class="container pb-5">
    <div class="wrapper-disclaimer kandaga-prose">

    <div class="alert-notice">
        <h5 class="fw-bold text-dark mb-2"><i class="fas fa-gavel text-primary me-2"></i> Ketentuan Umum Penggunaan Platform</h5>
        <p class="mb-2"><strong>KANDAGA</strong> adalah katalog bersama digital lintas institusi dan perorangan yang berfokus pada pendokumentasian naskah Sunda. Dokumen ini menjelaskan ketentuan penggunaan, batas tanggung jawab, serta pengelolaan hak atas data dan kode aplikasi.</p>
        <p class="mb-0 small text-muted"><i class="fas fa-exclamation-circle text-warning me-1"></i> <strong>Cara membaca ketentuan ini:</strong> Dengan mengakses atau menggunakan layanan KANDAGA, Anda dianggap telah membaca ketentuan di bawah ini. Jika tidak menyetujuinya, mohon tidak menggunakan data atau layanan yang disediakan.</p>
    </div>

    <h4><i class="fas fa-exclamation-triangle"></i> 1. Batas Tanggung Jawab atas Penyalahgunaan Data</h4>
    <p>Sebagai platform terbuka untuk kebutuhan akademik dan publik, KANDAGA menjelaskan batas tanggung jawabnya terhadap penyalahgunaan data oleh pihak ketiga melalui ketentuan berikut:</p>
    <ul>
        <li><strong>Larangan Klaim Hak Cipta Sepihak:</strong> Data katalog tidak boleh didaftarkan sebagai hak cipta, paten, atau Hak Kekayaan Intelektual (HKI) komersial atas nama pihak lain tanpa dasar hukum dan izin dari pemilik sahnya. Klaim sepihak seperti itu tidak kami akui dan dapat kami sanggah sesuai hukum yang berlaku.</li>
        <li><strong>Penyalahgunaan Data untuk Keuntungan Finansial:</strong> Seluruh data di KANDAGA disediakan demi pertumbuhan ilmu pengetahuan. Pihak yang menggunakan metadata, hasil transkripsi, atau pratinjau gambar untuk diperjualbelikan, dijadikan konten berbayar, atau diintegrasikan ke dalam sistem komersial tanpa izin pemilik sah naskah fisik, bertanggung jawab sendiri sesuai hukum pidana maupun perdata yang berlaku.</li>
        <li><strong>Perlindungan dari Distorsi Teks:</strong> KANDAGA tidak bertanggung jawab atas interpretasi keliru, pemotongan kutipan, atau pengubahan narasi katalog oleh pihak lain di media lain yang dapat memicu disinformasi sejarah, pelanggaran etika, atau sengketa sosial-budaya.</li>
    </ul>

    <h4><i class="fas fa-code"></i> 2. Hak Kekayaan Intelektual dan Keterbukaan Kode Sumber</h4>
    <p>KANDAGA membedakan secara tegas antara kode aplikasi dan data yang dikelolanya:</p>
    <ul>
        <li><strong>Kepemilikan Kode:</strong> Arsitektur perangkat lunak, rancangan basis data, logika pemrograman (PHP, SQL, JavaScript), dan desain antarmuka dikembangkan secara mandiri oleh Kairaga Project dan dipublikasikan sebagai perangkat lunak sumber terbuka.</li>
        <li><strong>Lisensi Kode:</strong> Kode sumber tersedia di <a href="https://github.com/Ilhamkang/kandaga" target="_blank" rel="noopener noreferrer">github.com/Ilhamkang/kandaga</a> di bawah lisensi <a href="https://github.com/Ilhamkang/kandaga/blob/main/LICENSE" target="_blank" rel="noopener noreferrer">GNU AGPL-3.0</a>. Publik boleh melihat, mempelajari, memodifikasi, dan mendistribusikan kode selama mematuhi ketentuan AGPL-3.0, termasuk kewajiban menyediakan kode sumber bagi pengguna yang berinteraksi dengan versi yang dimodifikasi melalui jaringan.</li>
        <li><strong>Batasan Cakupan:</strong> Lisensi kode tidak meliputi data naskah, metadata koleksi, gambar, atau materi pihak ketiga. KANDAGA tidak memberikan satu lisensi pukul rata untuk seluruh data. Rinciannya: fakta dan kode inventaris mengikuti <a href="https://creativecommons.org/licenses/by/4.0/deed.id" target="_blank" rel="noopener noreferrer">CC BY 4.0</a>; teks asli yang disusun kurator KANDAGA mengikuti <a href="https://creativecommons.org/licenses/by-nc-sa/4.0/deed.id" target="_blank" rel="noopener noreferrer">CC BY-NC-SA 4.0</a>; teks saduran katalog cetak atau inventaris lama tetap <strong>© sumber</strong>, ditampilkan sebagai rujukan beratribusi dan tidak dilisensikan ulang; citra serta logo penyedia tetap berada di bawah hak pemilik atau institusi asal. Pustaka pihak ketiga mengikuti lisensinya masing-masing sebagaimana tercantum dalam <a href="https://github.com/Ilhamkang/kandaga/blob/main/THIRD_PARTY_NOTICES.md" target="_blank" rel="noopener noreferrer">pemberitahuan pihak ketiga</a>. Lihat <a href="<?= BASE_URL ?>/pages/data-license">matriks lisensi data</a> untuk ringkasan lengkap.</li>
        <li><strong>Pelaporan Kerentanan:</strong> Temuan keamanan pada kode dapat disampaikan secara privat melalui kanal yang dijelaskan dalam <a href="https://github.com/Ilhamkang/kandaga/blob/main/SECURITY.md" target="_blank" rel="noopener noreferrer">kebijakan keamanan</a> KANDAGA.</li>
    </ul>

    <h4><i class="fas fa-user-shield"></i> 3. Batasan Wewenang dan Akuntabilitas Pengguna</h4>
    <p>Untuk menjaga akuntabilitas data, tata kelola akses KANDAGA diatur berdasarkan peran berikut:</p>

    <h5>A. Admin / Webmaster</h5>
    <p>Admin memiliki wewenang atas pemeliharaan server, keamanan sistem, optimasi performa, validasi akun kontributor, serta penanganan keluhan terkait data. Tanggung jawab Admin mencakup keamanan siber dan kepatuhan regulasi digital platform, tanpa bertindak sebagai penjamin keaslian fisik manuskrip atau keabsahan kepemilikan naskah di lapangan.</p>

    <h5>B. Kontributor / Kurator Data</h5>
    <p>Kontributor yang telah diverifikasi memiliki wewenang mengunggah deskripsi teks, memasukkan kode katalogisasi, dan menyelaraskan metadata naskah. Kontributor bertanggung jawab secara akademik atas keaslian data yang dimasukkannya. KANDAGA menyimpan log audit atas aktivitas setiap akun kontributor. Jika terjadi pelanggaran hak cipta atau pemalsuan data oleh kontributor, tanggung jawab melekat pada pemilik akun tersebut.</p>

    <h5>C. Pengunjung Publik</h5>
    <p>Pengunjung Publik memperoleh hak akses non-eksklusif untuk memanfaatkan data sebagai referensi pendidikan atau penelitian non-komersial. Yang dilarang adalah <strong>penarikan massal yang membebani server</strong>, seperti <i>automated scraping, crawling,</i> atau manipulasi URL berulang untuk mengunduh seluruh katalog. Ekspor satuan per naskah tetap tersedia gratis pada halaman detail; untuk kebutuhan riset lanjutan, silakan hubungi Webmaster. Belum tersedia API atau unduhan dataset massal publik. Setiap karya ilmiah yang dihasilkan dianjurkan menyertakan sitasi KANDAGA dan instansi asal naskah.</p>

    <h4><i class="fas fa-images"></i> 4. Hak Cipta Gambar Digital dan Objek Fisik Manuskrip</h4>
    <p>Aspek kepemilikan visual dan material atas benda cagar budaya digital diatur berdasarkan hak cipta asal:</p>
    <ul>
        <li><strong>Hak Cipta Melekat pada Pemegang Asli:</strong> KANDAGA tidak memiliki, membeli, atau mengambil alih hak cipta atas lembaran fisik maupun foto digital naskah yang terdaftar. Hak tersebut tetap berada di tangan lembaga penyimpan resmi, proyek preservasi eksternal, atau kolektor pribadi/ahli waris yang sah.</li>
        <li><strong>Citra IIIF Eksternal:</strong> KANDAGA tidak mengelola citra dari repositori IIIF eksternal. Viewer hanya menampilkan manifest yang tersimpan pada data kanonik naskah, bukan URL bebas. Sebagian pratinjau lokal disimpan terbatas atas dasar atribusi/izin sumber dan tunduk pada ketentuan penyedia; provenansi pratinjau ditampilkan pada halaman detail.</li>
        <li><strong>Atribusi Proyek Digitalisasi:</strong> Untuk gambar yang bersumber dari proyek pihak ketiga seperti <i>DREAMSEA</i> atau perpustakaan nasional, KANDAGA bertindak sebagai media penyelarasan katalog bersama dan tunduk pada aturan lisensi proyek asal dengan menampilkan nama institusi atau proyek tersebut secara transparan. Logo penyedia tetap menjadi hak pemiliknya.</li>
        <li><strong>Perlindungan Koleksi Komunitas dan Perorangan:</strong> Gambar naskah dari koleksi pribadi atau masyarakat adat ditampilkan hanya atas dasar persetujuan tertulis/terdokumentasi dari pemilik/pemangku adat. Naskah yang ditandai sensitif atau berstatus terbatas/menunggu persetujuan hanya menampilkan metadata tanpa citra. Pengguna luar tidak boleh mereproduksi visual tersebut tanpa persetujuan tertulis terpisah dari pemilik atau keluarga ahli waris.</li>
    </ul>

    <h4><i class="fas fa-book-open"></i> 5. Atribusi Sumber Rujukan, Katalog Cetak, dan Bibliografi Sekunder</h4>
    <p>KANDAGA menjunjung tinggi orisinalitas riset dan hak moral peneliti terdahulu yang telah memetakan sejarah manuskrip:</p>
    <ul>
        <li><strong>Atribusi Karya Bibliografi:</strong> Data penomoran, deskripsi fisik, kolofon, atau catatan sejarah naskah yang disadur dari katalog cetak klasik, buku inventaris lama, disertasi, maupun jurnal ilmiah wajib mencantumkan sumber referensi primernya secara presisi di dalam sistem KANDAGA.</li>
        <li><strong>Sitasi Ganda:</strong> Pengguna yang mengutip data dari platform ini untuk karya ilmiah dianjurkan menerapkan sitasi ganda: mengutip KANDAGA sebagai penyedia katalog bersama digital, sekaligus sumber bibliografi primer yang tertera pada kartu deskripsi naskah.</li>
        <li><strong>Privasi Lokasi Koleksi:</strong> Untuk koleksi pribadi/perorangan, halaman publik hanya menampilkan kecamatan, kabupaten/kota, dan provinsi bila tercatat, serta foto lokasi generik bila tersedia. Alamat lengkap dan detail kontak tidak ditampilkan, kecuali terdapat persetujuan tertulis untuk menampilkannya.</li>
    </ul>

    <h4><i class="fas fa-hand-holding-heart"></i> 6. Kebijakan Non-Komersial dan Transparansi Pemeliharaan</h4>
    <p>KANDAGA dikelola tanpa orientasi keuntungan finansial:</p>
    <ul>
        <li><strong>Donasi dan Hibah:</strong> KANDAGA tidak menarik bayaran atau royalti dari data kebudayaan. Dukungan finansial, donasi sukarela, maupun dana hibah dicatat secara akuntabel dan digunakan untuk pemeliharaan infrastruktur digital, seperti hosting, domain, SSL, dan keamanan siber.</li>
        <li><strong>Tanpa Paywall:</strong> Seluruh metadata pencarian disediakan secara gratis bagi publik tanpa pembatasan akses berbayar.</li>
    </ul>

    <h4><i class="fas fa-envelope-open-text"></i> 7. Protokol Penurunan Konten</h4>
    <p>KANDAGA menyediakan mekanisme penanganan sengketa hak cipta data melalui verifikasi permohonan:</p>
    <p>Apabila Anda adalah pemilik sah secara hukum—lembaga resmi, kolektor, pemangku adat, atau ahli waris—atas suatu manuskrip yang datanya diduga melanggar hak privasi, hak cipta, atau kesakralan adat, Anda dapat mengajukan permohonan penurunan konten <i>(take-down request)</i> melalui email resmi <a href="mailto:info@kairaga.com">info@kairaga.com</a> dengan subjek “Permohonan Take-down KANDAGA”.</p>
    <p><strong>Checklist bukti yang perlu disertakan:</strong> (1) identitas dan kapasitas pemohon; (2) bukti kepemilikan, identitas digitalisasi, atau surat persetujuan pemangku adat; (3) judul/kode inventaris atau tautan halaman naskah yang dipermasalahkan; (4) bagian data yang diminta ditindaklanjuti (citra, teks saduran, alamat, atau seluruh metadata); dan (5) alasan permintaan. Permohonan tanpa bukti tidak dapat diproses.</p>
    <p>Admin akan memeriksa berkas dan dapat <strong>menghapus, menyunting, atau menangguhkan</strong> citra maupun metadata—termasuk metadata sensitif atau data pribadi—dalam waktu maksimal dua hari kerja. Tindakan yang diambil dicatat dalam log keputusan take-down internal. Penurunan tidak selalu bersifat permanen; konten dapat ditampilkan kembali setelah bukti persetujuan yang sah diterima.</p>

    <h4><i class="fas fa-chart-line"></i> Analitik Kunjungan dan Privasi</h4>
    <p>Untuk pengembangan layanan, KANDAGA menggunakan statistik agregat lokal: halaman yang dibuka, waktu kunjungan, kata kunci pencarian, dan jumlah pembukaan naskah. <strong>Alamat IP mentah dan user-agent tidak disimpan lagi</strong>. Data lama telah dianonimkan hingga tingkat jaringan (IPv4 /24 dan IPv6 /64) dan bersih sesuai retensi 90 hari. Rincian agregat hanya tersedia bagi administrator.</p>
    <p>Tag Google Analytics 4 untuk halaman publik dinonaktifkan, dan tidak ada pengiriman data pengunjung ke layanan geolokasi eksternal. Tidak ada banner consent karena tidak ada pelacakan pihak ketiga yang dimuat pada halaman publik.</p>
    <hr class="my-4">

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center bg-light p-3 rounded border">
        <div class="text-start mb-2 mb-md-0">
            <p class="mb-0 small text-muted"><strong>Lisensi data KANDAGA:</strong></p>
            <p class="mb-0 small text-muted">Fakta/kode inventaris: <a href="https://creativecommons.org/licenses/by/4.0/deed.id" target="_blank" rel="noopener noreferrer" class="fw-bold">CC BY 4.0</a>. Teks asli kurator KANDAGA: <a href="https://creativecommons.org/licenses/by-nc-sa/4.0/deed.id" target="_blank" rel="noopener noreferrer" class="fw-bold">CC BY-NC-SA 4.0</a>. Teks katalog cetak: © sumber, tidak dilisensikan ulang. Citra: hak penyedia. Rincian ada pada <a href="<?= BASE_URL ?>/pages/data-license">matriks lisensi data</a>.</p>
        </div>
        <div class="text-md-end text-center flex-shrink-0">
            <span class="badge bg-secondary p-2 license-badge"><i class="fab fa-creative-commons me-1"></i> CC BY 4.0 / BY-NC-SA 4.0</span>
        </div>
    </div>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center bg-light p-3 rounded border mt-2">
        <div class="text-start mb-2 mb-md-0">
            <p class="mb-0 small text-muted"><strong>Lisensi kode aplikasi:</strong></p>
            <p class="mb-0 small text-muted">Kode KANDAGA dirilis di bawah <a href="https://github.com/Ilhamkang/kandaga/blob/main/LICENSE" target="_blank" rel="noopener noreferrer" class="fw-bold">GNU AGPL-3.0</a>. Rincian komponen pihak ketiga tersedia di repositori proyek.</p>
        </div>
        <div class="text-md-end text-center flex-shrink-0">
            <span class="badge bg-primary p-2 license-badge"><i class="fas fa-code me-1"></i> AGPL-3.0</span>
        </div>
    </div>

    <p class="text-center text-muted small mt-4 mb-0">
        <em>Ketentuan Penggunaan dan Penafian — Katalog Bersama KANDAGA<br>
        Terakhir diperbarui: November 2026<br>
        Versi aplikasi: <?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>
        </em>
    </p>

</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script src="<?= BASE_URL ?>/assets/js/jquery-3.6.0.min.js"></script>
<script src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>"></script>

</body>
</html>
