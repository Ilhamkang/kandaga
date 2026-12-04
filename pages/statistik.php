<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/public-page-header.php';
/**
 * Halaman Statistik Katalog
 * Lokasi: /pages/statistik.php
 */
require_once __DIR__ . '/../config.php';

// Validasi BASE_URL
if (!defined('BASE_URL')) { define('BASE_URL', '/kandaga'); }

// Pastikan koneksi database tersedia
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/catalog-filters.php';
require_once __DIR__ . '/../includes/catalog-facets.php';

/**
 * Fungsi Pengumpul Data Statistik Dinamis Berbasis Tabel Relasi
 */
function getStatistikRelasional($conn, $tipe) {
    switch ($tipe) {
        case 'negara':
            $sql = "SELECT l.negara AS nama, COUNT(k.id) AS jumlah
                    FROM katalog k
                    JOIN tb_lokasi l ON k.id_lokasi = l.id_lokasi
                    WHERE l.negara != '' AND l.negara IS NOT NULL
                    GROUP BY l.negara
                    ORDER BY jumlah DESC";
            break;
        case 'id_lokasi':
            $sql = "SELECT l.nama_tempat AS nama, COUNT(k.id) AS jumlah
                    FROM katalog k
                    JOIN tb_lokasi l ON k.id_lokasi = l.id_lokasi
                    GROUP BY l.id_lokasi, l.nama_tempat
                    ORDER BY jumlah DESC";
            break;
        case 'aksara':
            $sql = "SELECT m.nama_aksara AS nama, COUNT(DISTINCT j.id_naskah) AS jumlah
                    FROM tb_aksara m
                    JOIN naskah_aksara j ON m.id_aksara = j.id_aksara
                    JOIN katalog kr ON kr.id = j.id_naskah GROUP BY m.id_aksara, m.nama_aksara
                    ORDER BY jumlah DESC";
            break;
        case 'bahasa':
            $sql = "SELECT m.nama_bahasa AS nama, COUNT(DISTINCT j.id_naskah) AS jumlah
                    FROM tb_bahasa m
                    JOIN naskah_bahasa j ON m.id_bahasa = j.id_bahasa
                    JOIN katalog kr ON kr.id = j.id_naskah GROUP BY m.id_bahasa, m.nama_bahasa
                    ORDER BY jumlah DESC";
            break;
        case 'alas_tulis':
            $sql = "SELECT m.nama_alas_tulis AS nama, COUNT(DISTINCT j.id_naskah) AS jumlah
                    FROM tb_alas_tulis m
                    JOIN naskah_alas_tulis j ON m.id_alas_tulis = j.id_alas_tulis
                    JOIN katalog kr ON kr.id = j.id_naskah GROUP BY m.id_alas_tulis, m.nama_alas_tulis
                    ORDER BY jumlah DESC";
            break;
        case 'view':
            $sql = "SELECT k.judul AS nama, COUNT(nv.id) AS jumlah
                    FROM naskah_views nv
                    JOIN katalog k ON nv.id_naskah = k.id
                    GROUP BY k.id, k.judul
                    ORDER BY jumlah DESC
                    LIMIT 10";
            break;
        default:
            return false;
    }
    return mysqli_query($conn, $sql);
}

if (isset($_GET['facet_counts'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $facet = is_string($_GET['facet'] ?? null) ? (string)$_GET['facet'] : '';
    $mode = (($_GET['mode'] ?? '') === 'all') ? 'all' : 'any';
    $rawIds = $_GET['ids'] ?? [];
    if (!is_array($rawIds)) $rawIds = explode(',', (string)$rawIds);
    try {
        $count = kandagaStatistikFacetCount($conn, $facet, $rawIds, $mode);
        echo json_encode(['ok' => true, 'count' => $count], JSON_UNESCAPED_UNICODE);
    } catch (InvalidArgumentException $error) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $error) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Hitungan tidak tersedia.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$daftar_statistik = [
    ['id' => 'Negara',    'judul' => 'Sebaran Negara',    'tipe' => 'negara',     'ikon' => 'fa-globe-asia'],
    ['id' => 'Lokasi',    'judul' => 'Tempat Penyimpan',  'tipe' => 'id_lokasi',  'ikon' => 'fa-university'],
    ['id' => 'Aksara',    'judul' => 'Rincian Aksara',    'tipe' => 'aksara',     'ikon' => 'fa-pen-fancy'],
    ['id' => 'Bahasa',    'judul' => 'Rincian Bahasa',    'tipe' => 'bahasa',     'ikon' => 'fa-language'],
    ['id' => 'Bahan',     'judul' => 'Bahan / Alas Tulis', 'tipe' => 'alas_tulis', 'ikon' => 'fa-scroll'],
    ['id' => 'View',      'judul' => 'Naskah Terpopuler',  'tipe' => 'view',       'ikon' => 'fa-eye'],
];

// Bibliographic relations are the explicit, auditable proxy for catalog and research status.
$bibliographyStats = kandagaBibliographyRelationStats($conn);
$bibTotal = $bibliographyStats['total'];
$bibLinkedPercent = $bibTotal ? round($bibliographyStats['linked'] / $bibTotal * 100, 1) : 0;
$bibPercent = static fn(int $jumlah): float => $bibTotal ? round($jumlah / $bibTotal * 100, 4) : 0;
$bibPctOnlyCatalog = $bibPercent($bibliographyStats['only_catalog']);
$bibPctBoth = $bibPercent($bibliographyStats['both']);
$bibPctOnlyResearch = $bibPercent($bibliographyStats['only_research']);
$bibPctNone = max(0, round(100 - $bibPctOnlyCatalog - $bibPctBoth - $bibPctOnlyResearch, 4));
$bibFacetPayload = [
    'counts' => [
        'any|any' => $bibTotal,
        'yes|any' => $bibliographyStats['catalogued'],
        'no|any' => max(0, $bibTotal - $bibliographyStats['catalogued']),
        'any|yes' => $bibliographyStats['researched'],
        'any|no' => max(0, $bibTotal - $bibliographyStats['researched']),
        'yes|yes' => $bibliographyStats['both'],
        'yes|no' => $bibliographyStats['only_catalog'],
        'no|yes' => $bibliographyStats['only_research'],
        'no|no' => $bibliographyStats['none'],
    ],
    'views' => [
        'any|any' => ['label' => 'naskah', 'note' => 'Seluruh naskah dalam basis data.'],
        'yes|any' => ['label' => 'naskah punya relasi katalog', 'note' => 'Termasuk naskah yang juga sudah diteliti.'],
        'no|any' => ['label' => 'naskah belum tercatat di katalog', 'note' => 'Belum memiliki relasi ke entri katalog.'],
        'any|yes' => ['label' => 'naskah sudah diteliti', 'note' => 'Termasuk naskah yang juga tercatat di katalog.'],
        'any|no' => ['label' => 'naskah belum diteliti', 'note' => 'Belum memiliki relasi referensi primer atau sekunder.'],
        'yes|yes' => ['label' => 'naskah katalog + penelitian', 'note' => 'Tercatat di katalog sekaligus sudah diteliti.'],
        'yes|no' => ['label' => 'naskah hanya katalog', 'note' => 'Tercatat di katalog, tetapi belum diteliti.'],
        'no|yes' => ['label' => 'naskah hanya penelitian', 'note' => 'Sudah diteliti, tetapi belum tercatat di katalog.'],
        'no|no' => ['label' => 'naskah belum terhubung', 'note' => 'Belum memiliki relasi katalog maupun penelitian.'],
    ],
];

$metadataFacets = [];
try {
    $metadataFacets = kandagaStatistikMetadataFacets($conn, $bibTotal);
} catch (Throwable $e) {
    // Legacy cards below still render from getStatistikRelasional().
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Statistik - KANDAGA</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" href="<?= BASE_URL; ?>/assets/bootstrap/css/bootstrap.min.css?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= BASE_URL; ?>/assets/fontawesome/css/all.min.css">
    <script src="<?= BASE_URL; ?>/assets/js/chart.js"></script>

    <style>
        body { background-color: var(--kandaga-surface); color: var(--kandaga-text); font-family: var(--kandaga-font-ui); }
        .stat-card { border: none; border-radius: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); background: white; overflow: hidden; height: 100%; position: relative; }
        .stat-card-header { background: #1e293b; color: white; padding: 1.2rem; display: flex; align-items: center; justify-content: space-between; }
        .stat-card-header-left { display: flex; align-items: center; gap: 10px; }
        .stat-card-header i.main-icon { color: var(--kandaga-primary-bright, #14b8a6); }
        .btn-zoom-stat { background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); color: #fff; padding: 4px 10px; border-radius: 8px; font-size: 0.8rem; transition: all 0.2s ease; cursor: pointer; }
        .btn-zoom-stat:hover { background: var(--kandaga-primary, #0f766e); color: white; border-color: var(--kandaga-primary, #0f766e); transform: scale(1.05); }
        .stat-card .nav-tabs { padding: 8px 15px 0 15px; background: #f1f5f9; border-bottom: 1px solid #e2e8f0; }
        .stat-card .nav-link { border: none; color: #64748b; font-size: 0.85rem; font-weight: 600; padding: 8px 16px; border-radius: 8px 8px 0 0; }
        .stat-card .nav-link.active { background: white; color: var(--kandaga-primary, #0f766e); border: none; }
        .chart-container { padding: 20px; position: relative; height: 260px; }
        .table-container { max-height: 312px; overflow-y: auto; }
        .table thead th { position: sticky; top: 0; background: #f8fafc; font-size: 0.7rem; text-transform: uppercase; color: #64748b; padding: 12px 15px; z-index: 10; }
        .badge-count { background: var(--kandaga-primary-soft, #ccfbf1); color: var(--kandaga-primary-strong, #115e59); font-weight: 700; padding: 4px 10px; border-radius: 8px; font-size: 0.8rem; }
        .modal-chart-container { position: relative; height: 420px; width: 100%; padding: 10px; }
        .modal-table-container { max-height: 420px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 12px; }
        .traffic-stat-row{align-items:stretch}.traffic-stat-row>[class*="col-"]{display:flex}.traffic-stat-row .public-top-searches,.traffic-stat-row .popular-manuscripts{min-height:360px;height:100%;width:100%;display:flex;flex-direction:column}.traffic-stat-row .public-top-searches .table-responsive,.traffic-stat-row .popular-manuscripts .table-responsive{flex:1;overflow:auto}
        .bib-relation-card{border:1px solid #e2e8f0;border-radius:20px;background:#fff;box-shadow:0 8px 24px rgba(15,23,42,.06);padding:1.35rem}
        .bib-relation-head{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem}
        .bib-relation-title{display:flex;align-items:flex-start;gap:.75rem;min-width:0}
        .bib-relation-title>i{display:grid;place-items:center;width:2.35rem;height:2.35rem;border-radius:12px;background:var(--kandaga-primary-soft, #ccfbf1);color:var(--kandaga-primary-strong, #115e59);flex:0 0 2.35rem}
        .bib-relation-title h3{font-size:1.08rem;line-height:1.35;margin-bottom:.25rem}
        .bib-relation-note{color:#64748b;font-size:.78rem;line-height:1.5}
        .bib-relation-total{font-size:2rem;font-weight:800;line-height:1;color:#0f172a}
        .bib-relation-total small{display:block;margin-top:.35rem;font-size:.72rem;font-weight:600;color:#64748b}
        .bib-relation-progress{display:flex;overflow:hidden;height:14px;margin:1.1rem 0 .8rem;background:#e2e8f0;border-radius:999px}
        .bib-relation-progress span{display:block;height:100%}
        .bib-segment-only-catalog{background:#0f766e}.bib-segment-both{background:#14b8a6}.bib-segment-only-research{background:#5eead4}.bib-segment-none{background:#cbd5e1}
        .bib-relation-legend{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem .9rem;color:#475569;font-size:.8rem}
        .bib-relation-legend span{display:inline-flex;align-items:center;gap:.4rem;min-width:0}
        .bib-relation-legend i{width:.65rem;height:.65rem;border-radius:50%;display:inline-block;flex:0 0 .65rem}
        .bib-relation-legend strong{margin-left:.1rem;color:#0f172a}
        .bib-dot-only-catalog{background:#0f766e}.bib-dot-both{background:#14b8a6}.bib-dot-only-research{background:#5eead4}.bib-dot-none{background:#cbd5e1}
        .bib-relation-detail{border:1px solid #cbd5e1;color:var(--kandaga-primary, #0f766e);background:#fff;border-radius:9px;font-size:.78rem;font-weight:700;white-space:nowrap}
        .bib-relation-detail:hover,.bib-relation-detail:focus{background:var(--kandaga-primary-soft, #ccfbf1);color:var(--kandaga-primary-strong, #115e59);border-color:var(--kandaga-primary, #0f766e)}
        .bib-relation-actions{display:flex;flex-wrap:wrap;gap:.45rem;margin-top:1rem}
        .bib-filter-chip{border:1px solid #cbd5e1;background:#fff;color:#334155;border-radius:999px;font-size:.76rem;font-weight:700;padding:.38rem .7rem;line-height:1.2}
        .bib-filter-chip strong{color:var(--kandaga-primary-strong, #115e59);margin-left:.2rem}
        .bib-filter-chip:hover,.bib-filter-chip:focus{background:var(--kandaga-primary-soft, #ccfbf1);border-color:var(--kandaga-primary, #0f766e);color:var(--kandaga-primary-strong, #115e59)}
        .bib-filter-chip.is-active{background:var(--kandaga-primary, #0f766e);border-color:var(--kandaga-primary, #0f766e);color:#fff}
        .bib-filter-chip.is-active strong{color:#fff}
        .bib-filter-result{border:1px solid #dbe5ef;border-radius:16px;background:#f8fafc;padding:1rem 1.1rem;margin-bottom:1rem}
        .bib-filter-result-count{font-size:2rem;line-height:1;font-weight:800;color:#0f172a}
        .bib-filter-result-label{display:block;margin-top:.3rem;font-size:.82rem;font-weight:700;color:#475569}
        .bib-filter-result-note{margin:.55rem 0 0;color:#64748b;font-size:.78rem;line-height:1.5}
        .bib-filter-facets{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem;margin:1rem 0}
        .bib-facet{border:1px solid #e2e8f0;border-radius:14px;padding:.9rem}
        .bib-facet-title{font-size:.78rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#475569;margin-bottom:.55rem}
        .bib-facet .btn{font-size:.75rem;font-weight:700}
        .bib-filter-presets{display:flex;flex-wrap:wrap;gap:.4rem;margin-bottom:1rem}
        .bib-relation-matrix{border:1px solid #e2e8f0;border-radius:14px;overflow:hidden}
        .bib-relation-matrix th{font-size:.68rem;text-transform:uppercase;color:#64748b;background:#f8fafc}
        .bib-relation-matrix td,.bib-relation-matrix th{padding:.55rem .75rem}
        .bib-relation-matrix td:last-child,.bib-relation-matrix th:last-child{text-align:right}
        @media (max-width:575.98px){.bib-relation-card{padding:1rem}.bib-relation-head{gap:.65rem}.bib-relation-title h3{font-size:.95rem}.bib-relation-detail{padding:.35rem .55rem}.bib-relation-total{font-size:1.65rem}.bib-relation-legend{grid-template-columns:1fr}.bib-filter-facets{grid-template-columns:1fr}}
        .metadata-row-trigger{border:0;background:transparent;padding:0;color:inherit;font:inherit;text-align:left}
        .metadata-row-trigger:hover,.metadata-row-trigger:focus-visible{color:var(--kandaga-primary,#0f766e);text-decoration:underline}
        .metadata-row-trigger i{font-size:.62rem;opacity:.55}
        .metadata-table-row{cursor:pointer}.metadata-table-row:hover{background:#f8fafc}
        .meta-summary-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem}
        .meta-summary-item{border:1px solid #e2e8f0;background:#fff;border-radius:14px;padding:.8rem .9rem}
        .meta-summary-item span{display:block;font-size:.7rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.03em}
        .meta-summary-item strong{display:block;margin-top:.25rem;font-size:1.35rem;color:#0f172a}
        .meta-chart-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:1rem;height:100%}
        .meta-chart-card h6{font-size:.78rem;font-weight:800;color:#334155;text-transform:uppercase;letter-spacing:.03em}
        .meta-chart-box{position:relative;height:300px}
        .meta-multi-result{border:1px solid #dbe5ef;border-radius:16px;background:#f8fafc;padding:1rem 1.1rem}
        .meta-multi-count{font-size:2.25rem;font-weight:800;line-height:1;color:#0f172a}
        .meta-multi-label{display:block;margin-top:.3rem;font-size:.85rem;font-weight:700;color:#475569}
        .meta-multi-note{margin:.5rem 0 0;font-size:.78rem;color:#64748b}
        .meta-mode-row{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.6rem;margin:1rem 0 .75rem}
        .meta-chip-list{display:flex;flex-wrap:wrap;gap:.45rem}
        .meta-chip{border:1px solid #cbd5e1;background:#fff;color:#334155;border-radius:999px;padding:.4rem .75rem;font-size:.76rem;font-weight:700}
        .meta-chip span{color:#64748b;margin-left:.25rem}
        .meta-chip.is-active{background:var(--kandaga-primary,#0f766e);border-color:var(--kandaga-primary,#0f766e);color:#fff}
        .meta-chip.is-active span{color:#d1fae5}
        .meta-pair-link{border:0;background:transparent;padding:0;color:var(--kandaga-primary,#0f766e);font-weight:700;text-align:left}
        .meta-pair-link:hover{text-decoration:underline}
        @media (max-width:767.98px){.meta-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.meta-chart-box{height:260px}}
    </style>
<?php include __DIR__ . '/../includes/module-head.php'; ?>
</head>

<body class="kandaga-module kandaga-special-page kandaga-statistics-page">
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<?php kandagaPublicHeader('Statistik KANDAGA', 'fa-chart-pie', 'Data internal katalog, relasi bibliografi, dan pemanfaatan katalog.'); ?>

<div class="container pb-5">
    <p class="small text-muted mb-2"><i class="fas fa-clock me-1"></i> Pembaruan katalog terakhir: <strong><?= $bibliographyStats['updated_at'] ? htmlspecialchars(date('d-m-Y H:i', strtotime($bibliographyStats['updated_at'])), ENT_QUOTES, 'UTF-8') : 'Belum tersedia' ?></strong></p>
    <div class="bib-relation-card mb-4">
        <div class="bib-relation-head">
            <div class="bib-relation-title">
                <i class="fas fa-book-bookmark" aria-hidden="true"></i>
                <div><h3 class="fw-bold">Status relasi naskah dengan bibliografi</h3><p class="bib-relation-note mb-0">Katalog dan penelitian dihitung dalam satu total naskah unik.</p></div>
            </div>
            <button type="button" class="btn bib-relation-detail" data-bib-filter data-catalog="any" data-research="any"><i class="fas fa-sliders-h me-1" aria-hidden="true"></i>Rincian &amp; filter</button>
        </div>
        <div class="d-flex align-items-end justify-content-between mt-3">
            <div class="bib-relation-total"><?= number_format($bibliographyStats['linked']) ?><small>Naskah terhubung dari <?= number_format($bibTotal) ?></small></div>
            <span class="badge-count"><?= number_format($bibLinkedPercent, 1) ?>% terhubung</span>
        </div>
        <div class="bib-relation-progress" role="img" aria-label="<?= number_format($bibliographyStats['only_catalog']) ?> naskah hanya katalog, <?= number_format($bibliographyStats['both']) ?> katalog dan penelitian, <?= number_format($bibliographyStats['only_research']) ?> hanya penelitian, dan <?= number_format($bibliographyStats['none']) ?> belum terhubung">
            <span class="bib-segment-only-catalog" style="width: <?= htmlspecialchars(number_format($bibPctOnlyCatalog, 4, '.', ''), ENT_QUOTES, 'UTF-8') ?>%"></span>
            <span class="bib-segment-both" style="width: <?= htmlspecialchars(number_format($bibPctBoth, 4, '.', ''), ENT_QUOTES, 'UTF-8') ?>%"></span>
            <span class="bib-segment-only-research" style="width: <?= htmlspecialchars(number_format($bibPctOnlyResearch, 4, '.', ''), ENT_QUOTES, 'UTF-8') ?>%"></span>
            <span class="bib-segment-none" style="width: <?= htmlspecialchars(number_format($bibPctNone, 4, '.', ''), ENT_QUOTES, 'UTF-8') ?>%"></span>
        </div>
        <div class="bib-relation-legend">
            <span><i class="bib-dot-only-catalog" aria-hidden="true"></i>Hanya katalog <strong><?= number_format($bibliographyStats['only_catalog']) ?></strong></span>
            <span><i class="bib-dot-both" aria-hidden="true"></i>Katalog + penelitian <strong><?= number_format($bibliographyStats['both']) ?></strong></span>
            <span><i class="bib-dot-only-research" aria-hidden="true"></i>Hanya penelitian <strong><?= number_format($bibliographyStats['only_research']) ?></strong></span>
            <span><i class="bib-dot-none" aria-hidden="true"></i>Belum terhubung <strong><?= number_format($bibliographyStats['none']) ?></strong></span>
        </div>
        <p class="bib-relation-note mt-3 mb-0"><?= number_format($bibliographyStats['both']) ?> naskah memiliki kedua relasi; <?= number_format($bibliographyStats['catalogued']) ?> + <?= number_format($bibliographyStats['researched']) ?> &minus; <?= number_format($bibliographyStats['both']) ?> = <?= number_format($bibliographyStats['linked']) ?> naskah unik. Naskah dengan beberapa katalog atau beberapa penelitian tetap dihitung satu kali.</p>
        <div class="bib-relation-actions" aria-label="Filter cepat relasi bibliografi">
            <button type="button" class="bib-filter-chip" data-bib-filter data-catalog="any" data-research="any">Semua <strong><?= number_format($bibTotal) ?></strong></button>
            <button type="button" class="bib-filter-chip" data-bib-filter data-catalog="yes" data-research="no">Hanya katalog <strong><?= number_format($bibliographyStats['only_catalog']) ?></strong></button>
            <button type="button" class="bib-filter-chip" data-bib-filter data-catalog="yes" data-research="yes">Keduanya <strong><?= number_format($bibliographyStats['both']) ?></strong></button>
            <button type="button" class="bib-filter-chip" data-bib-filter data-catalog="no" data-research="yes">Hanya penelitian <strong><?= number_format($bibliographyStats['only_research']) ?></strong></button>
            <button type="button" class="bib-filter-chip" data-bib-filter data-catalog="no" data-research="no">Belum terhubung <strong><?= number_format($bibliographyStats['none']) ?></strong></button>
        </div>
    </div>
    <?php foreach (['catalog' => array_filter($daftar_statistik, fn($item) => $item['tipe'] !== 'view'), 'traffic' => array_filter($daftar_statistik, fn($item) => $item['tipe'] === 'view')] as $cluster => $clusterItems): ?>
    <?php if ($cluster === 'catalog'): ?><h3 class="fw-bold">Data internal katalog</h3><p class="text-muted">Sebaran metadata naskah. Naskah dengan beberapa bahasa, aksara, atau alas tulis dapat dihitung pada beberapa kategori.</p><?php else: ?><h3 class="fw-bold">Pemanfaatan katalog</h3><p class="text-muted">Naskah dan kata kunci yang paling sering digunakan pembaca.</p><?php endif; ?>
    <div class="row <?= $cluster === 'traffic' ? 'traffic-stat-row' : '' ?>">
        <?php if($cluster==='traffic'){echo '<div class="col-lg-6 mb-4">';include __DIR__.'/../includes/popular-manuscripts.php';echo '</div><div class="col-lg-6 mb-4">';include __DIR__.'/../includes/top-searches.php';echo '</div>';$clusterItems=[];} ?>
        <?php foreach ($clusterItems as $item): ?>
            <?php
                $labels = [];
                $values = [];
                $table_rows_html = '';
                $isMetadata = isset($metadataFacets[$item['tipe']]);
                $meta = $isMetadata ? $metadataFacets[$item['tipe']] : null;
                $facetPayloadJson = '';

                if ($isMetadata) {
                    foreach ($meta['categories'] as $data) {
                        $nama_item = $data['nama'] !== '' ? $data['nama'] : 'Tidak Terdefinisi';
                        $labels[] = $nama_item;
                        $values[] = (int)$data['jumlah'];
                        $table_rows_html .= '<tr class="metadata-table-row">'
                            . '<td class="ps-4 py-2 small fw-bold">'
                            . '<button type="button" class="metadata-row-trigger" data-id="' . (int)$data['id'] . '" aria-label="Lihat irisan ' . htmlspecialchars($nama_item, ENT_QUOTES, 'UTF-8') . '">'
                            . htmlspecialchars($nama_item, ENT_QUOTES, 'UTF-8') . ' <i class="fas fa-chevron-right ms-1" aria-hidden="true"></i>'
                            . '</button></td>'
                            . '<td class="text-end pe-3 py-2"><span class="badge-count">' . number_format((int)$data['jumlah']) . '</span>'
                            . '<div class="small text-muted">' . number_format((float)$data['pct'], 1) . '%</div></td>'
                            . '<td class="text-end pe-4 py-2 small text-muted" title="Naskah dengan lebih dari satu ' . htmlspecialchars(strtolower($meta['label']), ENT_QUOTES, 'UTF-8') . '">' . number_format((int)$data['multi']) . '</td>'
                            . '</tr>';
                    }
                    $facetPayload = [
                        'facet' => $meta['key'],
                        'label' => $meta['label'],
                        'icon' => $item['ikon'],
                        'searchParam' => $meta['search_param'],
                        'summary' => $meta['summary'],
                        'composition' => $meta['composition'],
                        'categories' => $meta['categories'],
                        'pairs' => $meta['pairs'],
                        'cross' => $meta['cross'],
                        'crossLeft' => $meta['cross_left'],
                        'crossRight' => $meta['cross_right'],
                    ];
                    $facetPayloadJson = htmlspecialchars(json_encode($facetPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
                } else {
                    $res = getStatistikRelasional($conn, $item['tipe']);
                    if ($res && mysqli_num_rows($res) > 0) {
                        while ($data = mysqli_fetch_assoc($res)) {
                            $nama_item = !empty($data['nama']) ? $data['nama'] : 'Tidak Terdefinisi';
                            $labels[] = $nama_item;
                            $values[] = (int)$data['jumlah'];

                            $table_rows_html .= '<tr>
                                <td class="ps-4 py-2 small fw-bold">'.htmlspecialchars($nama_item).'</td>
                                <td class="text-end pe-4 py-2"><span class="badge-count">'.number_format($data['jumlah']).'</span></td>
                            </tr>';
                        }
                    } else {
                        $table_rows_html = '<tr><td colspan="2" class="text-center text-muted small py-4">Data tidak ditemukan</td></tr>';
                    }
                }

                $chartLabels = $isMetadata ? $meta['composition']['labels'] : $labels;
                $chartValues = $isMetadata ? $meta['composition']['values'] : $values;
            ?>

            <div class="col-lg-6 col-md-12 mb-4">
                <div class="stat-card shadow-sm">
                    <div class="stat-card-header">
                        <div class="stat-card-header-left">
                            <i id="html-icon-<?= $item['id'] ?>" class="fas <?= $item['ikon'] ?> main-icon"></i>
                            <h6 class="mb-0 fw-bold d-inline-block"><?= $item['judul'] ?></h6>
                        </div>
                        <?php if ($isMetadata): ?>
                        <button type="button" class="btn-zoom-stat metadata-zoom-trigger"
                                data-judul="<?= htmlspecialchars($item['judul']) ?>"
                                data-facet-payload="<?= $facetPayloadJson ?>">
                            <i class="fas fa-expand-alt me-1"></i> Perbesar
                        </button>
                        <?php else: ?>
                        <button type="button" class="btn-zoom-stat visual-zoom-trigger"
                                data-judul="<?= htmlspecialchars($item['judul']) ?>"
                                data-ikon="html-icon-<?= $item['id'] ?>"
                                data-labels='<?= htmlspecialchars(json_encode($labels), ENT_QUOTES, 'UTF-8') ?>'
                                data-values='<?= json_encode($values) ?>'>
                            <i class="fas fa-expand-alt me-1"></i> Perbesar
                        </button>
                        <?php endif; ?>
                    </div>

                    <ul class="nav nav-tabs" id="tab<?= $item['id'] ?>" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="pie-tab-<?= $item['id'] ?>" data-bs-toggle="tab" href="#pie-panel-<?= $item['id'] ?>" role="tab"><i class="fas fa-chart-pie me-1"></i> <?= $isMetadata ? 'Komposisi' : 'Pie' ?></a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="bar-tab-<?= $item['id'] ?>" data-bs-toggle="tab" href="#bar-panel-<?= $item['id'] ?>" role="tab"><i class="fas fa-chart-bar me-1"></i> Batang</a>
                        </li>
                    </ul>

                    <div class="row no-gutters">
                        <div class="col-md-6 border-right">
                            <div class="tab-content">
                                <div class="tab-pane fade show active" id="pie-panel-<?= $item['id'] ?>" role="tabpanel">
                                    <div class="chart-container">
                                        <canvas id="pie<?= $item['id'] ?>"></canvas>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="bar-panel-<?= $item['id'] ?>" role="tabpanel">
                                    <div class="chart-container">
                                        <canvas id="bar<?= $item['id'] ?>"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="table-container">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-4">Item</th>
                                            <th class="text-end pe-3"><?= $item['tipe'] === 'view' ? 'Kunjungan' : 'Naskah' ?></th>
                                            <?php if ($isMetadata): ?><th class="text-end pe-4" title="Naskah dengan lebih dari satu <?= htmlspecialchars(strtolower($meta['label']), ENT_QUOTES, 'UTF-8') ?>">Multi</th><?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody id="table-body-src-<?= $item['id'] ?>">
                                        <?= $table_rows_html ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    var chartLabels = <?= json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    var chartValues = <?= json_encode($chartValues) ?>;
                    var categoryLabels = <?= json_encode($labels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                    var categoryValues = <?= json_encode($values) ?>;
                    var isMetadata = <?= $isMetadata ? 'true' : 'false' ?>;
                    var totalNaskah = <?= (int)$bibTotal ?>;
                    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
                    var colorPalette = ['#0f766e', '#0d9488', '#14b8a6', '#5eead4', '#99f6e4', '#1e293b', '#334155', '#475569', '#64748b', '#94a3b8', '#059669', '#10b981', '#34d399', '#6ee7b7', '#a7f3d0'];
                    var compositionColors = ['#0f766e', '#0d9488', '#14b8a6', '#cbd5e1'];
                    var percentage = function(value) { return totalNaskah > 0 ? (value / totalNaskah * 100).toFixed(1) : '0.0'; };
                    var percentageValue = function(value) { return totalNaskah > 0 ? value / totalNaskah * 100 : 0; };
                    var categoryData = isMetadata ? categoryValues.map(percentageValue) : categoryValues;

                    var ctxPie = document.getElementById('pie<?= $item['id'] ?>');
                    if (ctxPie) {
                        new Chart(ctxPie, {
                            type: isMetadata ? 'doughnut' : 'pie',
                            data: {
                                labels: chartLabels,
                                datasets: [{ data: chartValues, backgroundColor: isMetadata ? compositionColors : colorPalette, borderWidth: 2, borderColor: '#ffffff' }]
                            },
                            options: {
                                responsive: true, maintainAspectRatio: false,
                                cutout: isMetadata ? '58%' : undefined,
                                plugins: {
                                    legend: { display: isMetadata, position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, font: { size: 10 } } },
                                    tooltip: { callbacks: { label: function(context) {
                                        var value = Number(context.raw || 0);
                                        return context.label + ': ' + value.toLocaleString('en-US') + (isMetadata ? ' (' + percentage(value) + '%)' : '');
                                    } } }
                                }
                            }
                        });
                    }

                    var ctxBar = document.getElementById('bar<?= $item['id'] ?>');
                    if (ctxBar) {
                        new Chart(ctxBar, {
                            type: 'bar',
                            data: {
                                labels: categoryLabels,
                                datasets: [{ data: categoryData, backgroundColor: colorPalette, borderWidth: 0, borderRadius: 4 }]
                            },
                            options: {
                                indexAxis: 'y',
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    x: isMetadata
                                        ? { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { size: 10 }, callback: function(value) { return value + '%'; } } }
                                        : { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { precision: 0, font: { size: 10 } } },
                                    y: { grid: { display: false }, ticks: { font: { size: 10, weight: 'bold' }, callback: function(value) { var label = this.getLabelForValue(value); return label.length > 15 ? label.substring(0, 15) + '...' : label; } } }
                                },
                                plugins: { legend: { display: false }, tooltip: { callbacks: { label: function(context) {
                                    if (isMetadata) {
                                        var count = Number(categoryValues[context.dataIndex] || 0);
                                        return percentage(count) + '% (' + count.toLocaleString('en-US') + ' naskah)';
                                    }
                                    return Number(context.raw || 0).toLocaleString('en-US');
                                } } } }
                            }
                        });
                    }
                });
            </script>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
</div>

<div class="modal fade" id="bibliographyRelationModal" tabindex="-1" role="dialog" aria-labelledby="bibliographyRelationTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px;overflow:hidden;">
            <div class="modal-header bg-primary">
                <h5 class="modal-title fw-bold" id="bibliographyRelationTitle"><i class="fas fa-book-bookmark me-2" aria-hidden="true"></i>Rincian relasi bibliografi</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">Satu naskah dapat tercatat di katalog sekaligus diteliti. Karena itu, angka gabungan dihitung dari naskah unik, bukan penjumlahan kategori.</p>
                <div class="bib-filter-result" aria-live="polite">
                    <div class="bib-filter-result-count" id="bibFilterCount"><?= number_format($bibTotal) ?></div>
                    <span class="bib-filter-result-label" id="bibFilterLabel">naskah</span>
                    <p class="bib-filter-result-note" id="bibFilterNote">Seluruh naskah dalam basis data.</p>
                </div>
                <div class="bib-filter-presets" aria-label="Preset filter relasi bibliografi">
                    <button type="button" class="bib-filter-chip is-active" data-bib-preset data-catalog="any" data-research="any">Semua <strong><?= number_format($bibTotal) ?></strong></button>
                    <button type="button" class="bib-filter-chip" data-bib-preset data-catalog="yes" data-research="any">Katalog <strong><?= number_format($bibliographyStats['catalogued']) ?></strong></button>
                    <button type="button" class="bib-filter-chip" data-bib-preset data-catalog="any" data-research="yes">Penelitian <strong><?= number_format($bibliographyStats['researched']) ?></strong></button>
                    <button type="button" class="bib-filter-chip" data-bib-preset data-catalog="yes" data-research="no">Hanya katalog <strong><?= number_format($bibliographyStats['only_catalog']) ?></strong></button>
                    <button type="button" class="bib-filter-chip" data-bib-preset data-catalog="yes" data-research="yes">Keduanya <strong><?= number_format($bibliographyStats['both']) ?></strong></button>
                    <button type="button" class="bib-filter-chip" data-bib-preset data-catalog="no" data-research="yes">Hanya penelitian <strong><?= number_format($bibliographyStats['only_research']) ?></strong></button>
                    <button type="button" class="bib-filter-chip" data-bib-preset data-catalog="no" data-research="no">Belum terhubung <strong><?= number_format($bibliographyStats['none']) ?></strong></button>
                </div>
                <div class="bib-filter-facets">
                    <div class="bib-facet">
                        <div class="bib-facet-title" id="bibCatalogFacetTitle">Katalog</div>
                        <div class="btn-group w-100" role="group" aria-labelledby="bibCatalogFacetTitle">
                            <input type="radio" class="btn-check" name="bibCatalog" id="bibCatalogAny" value="any" checked>
                            <label class="btn btn-outline-primary flex-fill" for="bibCatalogAny">Semua</label>
                            <input type="radio" class="btn-check" name="bibCatalog" id="bibCatalogYes" value="yes">
                            <label class="btn btn-outline-primary flex-fill" for="bibCatalogYes">Ya</label>
                            <input type="radio" class="btn-check" name="bibCatalog" id="bibCatalogNo" value="no">
                            <label class="btn btn-outline-primary flex-fill" for="bibCatalogNo">Tidak</label>
                        </div>
                        <div class="small text-muted mt-2"><?= number_format($bibliographyStats['catalogued']) ?> naskah memiliki relasi katalog.</div>
                    </div>
                    <div class="bib-facet">
                        <div class="bib-facet-title" id="bibResearchFacetTitle">Penelitian</div>
                        <div class="btn-group w-100" role="group" aria-labelledby="bibResearchFacetTitle">
                            <input type="radio" class="btn-check" name="bibResearch" id="bibResearchAny" value="any" checked>
                            <label class="btn btn-outline-primary flex-fill" for="bibResearchAny">Semua</label>
                            <input type="radio" class="btn-check" name="bibResearch" id="bibResearchYes" value="yes">
                            <label class="btn btn-outline-primary flex-fill" for="bibResearchYes">Ya</label>
                            <input type="radio" class="btn-check" name="bibResearch" id="bibResearchNo" value="no">
                            <label class="btn btn-outline-primary flex-fill" for="bibResearchNo">Tidak</label>
                        </div>
                        <div class="small text-muted mt-2"><?= number_format($bibliographyStats['researched']) ?> naskah memiliki relasi penelitian.</div>
                    </div>
                </div>
                <div class="bib-relation-matrix">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr><th>Kombinasi relasi</th><th>Naskah</th></tr>
                        </thead>
                        <tbody>
                            <tr><td>Hanya katalog</td><td><?= number_format($bibliographyStats['only_catalog']) ?></td></tr>
                            <tr><td>Katalog + penelitian</td><td><?= number_format($bibliographyStats['both']) ?></td></tr>
                            <tr><td>Hanya penelitian</td><td><?= number_format($bibliographyStats['only_research']) ?></td></tr>
                            <tr><td>Belum terhubung</td><td><?= number_format($bibliographyStats['none']) ?></td></tr>
                            <tr class="table-light fw-bold"><td>Total naskah</td><td><?= number_format($bibTotal) ?></td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="small text-muted mt-3 mb-0"><i class="fas fa-info-circle me-1" aria-hidden="true"></i><?= number_format($bibliographyStats['both']) ?> naskah berada di kedua kategori; <?= number_format($bibliographyStats['catalogued']) ?> + <?= number_format($bibliographyStats['researched']) ?> &minus; <?= number_format($bibliographyStats['both']) ?> = <?= number_format($bibliographyStats['linked']) ?>. Terakhir diperbarui: <?= $bibliographyStats['updated_at'] ? htmlspecialchars(date('d-m-Y H:i', strtotime($bibliographyStats['updated_at'])), ENT_QUOTES, 'UTF-8') : 'Belum tersedia' ?></p>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="metadataFacetModal" tabindex="-1" role="dialog" aria-labelledby="metadataFacetTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px;overflow:hidden;">
            <div class="modal-header bg-primary">
                <h5 class="modal-title fw-bold" id="metadataFacetTitle">Rincian metadata</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body bg-light p-3 p-md-4">
                <ul class="nav nav-pills mb-3 justify-content-center flex-wrap gap-1" id="metadataFacetTabs" role="tablist">
                    <li class="nav-item"><a class="nav-link active" id="metaTabSebaran" data-bs-toggle="pill" href="#metaPanelSebaran" role="tab">Sebaran</a></li>
                    <li class="nav-item"><a class="nav-link" id="metaTabMulti" data-bs-toggle="pill" href="#metaPanelMulti" role="tab">Multi-kategori</a></li>
                    <li class="nav-item"><a class="nav-link" id="metaTabCross" data-bs-toggle="pill" href="#metaPanelCross" role="tab">Silang facet</a></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="metaPanelSebaran" role="tabpanel" aria-labelledby="metaTabSebaran">
                        <div class="meta-summary-grid mb-3">
                            <div class="meta-summary-item"><span>Naskah berelasi</span><strong id="metaSummaryLinked">0</strong></div>
                            <div class="meta-summary-item"><span>Multi-kategori</span><strong id="metaSummaryMulti">0</strong></div>
                            <div class="meta-summary-item"><span>Tunggal kategori</span><strong id="metaSummarySingle">0</strong></div>
                            <div class="meta-summary-item"><span>Belum terisi</span><strong id="metaSummaryMissing">0</strong></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-lg-5">
                                <div class="meta-chart-card">
                                    <h6 class="mb-2">Komposisi naskah</h6>
                                    <div class="meta-chart-box"><canvas id="metaCompositionChart" role="img" aria-label="Komposisi jumlah kategori per naskah"></canvas></div>
                                </div>
                            </div>
                            <div class="col-lg-7">
                                <div class="meta-chart-card">
                                    <h6 class="mb-2">Cakupan kategori</h6>
                                    <div class="meta-chart-box"><canvas id="metaCategoryChart" role="img" aria-label="Jumlah naskah per kategori"></canvas></div>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive mt-3">
                            <table class="table table-hover table-sm align-middle mb-0 bg-white">
                                <thead class="table-light"><tr><th>Kategori</th><th class="text-end">Naskah</th><th class="text-end">Multi</th><th class="text-end">Cakupan</th></tr></thead>
                                <tbody id="metaCategoryTable"></tbody>
                            </table>
                        </div>
                        <p class="small text-muted mt-3 mb-0">Persentase dihitung dari total naskah unik. Kategori tidak saling eksklusif; satu naskah dapat masuk lebih dari satu kategori.</p>
                    </div>
                    <div class="tab-pane fade" id="metaPanelMulti" role="tabpanel" aria-labelledby="metaTabMulti">
                        <div class="meta-multi-result" aria-live="polite">
                            <div class="meta-multi-count" id="metaMultiCount">0</div>
                            <span class="meta-multi-label" id="metaMultiLabel">naskah</span>
                            <p class="meta-multi-note" id="metaMultiNote">Pilih kategori untuk melihat jumlah naskah yang memuatnya.</p>
                            <a class="btn btn-sm btn-outline-primary mt-2" id="metaMultiSearch" href="#" hidden><i class="fas fa-magnifying-glass me-1" aria-hidden="true"></i>Buka di pencarian</a>
                        </div>
                        <div class="meta-mode-row">
                            <div class="btn-group" role="group" aria-label="Mode irisan">
                                <input type="radio" class="btn-check" name="metaMode" id="metaModeAny" value="any" checked>
                                <label class="btn btn-outline-primary btn-sm" for="metaModeAny">Salah satu (OR)</label>
                                <input type="radio" class="btn-check" name="metaMode" id="metaModeAll" value="all">
                                <label class="btn btn-outline-primary btn-sm" for="metaModeAll">Semua (AND)</label>
                            </div>
                            <button type="button" class="btn btn-link btn-sm text-muted" id="metaMultiReset">Reset pilihan</button>
                        </div>
                        <div class="meta-chip-list" id="metaChipList"></div>
                        <div class="mt-4">
                            <h6 class="fw-bold">Pasangan tersering</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0 bg-white">
                                    <thead class="table-light"><tr><th>Pasangan</th><th class="text-end">Naskah</th></tr></thead>
                                    <tbody id="metaPairTable"></tbody>
                                </table>
                            </div>
                            <p class="small text-muted mt-2 mb-0">Klik pasangan untuk memilih keduanya dalam mode AND.</p>
                        </div>
                        <p class="small text-muted mt-3 mb-0" id="metaDataNote"><i class="fas fa-info-circle me-1" aria-hidden="true"></i></p>
                    </div>
                    <div class="tab-pane fade" id="metaPanelCross" role="tabpanel" aria-labelledby="metaTabCross">
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle mb-0 bg-white">
                                <thead class="table-light"><tr><th id="metaCrossLeft">Aksara</th><th id="metaCrossRight">Bahasa</th><th class="text-end">Naskah</th></tr></thead>
                                <tbody id="metaCrossTable"></tbody>
                            </table>
                        </div>
                        <p class="small text-muted mt-3 mb-0">Pasangan dihitung dari naskah unik. Satu naskah dapat muncul pada beberapa pasangan, jadi angka tidak dijumlahkan.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPerbesarStatistik" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 24px; border: none; overflow: hidden;">
            <div class="modal-header px-4 py-3 align-items-center" style="background: #1e293b; color: white; border-bottom: none;">
                <h5 class="modal-title fw-bold d-flex align-items-center" id="modalTitleText"></h5>
                <button type="button" class="btn-close btn-close-white opacity-100" data-bs-dismiss="modal" aria-label="Close" style="outline: none;"></button>
            </div>
            <div class="modal-body bg-light p-4">
                <ul class="nav nav-pills mb-3 justify-content-center" id="modalTabChart" role="tablist">
                    <li class="nav-item mx-1">
                        <a class="nav-link active px-4 py-2" id="modal-pie-tab" data-bs-toggle="pill" href="#modal-pie-panel" role="tab"><i class="fas fa-chart-pie me-2"></i>Diagram Lingkaran</a>
                    </li>
                    <li class="nav-item mx-1">
                        <a class="nav-link px-4 py-2" id="modal-bar-tab" data-bs-toggle="pill" href="#modal-bar-panel" role="tab"><i class="fas fa-chart-bar me-2"></i>Diagram Batang</a>
                    </li>
                </ul>
                <div class="row align-items-center">
                    <div class="col-lg-7 mb-4 mb-lg-0">
                        <div class="card p-3 border-0 shadow-sm" style="border-radius: 16px; background: white;">
                            <div class="tab-content">
                                <div class="tab-pane fade show active" id="modal-pie-panel" role="tabpanel">
                                    <div class="modal-chart-container">
                                        <canvas id="modalPieCanvas"></canvas>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="modal-bar-panel" role="tabpanel">
                                    <div class="modal-chart-container">
                                        <canvas id="modalBarCanvas"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="modal-table-container bg-white shadow-sm">
                            <table class="table table-hover table-striped mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4 py-3">Kategori Metadata</th>
                                        <th class="text-end pe-4 py-3">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody id="modalTableBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= BASE_URL; ?>/assets/js/jquery-3.6.0.min.js"></script>
<script src="<?= BASE_URL; ?>/assets/bootstrap/js/bootstrap.bundle.min.js?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>"></script>
<script>
    $(document).ready(function() {
        var modalPieChartInstance = null;
        var modalBarChartInstance = null;
        var colorPalette = ['#0f766e', '#0d9488', '#14b8a6', '#5eead4', '#99f6e4', '#1e293b', '#334155', '#475569', '#64748b', '#94a3b8', '#059669', '#10b981', '#34d399', '#6ee7b7', '#a7f3d0'];

        $('.visual-zoom-trigger').on('click', function() {
            var judul = $(this).data('judul');
            var iconId = $(this).data('ikon');
            var iconClass = $('#' + iconId).attr('class');
            var labels = $(this).data('labels');
            var values = $(this).data('values');
            var originalCardId = iconId.replace('html-icon-', '');
            var tableContent = $('#table-body-src-' + originalCardId).html();

            $('#modalTitleText').html('<i class="' + iconClass + ' me-3 text-primary"></i> Analisis Data Rinci: ' + judul);
            $('#modalTableBody').html(tableContent);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPerbesarStatistik')).show();

            setTimeout(function() {
                if (modalPieChartInstance) modalPieChartInstance.destroy();
                if (modalBarChartInstance) modalBarChartInstance.destroy();
                var ctxModalPie = document.getElementById('modalPieCanvas').getContext('2d');
                modalPieChartInstance = new Chart(ctxModalPie, {
                    type: 'pie',
                    data: { labels: labels, datasets: [{ data: values, backgroundColor: colorPalette, borderWidth: 2, borderColor: '#ffffff' }] },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: true, position: 'right' } } }
                });
                var ctxModalBar = document.getElementById('modalBarCanvas').getContext('2d');
                modalBarChartInstance = new Chart(ctxModalBar, {
                    type: 'bar',
                    data: { labels: labels, datasets: [{ data: values, backgroundColor: colorPalette, borderRadius: 6 }] },
                    options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: { x: { beginAtZero: true }, y: { grid: { display: false } } }, plugins: { legend: { display: false } } }
                });
            }, 250);
        });
    });
</script>
<script>
    (function () {
        var facetData = <?= json_encode($bibFacetPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var numberFormat = new Intl.NumberFormat('en-US');
        var modalElement = document.getElementById('bibliographyRelationModal');
        if (!modalElement) return;

        function getValue(name) {
            var checked = document.querySelector('input[name="' + name + '"]:checked');
            return checked ? checked.value : 'any';
        }

        function setRadio(name, value) {
            var input = document.querySelector('input[name="' + name + '"][value="' + value + '"]');
            if (input) input.checked = true;
        }

        function renderFacet() {
            var catalog = getValue('bibCatalog');
            var research = getValue('bibResearch');
            var key = catalog + '|' + research;
            var count = Object.prototype.hasOwnProperty.call(facetData.counts, key) ? facetData.counts[key] : 0;
            var view = facetData.views[key] || { label: 'naskah', note: '' };
            document.getElementById('bibFilterCount').textContent = numberFormat.format(count);
            document.getElementById('bibFilterLabel').textContent = view.label;
            document.getElementById('bibFilterNote').textContent = view.note;
            document.querySelectorAll('[data-bib-preset]').forEach(function (button) {
                var active = button.dataset.catalog === catalog && button.dataset.research === research;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        }

        function setFacet(catalog, research, openModal) {
            setRadio('bibCatalog', catalog);
            setRadio('bibResearch', research);
            renderFacet();
            if (openModal) bootstrap.Modal.getOrCreateInstance(modalElement).show();
        }

        document.querySelectorAll('[data-bib-filter]').forEach(function (button) {
            button.addEventListener('click', function () {
                setFacet(button.dataset.catalog || 'any', button.dataset.research || 'any', true);
            });
        });

        document.querySelectorAll('[data-bib-preset]').forEach(function (button) {
            button.addEventListener('click', function () {
                setFacet(button.dataset.catalog || 'any', button.dataset.research || 'any', false);
            });
        });

        document.querySelectorAll('input[name="bibCatalog"], input[name="bibResearch"]').forEach(function (input) {
            input.addEventListener('change', renderFacet);
        });

        renderFacet();
    })();
</script>
<script>
(function () {
    var modalElement = document.getElementById('metadataFacetModal');
    if (!modalElement || typeof bootstrap === 'undefined' || typeof Chart === 'undefined') return;

    var modal = bootstrap.Modal.getOrCreateInstance(modalElement);
    var titleElement = document.getElementById('metadataFacetTitle');
    var numberFormat = new Intl.NumberFormat('en-US');
    var searchBase = <?= json_encode(BASE_URL . '/search', JSON_UNESCAPED_SLASHES) ?>;
    var countEndpoint = <?= json_encode(BASE_URL . '/statistik', JSON_UNESCAPED_SLASHES) ?>;
    var state = null;
    var selected = new Set();
    var mode = 'any';
    var compositionChart = null;
    var categoryChart = null;
    var countTimer = null;
    var chartTimer = null;
    var countController = null;
    var requestSerial = 0;

    function el(id) { return document.getElementById(id); }
    function percentage(value, total) { return total > 0 ? (value / total * 100).toFixed(1) : '0.0'; }
    function parsePayload(button) {
        if (!button) return null;
        try { return JSON.parse(button.getAttribute('data-facet-payload') || 'null'); } catch (error) { return null; }
    }

    function setTitle(payload) {
        titleElement.textContent = '';
        var icon = document.createElement('i');
        icon.className = 'fas ' + (payload.icon || 'fa-chart-pie') + ' me-2';
        icon.setAttribute('aria-hidden', 'true');
        titleElement.appendChild(icon);
        titleElement.appendChild(document.createTextNode(payload.label + ' — rincian'));
    }

    function renderSummary() {
        var summary = state.summary || {};
        el('metaSummaryLinked').textContent = numberFormat.format(Number(summary.linked || 0));
        el('metaSummaryMulti').textContent = numberFormat.format(Number(summary.multi || 0));
        el('metaSummarySingle').textContent = numberFormat.format(Number(summary.single || 0));
        el('metaSummaryMissing').textContent = numberFormat.format(Number(summary.missing || 0));
    }

    function renderCategoryTable() {
        var body = el('metaCategoryTable');
        body.textContent = '';
        (state.categories || []).forEach(function (category) {
            var tr = document.createElement('tr');
            var name = document.createElement('td'); name.className = 'ps-3 fw-semibold'; name.textContent = category.nama;
            var count = document.createElement('td'); count.className = 'text-end';
            var badge = document.createElement('span'); badge.className = 'badge-count'; badge.textContent = numberFormat.format(Number(category.jumlah || 0)); count.appendChild(badge);
            var multi = document.createElement('td'); multi.className = 'text-end text-muted'; multi.textContent = numberFormat.format(Number(category.multi || 0));
            var pct = document.createElement('td'); pct.className = 'text-end text-muted'; pct.textContent = Number(category.pct || 0).toFixed(1) + '%';
            tr.appendChild(name); tr.appendChild(count); tr.appendChild(multi); tr.appendChild(pct);
            body.appendChild(tr);
        });
    }

    function renderChips() {
        var list = el('metaChipList');
        list.textContent = '';
        (state.categories || []).forEach(function (category) {
            var chip = document.createElement('button');
            chip.type = 'button'; chip.className = 'meta-chip'; chip.dataset.id = String(category.id);
            chip.setAttribute('aria-pressed', 'false');
            chip.appendChild(document.createTextNode(category.nama + ' '));
            var count = document.createElement('span'); count.textContent = numberFormat.format(Number(category.jumlah || 0)); chip.appendChild(count);
            chip.addEventListener('click', function () {
                var id = String(category.id);
                if (selected.has(id)) selected.delete(id); else selected.add(id);
                syncChipState(); scheduleCount();
            });
            list.appendChild(chip);
        });
        syncChipState();
    }

    function syncChipState() {
        document.querySelectorAll('#metaChipList .meta-chip').forEach(function (chip) {
            var active = selected.has(chip.dataset.id);
            chip.classList.toggle('is-active', active);
            chip.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    function setMode(next) {
        mode = next === 'all' ? 'all' : 'any';
        var input = document.querySelector('input[name="metaMode"][value="' + mode + '"]');
        if (input) input.checked = true;
    }

    function selectedNames() {
        return (state.categories || []).filter(function (category) {
            return selected.has(String(category.id));
        }).map(function (category) { return category.nama; });
    }

    function renderCount(count) {
        el('metaMultiCount').textContent = numberFormat.format(Number(count || 0));
        var names = selectedNames();
        if (names.length === 0) {
            el('metaMultiLabel').textContent = 'naskah';
            el('metaMultiNote').textContent = 'Pilih kategori untuk melihat jumlah naskah yang memuatnya.';
        } else if (names.length === 1) {
            el('metaMultiLabel').textContent = 'naskah ' + names[0];
            el('metaMultiNote').textContent = 'Naskah unik yang memuat kategori ini.';
        } else {
            el('metaMultiLabel').textContent = 'naskah';
            el('metaMultiNote').textContent = mode === 'all'
                ? 'Naskah unik yang memuat semua kategori: ' + names.join(', ') + '.'
                : 'Naskah unik yang memuat salah satu kategori: ' + names.join(', ') + '.';
        }
    }

    function updateSearchLink() {
        var link = el('metaMultiSearch');
        if (selected.size === 1 && state.searchParam) {
            var id = Array.from(selected)[0];
            link.href = searchBase + '?' + encodeURIComponent(state.searchParam) + '=' + encodeURIComponent(id);
            link.hidden = false;
        } else {
            link.hidden = true;
        }
    }

    function scheduleCount() {
        clearTimeout(countTimer);
        countTimer = setTimeout(requestCount, 140);
    }

    function requestCount() {
        if (!state) return;
        updateSearchLink();
        var serial = ++requestSerial;
        if (countController) countController.abort();
        if (selected.size === 0) { renderCount(state.summary ? state.summary.total : 0); return; }
        countController = new AbortController();
        el('metaMultiCount').textContent = '…';
        el('metaMultiLabel').textContent = 'menghitung';
        el('metaMultiNote').textContent = 'Menghitung naskah unik…';

        var params = new URLSearchParams();
        params.set('facet_counts', '1'); params.set('facet', state.facet); params.set('mode', mode);
        selected.forEach(function (id) { params.append('ids[]', id); });

        fetch(countEndpoint + '?' + params.toString(), { signal: countController.signal, headers: { 'X-Requested-With': 'fetch' } })
            .then(function (response) { if (!response.ok) throw new Error('count'); return response.json(); })
            .then(function (data) {
                if (serial !== requestSerial) return;
                if (!data || data.ok !== true) throw new Error('count');
                renderCount(data.count);
            })
            .catch(function (error) {
                if (error && error.name === 'AbortError') return;
                if (serial !== requestSerial) return;
                el('metaMultiCount').textContent = '—';
                el('metaMultiLabel').textContent = 'hitungan tidak tersedia';
                el('metaMultiNote').textContent = 'Coba lagi atau pilih kategori lain.';
            });
    }

    function renderPairs() {
        var body = el('metaPairTable');
        body.textContent = '';
        var pairs = state.pairs || [];
        if (!pairs.length) {
            var empty = document.createElement('tr');
            var emptyCell = document.createElement('td');
            emptyCell.colSpan = 2; emptyCell.className = 'text-center text-muted small py-3';
            emptyCell.textContent = 'Belum ada pasangan kategori.';
            empty.appendChild(emptyCell); body.appendChild(empty); return;
        }
        pairs.forEach(function (pair) {
            var tr = document.createElement('tr');
            var first = document.createElement('td');
            var button = document.createElement('button');
            button.type = 'button'; button.className = 'meta-pair-link';
            button.textContent = pair.nama1 + ' + ' + pair.nama2;
            button.addEventListener('click', function () {
                selected.clear(); selected.add(String(pair.id1)); selected.add(String(pair.id2));
                setMode('all'); syncChipState(); activateTab('#metaPanelMulti'); scheduleCount();
            });
            first.appendChild(button);
            var second = document.createElement('td');
            second.className = 'text-end text-muted'; second.textContent = numberFormat.format(Number(pair.naskah || 0));
            tr.appendChild(first); tr.appendChild(second); body.appendChild(tr);
        });
    }

    function renderCross() {
        el('metaCrossLeft').textContent = state.crossLeft || 'Kategori';
        el('metaCrossRight').textContent = state.crossRight || 'Kategori';
        var body = el('metaCrossTable');
        body.textContent = '';
        var rows = state.cross || [];
        if (!rows.length) {
            var empty = document.createElement('tr');
            var emptyCell = document.createElement('td');
            emptyCell.colSpan = 3; emptyCell.className = 'text-center text-muted small py-3';
            emptyCell.textContent = 'Belum ada data silang.';
            empty.appendChild(emptyCell); body.appendChild(empty); return;
        }
        rows.forEach(function (row) {
            var tr = document.createElement('tr');
            var left = document.createElement('td'); left.textContent = row.left;
            var right = document.createElement('td'); right.textContent = row.right;
            var count = document.createElement('td'); count.className = 'text-end text-muted'; count.textContent = numberFormat.format(Number(row.count || 0));
            tr.appendChild(left); tr.appendChild(right); tr.appendChild(count); body.appendChild(tr);
        });
    }

    function renderDataNote() {
        var note = 'Persentase cakupan dihitung dari ' + numberFormat.format(Number((state.summary || {}).total || 0)) + ' naskah unik. Kategori tidak saling eksklusif; satu naskah dapat masuk lebih dari satu kategori.';
        if (state.facet === 'aksara') {
            note += ' Pegon–Arab tetap dihitung sebagai kombinasi karena Pegon adalah aksara Arab yang dimodifikasi, bukan duplikasi entri.';
        }
        el('metaDataNote').innerHTML = '<i class="fas fa-info-circle me-1" aria-hidden="true"></i>' + note;
    }

    function renderCharts() {
        if (compositionChart) { compositionChart.destroy(); compositionChart = null; }
        if (categoryChart) { categoryChart.destroy(); categoryChart = null; }
        var total = Number((state.summary || {}).total || 0);
        var composition = state.composition || { labels: [], values: [] };
        var compositionCanvas = el('metaCompositionChart');
        compositionChart = new Chart(compositionCanvas, {
            type: 'doughnut',
            data: {
                labels: composition.labels || [],
                datasets: [{ data: composition.values || [], backgroundColor: ['#0f766e', '#0d9488', '#14b8a6', '#cbd5e1'], borderWidth: 2, borderColor: '#ffffff' }]
            },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '58%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10 } },
                    tooltip: { callbacks: { label: function (context) {
                        var value = Number(context.raw || 0);
                        return context.label + ': ' + numberFormat.format(value) + ' (' + percentage(value, total) + '%)';
                    } } }
                }
            }
        });

        var categories = state.categories || [];
        var categoryCounts = categories.map(function (c) { return Number(c.jumlah || 0); });
        var categoryCanvas = el('metaCategoryChart');
        categoryChart = new Chart(categoryCanvas, {
            type: 'bar',
            data: {
                labels: categories.map(function (c) { return c.nama; }),
                datasets: [{ data: categoryCounts.map(function (value) { return total > 0 ? value / total * 100 : 0; }), backgroundColor: '#0f766e', borderRadius: 5, borderSkipped: false }]
            },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                scales: {
                    x: { beginAtZero: true, grid: { color: '#e2e8f0' }, ticks: { callback: function (value) { return value + '%'; } } },
                    y: { grid: { display: false }, ticks: { callback: function (value) { var label = this.getLabelForValue(value); return label.length > 18 ? label.substring(0, 18) + '…' : label; } } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: function (context) {
                        var count = Number(categoryCounts[context.dataIndex] || 0);
                        return percentage(count, total) + '% (' + numberFormat.format(count) + ' naskah)';
                    } } }
                }
            }
        });
    }

    function activateTab(target) {
        var link = document.querySelector('#metadataFacetTabs a[href="' + target + '"]');
        if (link) bootstrap.Tab.getOrCreateInstance(link).show();
    }

    function open(payload, options) {
        state = payload;
        selected = new Set((options && options.selectedIds ? options.selectedIds : []).map(String));
        setMode(options && options.mode ? options.mode : 'any');
        setTitle(payload);
        renderSummary();
        renderCategoryTable();
        renderChips();
        renderPairs();
        renderCross();
        renderDataNote();
        requestCount();
        activateTab(options && options.tab ? options.tab : '#metaPanelSebaran');
        modal.show();
        clearTimeout(chartTimer);
        chartTimer = setTimeout(renderCharts, 300);
    }

    document.querySelectorAll('.metadata-zoom-trigger').forEach(function (button) {
        button.addEventListener('click', function () {
            var payload = parsePayload(button);
            if (payload) open(payload);
        });
    });

    document.querySelectorAll('.metadata-row-trigger').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            var card = button.closest('.stat-card');
            var trigger = card ? card.querySelector('.metadata-zoom-trigger') : null;
            var payload = parsePayload(trigger);
            if (!payload) return;
            open(payload, { tab: '#metaPanelMulti', mode: 'all', selectedIds: [button.dataset.id] });
        });
    });

    document.querySelectorAll('.metadata-table-row').forEach(function (row) {
        row.addEventListener('click', function (event) {
            if (event.target.closest('.metadata-row-trigger')) return;
            var button = row.querySelector('.metadata-row-trigger');
            if (button) button.click();
        });
    });

    document.querySelectorAll('input[name="metaMode"]').forEach(function (input) {
        input.addEventListener('change', function () {
            setMode(input.value);
            requestCount();
        });
    });

    el('metaMultiReset').addEventListener('click', function () {
        selected.clear();
        setMode('any');
        syncChipState();
        requestCount();
    });

    modalElement.addEventListener('hidden.bs.modal', function () {
        if (countController) countController.abort();
        clearTimeout(countTimer);
        clearTimeout(chartTimer);
        if (compositionChart) { compositionChart.destroy(); compositionChart = null; }
        if (categoryChart) { categoryChart.destroy(); categoryChart = null; }
    });
}());
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
