<?php
require_once __DIR__ . '/includes/request.php';
require_once __DIR__ . '/../includes/access-options.php';
kandagaAuthorize(true);

if (!function_exists('kandagaLaporanTableReady')) {
    function kandagaLaporanTableReady(mysqli $conn, string $table): bool
    {
        $stmt = $conn->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE table_schema = DATABASE() AND table_name = ?');
        $stmt->bind_param('s', $table);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_row()[0] > 0;
    }
}
if (!function_exists('kandagaLaporanOptions')) {
    function kandagaLaporanOptions(array $rows, string $valueKey, string $labelKey): string
    {
        $html = '';
        foreach ($rows as $row) {
            $html .= '<option value="' . htmlspecialchars((string) $row[$valueKey], ENT_QUOTES, 'UTF-8') . '">'
                . htmlspecialchars((string) $row[$labelKey], ENT_QUOTES, 'UTF-8') . '</option>';
        }
        return $html;
    }
}

$providerReady = kandagaLaporanTableReady($conn, 'tb_penyedia_arsip');
$bahasaReady = kandagaLaporanTableReady($conn, 'tb_bahasa') && kandagaLaporanTableReady($conn, 'naskah_bahasa');
$aksaraReady = kandagaLaporanTableReady($conn, 'tb_aksara') && kandagaLaporanTableReady($conn, 'naskah_aksara');
$alasReady = kandagaLaporanTableReady($conn, 'tb_alas_tulis') && kandagaLaporanTableReady($conn, 'naskah_alas_tulis');

$providerOptions = $providerReady
    ? kandagaLaporanOptions(
        $conn->query('SELECT id_penyedia_arsip, nama FROM tb_penyedia_arsip ORDER BY aktif DESC, urutan ASC, nama ASC')->fetch_all(MYSQLI_ASSOC),
        'id_penyedia_arsip',
        'nama'
    )
    : '';
$bahasaOptions = $bahasaReady ? kandagaLaporanOptions($conn->query('SELECT id_bahasa, nama_bahasa FROM tb_bahasa ORDER BY nama_bahasa')->fetch_all(MYSQLI_ASSOC), 'id_bahasa', 'nama_bahasa') : '';
$aksaraOptions = $aksaraReady ? kandagaLaporanOptions($conn->query('SELECT id_aksara, nama_aksara FROM tb_aksara ORDER BY nama_aksara')->fetch_all(MYSQLI_ASSOC), 'id_aksara', 'nama_aksara') : '';
$alasOptions = $alasReady ? kandagaLaporanOptions($conn->query('SELECT id_alas_tulis, nama_alas_tulis FROM tb_alas_tulis ORDER BY nama_alas_tulis')->fetch_all(MYSQLI_ASSOC), 'id_alas_tulis', 'nama_alas_tulis') : '';
$versi = htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8');
?>
<?php if (!defined('KANDAGA_ADMIN_SHELL')): ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Terpadu — KANDAGA</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css?v=<?= $versi ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/fontawesome/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/module-fonts.css?v=<?= $versi ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/admin/assets/css/admin-form.css?v=<?= $versi ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/admin/assets/css/admin-laporan.css?v=<?= $versi ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/admin/assets/css/admin-theme.css?v=<?= $versi ?>">
</head>
<body class="kandaga-module kandaga-admin-shell">
<div class="container-fluid admin-module-surface py-4">
<?php endif; ?>

<div id="laporanModule" data-endpoint="<?= BASE_URL ?>/admin/actions/laporan.php">
    <?php kandagaPageHeader(
        'Laporan Terpadu',
        'file-circle-check',
        'Analisis internal lintas naskah, lokasi koleksi, dan penyedia arsip. Tersedia tampilan tabel/kartu serta cetakan PDF.',
        '<button type="button" id="btnCetakLaporan" class="btn btn-primary shadow-sm"><i class="fa-solid fa-print me-2" aria-hidden="true"></i>Cetak / Simpan PDF</button>'
    ); ?>

    <div class="card laporan-filter mb-3">
        <form id="formLaporan" method="get" autocomplete="off">
            <input type="hidden" name="domain" value="naskah">
            <input type="hidden" name="view" value="tabel">
            <input type="hidden" name="halaman" value="1">
            <input type="hidden" name="print" value="0">

            <div class="d-flex flex-wrap align-items-center gap-2 mb-3 laporan-tabs" role="group" aria-label="Domain laporan">
                <button type="button" class="btn btn-outline-primary active" data-laporan-domain="naskah" aria-pressed="true"><i class="fa-solid fa-book me-1" aria-hidden="true"></i>Naskah</button>
                <button type="button" class="btn btn-outline-primary" data-laporan-domain="lokasi" aria-pressed="false"><i class="fa-solid fa-location-dot me-1" aria-hidden="true"></i>Lokasi & Koleksi</button>
                <button type="button" class="btn btn-outline-primary" data-laporan-domain="penyedia" aria-pressed="false"><i class="fa-solid fa-building-columns me-1" aria-hidden="true"></i>Penyedia Arsip</button>
                <span class="ms-auto small text-muted">Tampilan</span>
                <button type="button" class="btn btn-outline-secondary active btn-sm" data-laporan-view="tabel" aria-pressed="true"><i class="fa-solid fa-table me-1" aria-hidden="true"></i>Tabel</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-laporan-view="kartu" aria-pressed="false"><i class="fa-solid fa-grip me-1" aria-hidden="true"></i>Kartu</button>
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="laporanQ">Kata kunci</label>
                    <input type="text" id="laporanQ" name="q" class="form-control form-control-sm" placeholder="Judul, kode inventaris, nama tempat, penyedia…">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="laporanDari">Dari tanggal</label>
                    <input type="date" id="laporanDari" name="dari" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="laporanSampai">Sampai tanggal</label>
                    <input type="date" id="laporanSampai" name="sampai" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="laporanStatus">Status publikasi</label>
                    <select id="laporanStatus" name="status" class="form-select form-select-sm">
                        <option value="semua">Semua</option>
                        <option value="terbit">Terbit</option>
                        <option value="terbatas">Terbatas</option>
                        <option value="menunggu">Menunggu</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="laporanDigital">Akses digital</label>
                    <select id="laporanDigital" name="digital" class="form-select form-select-sm">
                        <option value="semua">Semua</option>
                        <option value="iiif">IIIF</option>
                        <option value="pdf">PDF</option>
                        <option value="keduanya">IIIF atau PDF</option>
                        <option value="tanpa">Tanpa keduanya</option>
                    </select>
                </div>
            </div>

            <div class="collapse mt-3" id="laporanLanjutan">
                <hr class="my-3">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-3">
                        <label class="form-label" for="laporanMode">Akses fisik</label>
                        <select id="laporanMode" name="mode" class="form-select form-select-sm">
                            <option value="semua">Semua</option>
                            <?php foreach (kandagaAccessModeOptions() as $nilai => $label): ?>
                            <option value="<?= htmlspecialchars($nilai, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label" for="laporanPenyedia">Penyedia arsip</label>
                        <select id="laporanPenyedia" name="penyedia" class="form-select form-select-sm" <?= $providerReady ? '' : 'disabled' ?>>
                            <option value="semua">Semua</option>
                            <?= $providerOptions ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="laporanNegara">Negara</label>
                        <input type="text" id="laporanNegara" name="negara" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="laporanProvinsi">Provinsi</label>
                        <input type="text" id="laporanProvinsi" name="provinsi" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="laporanKabupaten">Kabupaten/Kota</label>
                        <input type="text" id="laporanKabupaten" name="kabupaten" class="form-control form-control-sm">
                    </div>

                    <?php if ($bahasaReady): ?>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="laporanBahasa">Bahasa</label>
                        <select id="laporanBahasa" name="bahasa" class="form-select form-select-sm"><option value="semua">Semua</option><?= $bahasaOptions ?></select>
                    </div>
                    <?php endif; ?>
                    <?php if ($aksaraReady): ?>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="laporanAksara">Aksara</label>
                        <select id="laporanAksara" name="aksara" class="form-select form-select-sm"><option value="semua">Semua</option><?= $aksaraOptions ?></select>
                    </div>
                    <?php endif; ?>
                    <?php if ($alasReady): ?>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="laporanAlas">Alas tulis</label>
                        <select id="laporanAlas" name="alas" class="form-select form-select-sm"><option value="semua">Semua</option><?= $alasOptions ?></select>
                    </div>
                    <?php endif; ?>

                    <div class="col-12 col-md-3">
                        <label class="form-label" for="laporanPenginput">Penginput / penyunting</label>
                        <input type="text" id="laporanPenginput" name="penginput" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="laporanJenis">Jenis koleksi</label>
                        <select id="laporanJenis" name="jenis" class="form-select form-select-sm">
                            <option value="semua">Semua</option>
                            <option value="institusi">Institusi</option>
                            <option value="pribadi">Pribadi</option>
                            <option value="adat">Adat</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="laporanIzin">Izin alamat</label>
                        <select id="laporanIzin" name="izin" class="form-select form-select-sm">
                            <option value="semua">Semua</option>
                            <option value="tampil">Tampil</option>
                            <option value="sembunyi">Tersembunyi</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label" for="laporanAktif">Status aktif</label>
                        <select id="laporanAktif" name="aktif" class="form-select form-select-sm">
                            <option value="semua">Semua</option>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3 d-flex flex-wrap align-items-center gap-3 pt-2">
                        <div class="form-check form-check-inline mb-0">
                            <input class="form-check-input" type="checkbox" id="laporanSensitif" name="sensitif" value="1">
                            <label class="form-check-label small" for="laporanSensitif">Sensitif adat</label>
                        </div>
                        <div class="form-check form-check-inline mb-0">
                            <input class="form-check-input" type="checkbox" id="laporanPunyaId" name="punya_id" value="1">
                            <label class="form-check-label small" for="laporanPunyaId">Punya identifier</label>
                        </div>
                        <div class="form-check form-check-inline mb-0">
                            <input class="form-check-input" type="checkbox" id="laporanAdaNaskah" name="ada_naskah" value="1">
                            <label class="form-check-label small" for="laporanAdaNaskah">Ada naskah</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                <button type="submit" class="btn btn-primary btn-sm shadow-sm"><i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Terapkan Filter</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#laporanLanjutan" aria-expanded="false"><i class="fa-solid fa-sliders me-1" aria-hidden="true"></i>Filter lanjutan</button>
                <button type="button" id="btnResetLaporan" class="btn btn-link btn-sm text-decoration-none">Reset filter</button>
                <span class="ms-auto small text-muted"><i class="fa-solid fa-lock me-1" aria-hidden="true"></i>Laporan internal · maksimal 500 baris per cetakan</span>
            </div>
        </form>
    </div>

    <div id="laporanStatus" class="small text-muted mb-2" aria-live="polite"></div>
    <div id="laporanHasil" class="laporan-result">
        <div class="laporan-empty"><i class="fa-solid fa-spinner fa-spin fa-2x mb-2" aria-hidden="true"></i><p class="mb-0">Memuat laporan…</p></div>
    </div>
    <div id="laporanCetak" aria-hidden="true"></div>
</div>

<script src="<?= BASE_URL ?>/admin/assets/js/laporan.js?v=<?= $versi ?>"></script>
<?php if (!defined('KANDAGA_ADMIN_SHELL')): ?>
</div>
</body>
</html>
<?php endif; ?>
