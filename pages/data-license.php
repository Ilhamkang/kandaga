<?php
require_once __DIR__ . '/../config/bootstrap.php';
ini_set('display_errors', 0);
error_reporting(E_ALL);
require_once __DIR__ . '/../includes/version.php';
require_once __DIR__ . '/../includes/data-license.php';
require_once __DIR__ . '/../includes/public-page-header.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Matriks Lisensi Data - KANDAGA</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style-tentang.css?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>">
    <style>
        body { background-color: var(--kandaga-surface); color: var(--kandaga-text); font-family: var(--kandaga-font-ui); line-height: 1.6; }
        .wrapper-license { background: #fff; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,.05); padding: 40px; }
        .wrapper-license h4 { color: #0f172a; font-weight: 700; margin-top: 28px; margin-bottom: 14px; }
        .wrapper-license p, .wrapper-license li { color: #475569; font-size: .95rem; text-align: justify; }
        .table-matrix { font-size: .9rem; }
        .table-matrix th { background: #f8fafc; color: #1e293b; font-weight: 600; }
        .notice { background: var(--kandaga-primary-soft); border-left: 4px solid var(--kandaga-primary); border-radius: 8px; padding: 18px; margin-bottom: 24px; }
    </style>
    <?php include __DIR__ . '/../includes/module-head.php'; ?>
</head>
<body class="kandaga-module kandaga-special-page kandaga-disclaimer-page">
<?php include __DIR__ . '/../includes/navbar.php'; ?>
<?php kandagaPublicHeader('Matriks Lisensi Data', 'fa-file-contract', 'Batas lisensi untuk fakta, teks, citra, dan kode aplikasi KANDAGA.', '', 'Ketentuan Penggunaan'); ?>
<div class="container pb-5">
    <div class="wrapper-license kandaga-prose">
        <div class="notice">
            <p class="mb-0">KANDAGA membedakan lisensi kode aplikasi dengan hak atas data. Lisensi CC tidak pernah mengalihkan hak pihak ketiga atas teks katalog cetak maupun citra naskah. Matriks ini menjadi dasar kolom <strong>Sumber</strong>, <strong>Lisensi</strong>, dan <strong>Rights</strong> pada setiap ekspor satuan naskah.</p>
        </div>

        <h4><i class="fas fa-table me-2 text-primary"></i> Matriks Lisensi</h4>
        <div class="table-responsive">
            <table class="table table-bordered table-matrix">
                <thead><tr><th>Jenis Data</th><th>Lisensi / Status</th><th>Catatan</th></tr></thead>
                <tbody>
                <?php foreach (kandagaLicenseMatrix() as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['jenis'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        <td>
                            <?php if ($item['url'] !== ''): ?>
                                <a href="<?= htmlspecialchars($item['url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($item['lisensi'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
                            <?php else: ?>
                                <strong><?= htmlspecialchars($item['lisensi'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($item['catatan'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h4><i class="fas fa-quote-right me-2 text-primary"></i> Sitasi</h4>
        <p>Pengguna karya ilmiah dianjurkan melakukan sitasi ganda: menyebut KANDAGA Union Catalog sebagai katalog bersama digital dan menyebut sumber bibliografi primer yang tertera pada kartu deskripsi naskah. Kutipan teks dari katalog cetak tetap tunduk pada hak cipta sumbernya.</p>

        <p class="small text-muted mt-4 mb-0">Diperbarui: November 2026 · Versi aplikasi: <?= htmlspecialchars(kandagaVersion(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
<script src="<?= BASE_URL ?>/assets/js/jquery-3.6.0.min.js"></script>
<script src="<?= BASE_URL ?>/assets/bootstrap/js/bootstrap.bundle.min.js?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
