<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/includes/request.php';
kandagaAuthorize(true);
require_once __DIR__ . '/../includes/catalog-analytics.php';
require_once __DIR__ . '/../includes/catalog-summary.php';
require_once __DIR__ . '/../includes/catalog-facets.php';
require_once __DIR__ . '/../includes/catalog-filters.php';

$summary = kandagaCatalogSummary($conn);
$traffic = kandagaCompactCounters($conn);
$period = is_string($_GET['analytics_period'] ?? null) ? $_GET['analytics_period'] : '30';
if (!in_array($period, ['7', '30', '90'], true)) $period = '30';
$daily = $traffic !== null ? kandagaCompactDailySeries($conn, $period) : [];
$maxDaily = 0;
foreach ($daily as $point) $maxDaily = max($maxDaily, (int)($point['views'] ?? 0));
$maxDaily = max(1, $maxDaily);

$totalNaskah = (int)($summary['naskah'] ?? 0);
$collectionCount = (int)($conn->query('SELECT COUNT(DISTINCT id_lokasi) AS total FROM katalog WHERE id_lokasi IS NOT NULL AND id_lokasi > 0')->fetch_assoc()['total'] ?? 0);
$facetLinked = [];
foreach (array_keys(kandagaStatistikFacetConfigs()) as $facet) {
    try {
        $facetLinked[$facet] = kandagaStatistikFacetLinkedCount($conn, $facet);
    } catch (Throwable $error) {
        $facetLinked[$facet] = 0;
    }
}
$denominator = number_format($totalNaskah);
$bibStats = kandagaBibliographyRelationStats($conn);
$bibTotal = (int)$bibStats['total'];
$bibLinkedPct = $bibTotal > 0 ? round($bibStats['linked'] / $bibTotal * 100, 1) : 0.0;
$bibPct = static fn(int $n): float => $bibTotal > 0 ? round($n / $bibTotal * 100, 4) : 0.0;
$bibPctOnlyCatalog = $bibPct((int)$bibStats['only_catalog']);
$bibPctBoth = $bibPct((int)$bibStats['both']);
$bibPctOnlyResearch = $bibPct((int)$bibStats['only_research']);
$bibPctNone = max(0.0, round(100 - $bibPctOnlyCatalog - $bibPctBoth - $bibPctOnlyResearch, 4));
$bibFacetPayload = [
    'counts' => [
        'any|any' => $bibTotal,
        'yes|any' => (int)$bibStats['catalogued'],
        'no|any' => max(0, $bibTotal - (int)$bibStats['catalogued']),
        'any|yes' => (int)$bibStats['researched'],
        'any|no' => max(0, $bibTotal - (int)$bibStats['researched']),
        'yes|yes' => (int)$bibStats['both'],
        'yes|no' => (int)$bibStats['only_catalog'],
        'no|yes' => (int)$bibStats['only_research'],
        'no|no' => (int)$bibStats['none'],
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
$catalogCards = [
    ['key' => 'naskah', 'label' => 'Total naskah', 'value' => $totalNaskah, 'caption' => 'naskah unik dalam katalog', 'icon' => 'fa-book-open', 'detail' => 'naskah'],
    ['key' => 'lembaga', 'label' => 'Koleksi', 'value' => $collectionCount, 'caption' => 'koleksi dengan naskah', 'icon' => 'fa-building-columns', 'detail' => 'lembaga'],
    ['key' => 'bahasa', 'label' => 'Bahasa', 'value' => $facetLinked['bahasa'] ?? 0, 'caption' => 'naskah berelasi dari ' . $denominator, 'icon' => 'fa-language', 'detail' => 'bahasa'],
    ['key' => 'aksara', 'label' => 'Aksara', 'value' => $facetLinked['aksara'] ?? 0, 'caption' => 'naskah berelasi dari ' . $denominator, 'icon' => 'fa-pen-fancy', 'detail' => 'aksara'],
    ['key' => 'alas_tulis', 'label' => 'Alas tulis', 'value' => $facetLinked['alas_tulis'] ?? 0, 'caption' => 'naskah berelasi dari ' . $denominator, 'icon' => 'fa-scroll', 'detail' => 'alas_tulis'],
];
?>

<div id="statisticsDashboard" class="statistics-dashboard<?= defined('KANDAGA_ADMIN_SHELL') ? '' : ' container-fluid p-3' ?>" data-detail-endpoint="<?= htmlspecialchars(BASE_URL . '/admin/actions/statistics-detail.php', ENT_QUOTES, 'UTF-8') ?>">
    <div class="stats-header admin-page-header">
        <div><h1><i class="fa-solid fa-chart-line me-2" aria-hidden="true"></i>Statistik Katalog</h1><p>Ringkasan katalog dan pemanfaatan halaman yang ringan; rincian dimuat hanya saat diperlukan.</p></div>
        <form method="get" action="<?= htmlspecialchars(BASE_URL . '/admin/index.php', ENT_QUOTES, 'UTF-8') ?>" class="d-flex align-items-center gap-2 flex-wrap">
            <input type="hidden" name="page" value="statistik">
            <label for="statisticsPeriod" class="visually-hidden">Periode grafik</label>
            <select id="statisticsPeriod" name="analytics_period" class="form-select form-select-sm stats-period" onchange="this.form.submit()">
                <?php foreach (['7' => '7 hari', '30' => '30 hari', '90' => '90 hari'] as $value => $label): ?><option value="<?= $value ?>" <?= $period === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="stats-grid" aria-label="Ringkasan akses katalog">
        <?php if ($traffic !== null): ?>
            <?php foreach ([['daily','Hari ini'],['weekly','7 hari terakhir'],['monthly','Bulan ini'],['total','Total tampilan']] as [$key,$label]): ?>
                <div class="stats-card"><span class="stats-label"><i class="fa-solid fa-chart-line stats-icon" aria-hidden="true"></i><?= $label ?></span><strong><?= number_format((int)($traffic[$key] ?? 0)) ?></strong></div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-info mb-0" style="grid-column:1/-1">Agregat akses belum tersedia; statistik katalog tetap dapat digunakan.</div>
        <?php endif; ?>
    </div>

    <?php if ($traffic !== null): ?>
        <section class="stats-panel" aria-labelledby="dailyStatsTitle">
            <div class="stats-panel-heading"><div><h4 id="dailyStatsTitle">Akses halaman harian</h4><p class="stats-caption mb-0">Agregat halaman publik; tanpa log request mentah atau identitas pengunjung.</p></div><span class="badge bg-light text-dark border"><?= $period ?> hari</span></div>
            <?php if ($daily): ?><div class="stats-chart" role="img" aria-label="Grafik tampilan halaman harian">
                <?php foreach ($daily as $index => $point): $views = (int)($point['views'] ?? 0); $height = max(2, (int)round(($views / $maxDaily) * 100)); $label = date('d M', strtotime((string)$point['day'])); ?>
                    <div class="stats-bar-wrap" title="<?= htmlspecialchars($label . ': ' . number_format($views) . ' tampilan halaman', ENT_QUOTES, 'UTF-8') ?>"><div class="stats-bar" style="height:<?= $height ?>%"></div><?php if ($index === 0 || $index === count($daily)-1 || $index % 5 === 0): ?><span class="stats-bar-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?></div>
                <?php endforeach; ?></div>
            <?php else: ?><p class="text-muted mb-0">Belum ada data kunjungan pada periode ini.</p><?php endif; ?>
        </section>
    <?php endif; ?>

    <section class="stats-panel" aria-labelledby="bibRelationTitle">
        <div class="stats-panel-heading">
            <div>
                <h4 id="bibRelationTitle"><i class="fa-solid fa-book-bookmark me-2 text-primary" aria-hidden="true"></i>Status relasi bibliografi</h4>
                <p class="stats-caption mb-0">Berdasarkan relasi <code>naskah_bibliografi</code> yang tersimpan. Katalog dan penelitian dihitung dalam total naskah unik.</p>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bib-filter data-catalog="any" data-research="any"><i class="fa-solid fa-sliders me-1" aria-hidden="true"></i>Rincian &amp; filter</button>
        </div>
        <div class="admin-bib-top">
            <div>
                <div class="admin-bib-total"><?= number_format((int)$bibStats['linked']) ?><small>naskah terhubung dari <?= number_format($bibTotal) ?></small></div>
            </div>
            <span class="badge bg-light text-dark border"><?= number_format($bibLinkedPct, 1) ?>% terhubung</span>
        </div>
        <div class="admin-bib-progress" role="img" aria-label="<?= number_format((int)$bibStats['only_catalog']) ?> hanya katalog, <?= number_format((int)$bibStats['both']) ?> katalog dan penelitian, <?= number_format((int)$bibStats['only_research']) ?> hanya penelitian, <?= number_format((int)$bibStats['none']) ?> belum terhubung">
            <span class="admin-bib-seg admin-bib-only-catalog" style="width:<?= htmlspecialchars(number_format($bibPctOnlyCatalog, 4, '.', ''), ENT_QUOTES, 'UTF-8') ?>%"></span>
            <span class="admin-bib-seg admin-bib-both" style="width:<?= htmlspecialchars(number_format($bibPctBoth, 4, '.', ''), ENT_QUOTES, 'UTF-8') ?>%"></span>
            <span class="admin-bib-seg admin-bib-only-research" style="width:<?= htmlspecialchars(number_format($bibPctOnlyResearch, 4, '.', ''), ENT_QUOTES, 'UTF-8') ?>%"></span>
            <span class="admin-bib-seg admin-bib-none" style="width:<?= htmlspecialchars(number_format($bibPctNone, 4, '.', ''), ENT_QUOTES, 'UTF-8') ?>%"></span>
        </div>
        <div class="admin-bib-legend">
            <button type="button" class="admin-bib-legend-btn" data-bib-filter data-catalog="yes" data-research="no"><i class="admin-bib-dot admin-bib-only-catalog" aria-hidden="true"></i>Hanya katalog <strong><?= number_format((int)$bibStats['only_catalog']) ?></strong></button>
            <button type="button" class="admin-bib-legend-btn" data-bib-filter data-catalog="yes" data-research="yes"><i class="admin-bib-dot admin-bib-both" aria-hidden="true"></i>Katalog + penelitian <strong><?= number_format((int)$bibStats['both']) ?></strong></button>
            <button type="button" class="admin-bib-legend-btn" data-bib-filter data-catalog="no" data-research="yes"><i class="admin-bib-dot admin-bib-only-research" aria-hidden="true"></i>Hanya penelitian <strong><?= number_format((int)$bibStats['only_research']) ?></strong></button>
            <button type="button" class="admin-bib-legend-btn" data-bib-filter data-catalog="no" data-research="no"><i class="admin-bib-dot admin-bib-none" aria-hidden="true"></i>Belum terhubung <strong><?= number_format((int)$bibStats['none']) ?></strong></button>
        </div>
        <p class="stats-caption mb-0"><?= number_format((int)$bibStats['catalogued']) ?> + <?= number_format((int)$bibStats['researched']) ?> &minus; <?= number_format((int)$bibStats['both']) ?> = <?= number_format((int)$bibStats['linked']) ?> naskah unik. Naskah dengan beberapa katalog atau beberapa penelitian tetap dihitung satu kali.</p>
    </section>

    <section class="stats-panel" aria-labelledby="catalogStatsTitle">
        <div class="stats-panel-heading"><div><h4 id="catalogStatsTitle">Ringkasan katalog</h4><p class="stats-caption mb-0">Angka card mengikuti naskah unik pada halaman statistik publik. Klik kartu untuk melihat rincian tanpa memuat ulang halaman.</p></div></div>
        <div class="catalog-grid">
            <?php foreach ($catalogCards as $card): ?><div class="stats-card"><button type="button" data-stat-detail="<?= htmlspecialchars($card['detail'], ENT_QUOTES, 'UTF-8') ?>" data-stat-label="<?= htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8') ?>"><span class="stats-label"><i class="fa-solid <?= htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8') ?> stats-icon" aria-hidden="true"></i><?= htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int)$card['value']) ?></strong><small class="text-muted"><?= htmlspecialchars($card['caption'], ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true">→</span></small></button></div><?php endforeach; ?>
        </div>
    </section>

    <section class="stats-panel" aria-labelledby="trafficDetailsTitle">
        <div class="stats-panel-heading"><div><h4 id="trafficDetailsTitle">Rincian akses halaman</h4><p class="stats-caption mb-0">Rincian agregat halaman dan pencarian; IP, geo, perangkat, dan log request tidak ditampilkan.</p></div></div>
        <div class="stats-link-grid">
            <?php foreach ([['popular_pages','Halaman populer','Peringkat halaman publik','fa-window-maximize'],['searches','Pencarian teratas','Kata kunci dan frasa','fa-magnifying-glass']] as [$type,$label,$description,$icon]): ?><button type="button" class="stats-link" data-stat-detail="<?= $type ?>" data-stat-label="<?= $label ?>"><span><strong><?= $label ?></strong><small><?= $description ?></small></span><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i></button><?php endforeach; ?>
        </div>
    </section>
</div>

<div class="modal fade" id="adminBibRelationModal" tabindex="-1" aria-labelledby="adminBibRelationTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden;">
        <div class="modal-header"><h5 class="modal-title fw-bold" id="adminBibRelationTitle"><i class="fa-solid fa-book-bookmark me-2 text-primary" aria-hidden="true"></i>Rincian relasi bibliografi</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
            <p class="small text-muted mb-3">Satu naskah dapat tercatat di katalog sekaligus diteliti. Angka gabungan dihitung dari naskah unik, bukan penjumlahan kategori.</p>
            <div class="bib-filter-result" aria-live="polite">
                <div class="bib-filter-result-count" id="adminBibFilterCount"><?= number_format($bibTotal) ?></div>
                <span class="bib-filter-result-label" id="adminBibFilterLabel">naskah</span>
                <p class="bib-filter-result-note" id="adminBibFilterNote">Seluruh naskah dalam basis data.</p>
            </div>
            <div class="bib-filter-presets" aria-label="Preset filter relasi bibliografi">
                <button type="button" class="bib-filter-chip is-active" data-bib-preset data-catalog="any" data-research="any">Semua <strong><?= number_format($bibTotal) ?></strong></button>
                <button type="button" class="bib-filter-chip" data-bib-preset data-catalog="yes" data-research="any">Katalog <strong><?= number_format((int)$bibStats['catalogued']) ?></strong></button>
                <button type="button" class="bib-filter-chip" data-bib-preset data-catalog="any" data-research="yes">Penelitian <strong><?= number_format((int)$bibStats['researched']) ?></strong></button>
                <button type="button" class="bib-filter-chip" data-bib-preset data-catalog="yes" data-research="no">Hanya katalog <strong><?= number_format((int)$bibStats['only_catalog']) ?></strong></button>
                <button type="button" class="bib-filter-chip" data-bib-preset data-catalog="yes" data-research="yes">Keduanya <strong><?= number_format((int)$bibStats['both']) ?></strong></button>
                <button type="button" class="bib-filter-chip" data-bib-preset data-catalog="no" data-research="yes">Hanya penelitian <strong><?= number_format((int)$bibStats['only_research']) ?></strong></button>
                <button type="button" class="bib-filter-chip" data-bib-preset data-catalog="no" data-research="no">Belum terhubung <strong><?= number_format((int)$bibStats['none']) ?></strong></button>
            </div>
            <div class="bib-filter-facets">
                <div class="bib-facet">
                    <div class="bib-facet-title" id="adminBibCatalogFacetTitle">Katalog</div>
                    <div class="btn-group w-100" role="group" aria-labelledby="adminBibCatalogFacetTitle">
                        <input type="radio" class="btn-check" name="adminBibCatalog" id="adminBibCatalogAny" value="any" checked><label class="btn btn-outline-primary flex-fill" for="adminBibCatalogAny">Semua</label>
                        <input type="radio" class="btn-check" name="adminBibCatalog" id="adminBibCatalogYes" value="yes"><label class="btn btn-outline-primary flex-fill" for="adminBibCatalogYes">Ya</label>
                        <input type="radio" class="btn-check" name="adminBibCatalog" id="adminBibCatalogNo" value="no"><label class="btn btn-outline-primary flex-fill" for="adminBibCatalogNo">Tidak</label>
                    </div>
                    <div class="small text-muted mt-2"><?= number_format((int)$bibStats['catalogued']) ?> naskah memiliki relasi katalog.</div>
                </div>
                <div class="bib-facet">
                    <div class="bib-facet-title" id="adminBibResearchFacetTitle">Penelitian</div>
                    <div class="btn-group w-100" role="group" aria-labelledby="adminBibResearchFacetTitle">
                        <input type="radio" class="btn-check" name="adminBibResearch" id="adminBibResearchAny" value="any" checked><label class="btn btn-outline-primary flex-fill" for="adminBibResearchAny">Semua</label>
                        <input type="radio" class="btn-check" name="adminBibResearch" id="adminBibResearchYes" value="yes"><label class="btn btn-outline-primary flex-fill" for="adminBibResearchYes">Ya</label>
                        <input type="radio" class="btn-check" name="adminBibResearch" id="adminBibResearchNo" value="no"><label class="btn btn-outline-primary flex-fill" for="adminBibResearchNo">Tidak</label>
                    </div>
                    <div class="small text-muted mt-2"><?= number_format((int)$bibStats['researched']) ?> naskah memiliki relasi penelitian.</div>
                </div>
            </div>
            <div class="bib-relation-matrix">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Kombinasi relasi</th><th>Naskah</th></tr></thead>
                    <tbody>
                        <tr><td>Hanya katalog</td><td><?= number_format((int)$bibStats['only_catalog']) ?></td></tr>
                        <tr><td>Katalog + penelitian</td><td><?= number_format((int)$bibStats['both']) ?></td></tr>
                        <tr><td>Hanya penelitian</td><td><?= number_format((int)$bibStats['only_research']) ?></td></tr>
                        <tr><td>Belum terhubung</td><td><?= number_format((int)$bibStats['none']) ?></td></tr>
                        <tr class="table-light fw-bold"><td>Total naskah</td><td><?= number_format($bibTotal) ?></td></tr>
                    </tbody>
                </table>
            </div>
            <p class="small text-muted mt-3 mb-0"><i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i><?= number_format((int)$bibStats['both']) ?> naskah berada di kedua kategori; <?= number_format((int)$bibStats['catalogued']) ?> + <?= number_format((int)$bibStats['researched']) ?> &minus; <?= number_format((int)$bibStats['both']) ?> = <?= number_format((int)$bibStats['linked']) ?>. Terakhir diperbarui: <?= $bibStats['updated_at'] ? htmlspecialchars(date('d-m-Y H:i', strtotime((string)$bibStats['updated_at'])), ENT_QUOTES, 'UTF-8') : 'Belum tersedia' ?></p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
            <a id="adminBibOpenList" class="btn btn-primary" href="<?= htmlspecialchars(BASE_URL . '/admin/index.php?page=tampil-naskah', ENT_QUOTES, 'UTF-8') ?>">Buka daftar koleksi</a>
        </div>
    </div></div>
</div>

<div class="modal fade" id="statisticsDetailModal" tabindex="-1" aria-labelledby="statisticsDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="statisticsDetailTitle">Rincian statistik</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div><div class="modal-body" id="statisticsDetailBody"><p class="text-muted mb-0">Pilih rincian statistik.</p></div><div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button></div></div></div>
</div>
<script src="<?= htmlspecialchars(BASE_URL . '/assets/js/chart.js', ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="<?= htmlspecialchars(BASE_URL . '/admin/assets/js/statistics-dashboard.js', ENT_QUOTES, 'UTF-8') ?>?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>" defer></script>
<script>
(function () {
    var facetData = <?= json_encode($bibFacetPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var base = <?= json_encode(BASE_URL . '/admin/index.php?page=tampil-naskah', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var numberFormat = new Intl.NumberFormat('id-ID');
    var modalElement = document.getElementById('adminBibRelationModal');
    if (!modalElement) return;
    var map = {
        'any|any': '',
        'yes|any': 'katalog',
        'any|yes': 'penelitian',
        'yes|yes': 'keduanya',
        'yes|no': 'katalog_saja',
        'no|yes': 'penelitian_saja',
        'no|no': 'belum'
    };

    function getValue(name) {
        var checked = document.querySelector('input[name="' + name + '"]:checked');
        return checked ? checked.value : 'any';
    }
    function setRadio(name, value) {
        var input = document.querySelector('input[name="' + name + '"][value="' + value + '"]');
        if (input) input.checked = true;
    }
    function renderFacet() {
        var key = getValue('adminBibCatalog') + '|' + getValue('adminBibResearch');
        var count = Object.prototype.hasOwnProperty.call(facetData.counts, key) ? facetData.counts[key] : 0;
        var view = facetData.views[key] || { label: 'naskah', note: '' };
        document.getElementById('adminBibFilterCount').textContent = numberFormat.format(count);
        document.getElementById('adminBibFilterLabel').textContent = view.label;
        document.getElementById('adminBibFilterNote').textContent = view.note;
        document.querySelectorAll('#adminBibRelationModal [data-bib-preset]').forEach(function (button) {
            var active = button.dataset.catalog === getValue('adminBibCatalog') && button.dataset.research === getValue('adminBibResearch');
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        var link = document.getElementById('adminBibOpenList');
        var status = Object.prototype.hasOwnProperty.call(map, key) ? map[key] : null;
        if (status === '') {
            link.href = base;
            link.textContent = 'Buka daftar koleksi';
            link.title = '';
        } else if (status) {
            link.href = base + '&relasi_bibliografi=' + encodeURIComponent(status);
            link.textContent = 'Buka daftar koleksi';
            link.title = '';
        } else {
            link.href = base;
            link.textContent = 'Buka daftar koleksi (semua)';
            link.title = 'Kombinasi ini belum memiliki filter langsung; daftar menampilkan semua naskah.';
        }
    }
    function setFacet(catalog, research, openModal) {
        setRadio('adminBibCatalog', catalog);
        setRadio('adminBibResearch', research);
        renderFacet();
        if (openModal) bootstrap.Modal.getOrCreateInstance(modalElement).show();
    }
    document.querySelectorAll('[data-bib-filter]').forEach(function (button) {
        button.addEventListener('click', function () {
            setFacet(button.dataset.catalog || 'any', button.dataset.research || 'any', true);
        });
    });
    document.querySelectorAll('#adminBibRelationModal [data-bib-preset]').forEach(function (button) {
        button.addEventListener('click', function () {
            setFacet(button.dataset.catalog || 'any', button.dataset.research || 'any', false);
        });
    });
    document.querySelectorAll('input[name="adminBibCatalog"], input[name="adminBibResearch"]').forEach(function (input) {
        input.addEventListener('change', renderFacet);
    });
    renderFacet();
})();
</script>
