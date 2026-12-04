<?php
/**
 * Engine Utama: Pencarian Naskah (Full Feature)
 * Lokasi: /search.php
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/search-options.php';
require_once __DIR__ . '/includes/catalog-filters.php';
require_once __DIR__ . '/includes/bookmark-button.php';
require_once __DIR__ . '/includes/digital-access.php';
require_once __DIR__ . '/includes/version.php';
require_once __DIR__ . '/includes/public-page-header.php';

if (!function_exists('kandagaSearchKeywordClause')) {
    /**
     * Public search keyword clause. Kept verbatim with the original query so
     * existing facet counts do not change when no bibliography filter is set.
     *
     * @return array{0:string,1:array<int,string>,2:string}
     */
    function kandagaSearchKeywordClause(array $query): array
    {
        $keyword = trim((string)($query['search'] ?? ''));
        if ($keyword === '') return ['', [], ''];
        $like = '%' . $keyword . '%';
        $clause = "(k.judul LIKE ? OR l.nama_tempat LIKE ? OR l.negara LIKE ? OR k.kode_inventaris LIKE ? OR k.riwayat_naskah LIKE ? OR k.deskripsi_fisik LIKE ? OR k.deskripsi_isi LIKE ? OR k.kata_kunci LIKE ? OR EXISTS (SELECT 1 FROM naskah_aksara na JOIN tb_aksara a ON a.id_aksara = na.id_aksara WHERE na.id_naskah = k.id AND a.nama_aksara LIKE ?) OR EXISTS (SELECT 1 FROM naskah_bahasa nb JOIN tb_bahasa b ON b.id_bahasa = nb.id_bahasa WHERE nb.id_naskah = k.id AND b.nama_bahasa LIKE ?) OR EXISTS (SELECT 1 FROM naskah_alas_tulis nat JOIN tb_alas_tulis at ON at.id_alas_tulis = nat.id_alas_tulis WHERE nat.id_naskah = k.id AND at.nama_alas_tulis LIKE ?))";
        return [$clause, array_fill(0, 11, $like), str_repeat('s', 11)];
    }
}

if (!function_exists('kandagaBibliographyExtraClause')) {
    /**
     * Non-facet filters applied to every facet count. The bibliography status
     * is included so the other option lists stay consistent with the results.
     *
     * @return array{0:string,1:array<int,mixed>,2:string}
     */
    function kandagaBibliographyExtraClause(array $query): array
    {
        $parts = [];
        $params = [];
        $types = '';

        $digital = kandagaDigitalAccessFilterCondition($query);
        if ($digital[0] !== '') {
            $parts[] = $digital[0];
            $params = array_merge($params, $digital[1]);
            $types .= $digital[2];
        }

        $status = kandagaCatalogEnumParam($query, 'relasi_bibliografi', array_keys(kandagaBibliographyStatusDefinitions()));
        $bibliography = kandagaBibliographyStatusCondition($status);
        if ($bibliography[0] !== '') {
            $parts[] = $bibliography[0];
            $params = array_merge($params, $bibliography[1]);
            $types .= $bibliography[2];
        }

        if ($parts === []) return ['', [], ''];
        return ['(' . implode(' AND ', $parts) . ')', $params, $types];
    }
}

if (!function_exists('kandagaCollectFilterOptions')) {
    /**
     * Backwards-compatible wrapper for the public search page. The facet engine
     * now lives in includes/catalog-filters.php and reads the same canonical
     * relations as the admin catalogue browser.
     */
    function kandagaCollectFilterOptions(mysqli $conn, array $query): array
    {
        $keyword = kandagaSearchKeywordClause($query);
        $extra = kandagaBibliographyExtraClause($query);
        return kandagaCatalogFacetOptions($conn, $query, kandagaCatalogFilterDefinitions(['aksara', 'bahasa', 'alas_tulis', 'id_lokasi']), [
            'keyword_clause' => $keyword[0],
            'keyword_params' => $keyword[1],
            'keyword_types' => $keyword[2],
            'extra_where' => $extra[0],
            'extra_params' => $extra[1],
            'extra_types' => $extra[2],
        ]);
    }
}

if (!function_exists('kandagaCollectBibliographyStatusOptions')) {
    /**
     * Bibliography facet counts. The bibliography selection itself is excluded
     * from the context so its options remain visible and reversible.
     *
     * @return array{counts:array<string,int>,groups:array<string,array<int,array<string,mixed>>>}
     */
    function kandagaCollectBibliographyStatusOptions(mysqli $conn, array $query): array
    {
        $keyword = kandagaSearchKeywordClause($query);
        $digital = kandagaDigitalAccessFilterCondition($query);
        $counts = kandagaBibliographyStatusCounts($conn, $query, kandagaCatalogFilterDefinitions(['aksara', 'bahasa', 'alas_tulis', 'id_lokasi']), [
            'keyword_clause' => $keyword[0],
            'keyword_params' => $keyword[1],
            'keyword_types' => $keyword[2],
            'extra_where' => $digital[0],
            'extra_params' => $digital[1],
            'extra_types' => $digital[2],
        ]);
        return ['counts' => $counts, 'groups' => kandagaBibliographyStatusOptions($counts)];
    }
}

if (isset($_GET['filter_options'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    try {
        $options = kandagaCollectFilterOptions($conn, $_GET);
        $bibliography = [
            'counts' => [],
            'groups' => ['ringkasan' => [], 'eksklusif' => []],
        ];
        try {
            $bibliography = kandagaCollectBibliographyStatusOptions($conn, $_GET);
        } catch (Throwable $bibError) {
            // Keep the existing facet options usable on older installations.
        }
        echo json_encode([
            'options' => $options,
            'relasi_bibliografi' => $bibliography,
        ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $error) {
        http_response_code(500);
        echo json_encode([
            'options' => [],
            'relasi_bibliografi' => [
                'counts' => [],
                'groups' => ['ringkasan' => [], 'eksklusif' => []],
            ],
            'error' => 'Opsi filter tidak tersedia.',
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$kandagaSearchSubmitToken=is_string($_GET['search_submit']??null) && preg_match('/^[a-f0-9]{32}$/',$_GET['search_submit']) ? $_GET['search_submit'] : null;
unset($_GET['search_submit']);
// --- 1. PENGATURAN PAGINATION ---
$displayOptions = kandagaSearchOptions($_GET);
$perPage = $displayOptions['per_page'];
$viewMode = $displayOptions['view'];
$mobileViewportHint = (($_COOKIE['kandaga_viewport'] ?? '') === 'mobile');
$perPageOptions = $mobileViewportHint ? [16, 50, 100] : [15, 50, 100];
$page = max(1, min(1000000, (int)($_GET['page'] ?? 1)));
foreach (array_keys($_GET) as $key) {
    if (isset($_GET[$key]) && !is_scalar($_GET[$key])) unset($_GET[$key]);
}
foreach (['aksara', 'bahasa', 'alas_tulis', 'id_lokasi'] as $key) {
    if (isset($_GET[$key])) { $value = filter_var($_GET[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]); if ($value) $_GET[$key] = (string)$value; else unset($_GET[$key]); }
}
foreach (['digital_iiif', 'digital_pdf'] as $key) {
    if (isset($_GET[$key]) && (string)$_GET[$key] === '1') $_GET[$key] = '1';
    else unset($_GET[$key]);
}
$_GET['view'] = $viewMode;
$_GET['per_page'] = (string)$perPage;
$start = ($page - 1) * $perPage;

// --- 2. TANGKAP PARAMETER ---
$search_keyword = $_GET['search'] ?? '';
$s_aksara       = $_GET['aksara'] ?? '';
$s_bahasa       = $_GET['bahasa'] ?? '';
$s_alas         = $_GET['alas_tulis'] ?? '';
$s_lembaga      = $_GET['id_lokasi'] ?? '';
$s_relasi       = kandagaCatalogEnumParam($_GET, 'relasi_bibliografi', array_keys(kandagaBibliographyStatusDefinitions()));
$sortOrder      = (isset($_GET['sort']) && $_GET['sort'] == 'asc') ? "ASC" : "DESC";

$digitalSelection = kandagaDigitalAccessFilterParams($_GET);
$hasActiveFilters = !empty($search_keyword) || !empty($s_aksara) || !empty($s_bahasa) || !empty($s_alas) || !empty($s_lembaga)
    || $s_relasi !== '' || $digitalSelection['iiif'] || $digitalSelection['pdf'];
$filterOptions = kandagaCollectFilterOptions($conn, $_GET);

$bibStatusCounts = ['total' => 0];
$bibStatusGroups = kandagaBibliographyStatusOptions($bibStatusCounts);
try {
    $bibFacet = kandagaCollectBibliographyStatusOptions($conn, $_GET);
    $bibStatusCounts = $bibFacet['counts'];
    $bibStatusGroups = $bibFacet['groups'];
} catch (Throwable $e) {
    // Keep the search usable if the relation facet cannot be counted.
}

// --- 3. BANGUN WHERE CLAUSE DINAMIS ---
$conditions = [];
$params = [];
$types = "";

if (!empty($search_keyword)) {
    $conditions[] = "(k.judul LIKE ? OR l.nama_tempat LIKE ? OR l.negara LIKE ? OR k.kode_inventaris LIKE ? OR k.riwayat_naskah LIKE ? OR k.deskripsi_fisik LIKE ? OR k.deskripsi_isi LIKE ? OR k.kata_kunci LIKE ? OR EXISTS (SELECT 1 FROM naskah_aksara na JOIN tb_aksara a ON na.id_aksara = a.id_aksara WHERE na.id_naskah = k.id AND a.nama_aksara LIKE ?) OR EXISTS (SELECT 1 FROM naskah_bahasa nb JOIN tb_bahasa b ON nb.id_bahasa = b.id_bahasa WHERE nb.id_naskah = k.id AND b.nama_bahasa LIKE ?) OR EXISTS (SELECT 1 FROM naskah_alas_tulis nat JOIN tb_alas_tulis at ON nat.id_alas_tulis = at.id_alas_tulis WHERE nat.id_naskah = k.id AND at.nama_alas_tulis LIKE ?))";
    $lk = "%$search_keyword%";
    for($i=0; $i<11; $i++) { $params[] = $lk; $types .= "s"; }
}

if (!empty($s_aksara)) { $conditions[] = "EXISTS (SELECT 1 FROM naskah_aksara WHERE id_naskah = k.id AND id_aksara = ?)"; $params[] = (int)$s_aksara; $types .= "i"; }
if (!empty($s_bahasa)) { $conditions[] = "EXISTS (SELECT 1 FROM naskah_bahasa WHERE id_naskah = k.id AND id_bahasa = ?)"; $params[] = (int)$s_bahasa; $types .= "i"; }
if (!empty($s_alas)) { $conditions[] = "EXISTS (SELECT 1 FROM naskah_alas_tulis WHERE id_naskah = k.id AND id_alas_tulis = ?)"; $params[] = (int)$s_alas; $types .= "i"; }
if (!empty($s_lembaga)) { $conditions[] = "k.id_lokasi = ?"; $params[] = (int)$s_lembaga; $types .= "i"; }

$digitalClause = kandagaDigitalAccessFilterCondition($_GET);
if ($digitalClause[0] !== '') $conditions[] = $digitalClause[0];

if ($s_relasi !== '') {
    $bibCondition = kandagaBibliographyStatusCondition($s_relasi);
    if ($bibCondition[0] !== '') {
        $conditions[] = $bibCondition[0];
        $params = array_merge($params, $bibCondition[1]);
        $types .= $bibCondition[2];
    }
}

$whereClause = !empty($conditions) ? implode(" AND ", $conditions) : "1=1";

// --- 4. HITUNG TOTAL ---
$sqlCount = "SELECT COUNT(*) as total FROM katalog k LEFT JOIN tb_lokasi l ON k.id_lokasi = l.id_lokasi WHERE $whereClause";
$stmtCount = mysqli_prepare($conn, $sqlCount);
if ($types) mysqli_stmt_bind_param($stmtCount, $types, ...$params);
mysqli_stmt_execute($stmtCount);
$totalData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCount))['total'];
$totalPages = (int)ceil($totalData / $perPage);
$page = min($page, max(1, $totalPages));
$start = ($page - 1) * $perPage;

// --- 5. QUERY UTAMA ---
$sqlMain = "SELECT k.*, l.nama_tempat FROM katalog k LEFT JOIN tb_lokasi l ON k.id_lokasi = l.id_lokasi WHERE $whereClause ORDER BY k.tanggal_input $sortOrder, k.id $sortOrder LIMIT ?, ?";
$stmtMain = mysqli_prepare($conn, $sqlMain);
$finalParams = array_merge($params, [$start, $perPage]);
mysqli_stmt_bind_param($stmtMain, $types . "ii", ...$finalParams);
mysqli_stmt_execute($stmtMain);
$result = mysqli_stmt_get_result($stmtMain);

// --- 6. METADATA RINGKAS: SATU QUERY UNTUK SEMUA BARIS HALAMAN INI ---
$rows = [];
while ($rowResult = mysqli_fetch_assoc($result)) { $rows[] = $rowResult; }

$metadataById = [];
if (!empty($rows)) {
    $ids = array_values(array_unique(array_map('intval', array_column($rows, 'id'))));
    $placeholders = implode(', ', array_fill(0, count($ids), '?'));
    $typeMeta = str_repeat('i', count($ids));
    $sqlMeta = "SELECT id_naskah, jenis, nama FROM (
                    SELECT nb.id_naskah, 'bahasa' AS jenis, b.nama_bahasa AS nama
                      FROM naskah_bahasa nb JOIN tb_bahasa b ON b.id_bahasa = nb.id_bahasa
                     WHERE nb.id_naskah IN ($placeholders)
                    UNION ALL
                    SELECT na.id_naskah, 'aksara' AS jenis, a.nama_aksara AS nama
                      FROM naskah_aksara na JOIN tb_aksara a ON a.id_aksara = na.id_aksara
                     WHERE na.id_naskah IN ($placeholders)
                    UNION ALL
                    SELECT nat.id_naskah, 'alas_tulis' AS jenis, m.nama_alas_tulis AS nama
                      FROM naskah_alas_tulis nat JOIN tb_alas_tulis m ON m.id_alas_tulis = nat.id_alas_tulis
                     WHERE nat.id_naskah IN ($placeholders)
                ) AS meta ORDER BY id_naskah, jenis, nama";
    $stmtMeta = mysqli_prepare($conn, $sqlMeta);
    if ($stmtMeta) {
        $metaParams = array_merge($ids, $ids, $ids);
        mysqli_stmt_bind_param($stmtMeta, $typeMeta . $typeMeta . $typeMeta, ...$metaParams);
        mysqli_stmt_execute($stmtMeta);
        $resMeta = mysqli_stmt_get_result($stmtMeta);
        $rawMeta = [];
        while ($m = mysqli_fetch_assoc($resMeta)) {
            $rawMeta[(int)$m['id_naskah']][$m['jenis']][] = $m['nama'];
        }
        mysqli_stmt_close($stmtMeta);

        foreach ($rawMeta as $idMeta => $byJenis) {
            $metadataById[$idMeta] = [
                'bahasa' => !empty($byJenis['bahasa']) ? implode(', ', array_values(array_unique($byJenis['bahasa']))) : '-',
                'aksara' => !empty($byJenis['aksara']) ? implode(', ', array_values(array_unique($byJenis['aksara']))) : '-',
                'alas_tulis' => !empty($byJenis['alas_tulis']) ? implode(', ', array_values(array_unique($byJenis['alas_tulis']))) : '-',
            ];
        }
    }
}

$metaOf = static function (int $id) use ($metadataById): array {
    return $metadataById[$id] ?? ['bahasa' => '-', 'aksara' => '-', 'alas_tulis' => '-'];
};

function tampilkanKategoriModern(array $options, $getParam, $label) {
    if (!empty($options)) {
        $collapseId = "collapse" . str_replace(' ', '', $label);
        echo "<div class='category-header d-flex justify-content-between align-items-center' data-bs-toggle='collapse' data-bs-target='#$collapseId' style='cursor:pointer;'>
                <span>$label</span><i class='fa-solid fa-chevron-down small text-muted'></i>
              </div>";
        echo "<div class='collapse show' id='$collapseId'><ul class='list-group list-group-flush mb-2'>";
        foreach ($options as $option) {
            $nilaiTampil = htmlspecialchars((string)$option['nama'], ENT_QUOTES, 'UTF-8');
            $nilaiKirim  = (int)$option['id'];
            $p = $_GET; $p[$getParam] = $nilaiKirim; $p['page'] = 1;
            $link = "?" . http_build_query($p);
            $isActive = (isset($_GET[$getParam]) && (int)$_GET[$getParam] === $nilaiKirim);
            $activeStyle = $isActive ? 'fw-bold text-primary bg-light' : '';
            echo "<li class='list-group-item $activeStyle'>
                    <a href='$link' class='w-100 d-flex justify-content-between align-items-center' style='text-decoration:none;' title='$nilaiTampil'>
                        <span class='text-truncate pe-2'>$nilaiTampil</span>
                        <span class='badge text-dark rounded-pill shadow-sm'>" . (int)$option['jumlah'] . "</span>
                    </a>
                  </li>";
        } echo "</ul></div>";
    }
}

function tampilkanPilihanFilterMobile($param, $label, array $options, $selected) {
    echo '<div class="mb-3"><label class="small fw-bold text-muted mb-1">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</label><select name="' . htmlspecialchars($param, ENT_QUOTES, 'UTF-8') . '" class="form-select form-select-sm">';
    echo '<option value="">Semua</option>';
    foreach ($options as $option) {
        $value = (string)$option['id'];
        echo '<option value="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"' . ((string)$selected === $value ? ' selected' : '') . '>' . htmlspecialchars((string)$option['nama'], ENT_QUOTES, 'UTF-8') . ' (' . (int)$option['jumlah'] . ')</option>';
    }
    echo '</select></div>';
}

function tampilkanRelasiBibliografiModern(array $groups, array $counts, string $param, string $selected) {
    $collapseId = 'collapseRelasiBibliografi';
    echo "<div class='category-header d-flex justify-content-between align-items-center' data-bs-toggle='collapse' data-bs-target='#$collapseId' style='cursor:pointer;'>
            <span>Relasi Bibliografi</span><i class='fa-solid fa-chevron-down small text-muted'></i>
          </div>";
    echo "<div class='collapse show' id='$collapseId'><ul class='list-group list-group-flush mb-2'>";

    $p = $_GET; unset($p[$param]); $p['page'] = 1;
    $link = '?' . http_build_query($p);
    $activeStyle = $selected === '' ? 'fw-bold text-primary bg-light' : '';
    $total = (int)($counts['total'] ?? 0);
    echo "<li class='list-group-item $activeStyle'>
            <a href='$link' class='w-100 d-flex justify-content-between align-items-center' style='text-decoration:none;'>
                <span class='text-truncate pe-2'>Semua naskah</span>
                <span class='badge text-dark rounded-pill shadow-sm'>" . number_format($total) . "</span>
            </a>
          </li>";

    $sections = ['ringkasan' => 'Ringkasan', 'eksklusif' => 'Eksklusif'];
    foreach ($sections as $key => $label) {
        if (empty($groups[$key])) continue;
        echo "<li class='list-group-item bg-light small fw-bold text-muted py-1'>$label</li>";
        foreach ($groups[$key] as $option) {
            $value = (string)$option['id'];
            $nilaiTampil = htmlspecialchars((string)$option['nama'], ENT_QUOTES, 'UTF-8');
            $note = htmlspecialchars((string)($option['note'] ?? ''), ENT_QUOTES, 'UTF-8');
            $p = $_GET; $p[$param] = $value; $p['page'] = 1;
            $link = '?' . http_build_query($p);
            $isActive = $selected === $value;
            $activeStyle = $isActive ? 'fw-bold text-primary bg-light' : '';
            echo "<li class='list-group-item $activeStyle'>
                    <a href='$link' class='w-100 d-flex justify-content-between align-items-center' style='text-decoration:none;' title='$note'>
                        <span class='text-truncate pe-2'>$nilaiTampil</span>
                        <span class='badge text-dark rounded-pill shadow-sm'>" . number_format((int)$option['jumlah']) . "</span>
                    </a>
                  </li>";
        }
    }
    echo "<li class='list-group-item small text-muted border-0 pb-0'>Ringkasan boleh tumpang tindih; empat status eksklusif berjumlah total naskah.</li>";
    echo "</ul></div>";
}

function tampilkanPilihanRelasiBibliografiMobile(array $groups, array $counts, string $param, string $selected) {
    echo '<div class="mb-3"><label class="small fw-bold text-muted mb-1">Relasi Bibliografi</label><select name="' . htmlspecialchars($param, ENT_QUOTES, 'UTF-8') . '" class="form-select form-select-sm">';
    echo '<option value="">Semua naskah (' . number_format((int)($counts['total'] ?? 0)) . ')</option>';
    $sections = ['ringkasan' => 'Ringkasan', 'eksklusif' => 'Eksklusif'];
    foreach ($sections as $key => $label) {
        if (empty($groups[$key])) continue;
        echo '<optgroup label="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '">';
        foreach ($groups[$key] as $option) {
            $value = (string)$option['id'];
            echo '<option value="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"' . ($selected === $value ? ' selected' : '') . '>' . htmlspecialchars((string)$option['nama'], ENT_QUOTES, 'UTF-8') . ' (' . number_format((int)$option['jumlah']) . ')</option>';
        }
        echo '</optgroup>';
    }
    echo '</select></div>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Pencarian Naskah - KANDAGA</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="robots" content="noindex,follow">
    <?php $seoType = 'search'; $seoTitle = 'Pencarian Naskah — KANDAGA'; $seoDescription = 'Telusuri katalog manuskrip Sunda berdasarkan judul, bahasa, aksara, lokasi, relasi bibliografi, dan metadata lainnya.'; $seoUrl = BASE_URL . '/search'; include __DIR__ . '/includes/seo-meta.php'; ?>
    <link rel="stylesheet" href="<?= BASE_URL; ?>/assets/bootstrap/css/bootstrap.min.css?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="stylesheet" href="<?= BASE_URL; ?>/assets/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL; ?>/assets/css/style-search.css?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>">
    <style>.card-img-top { height: 180px; object-fit: cover; }</style>
<?php include __DIR__ . '/includes/module-head.php'; ?>
<script>
(function () {
    var mobile = window.matchMedia && window.matchMedia('(max-width: 767.98px)').matches;
    var params = new URLSearchParams(window.location.search);
    if (mobile && !params.has('per_page')) {
        params.set('per_page', '16');
        params.set('page', '1');
        window.location.replace(window.location.pathname + '?' + params.toString());
    }
})();
</script>
</head>

<body class="kandaga-module kandaga-search">
    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <?php
    $headerHidden = [];
    foreach ($_GET as $key => $value) {
        if (in_array($key, ['search', 'page'], true) || !is_scalar($value)) continue;
        $headerHidden[$key] = (string)$value;
    }
    $headerHidden['search_submit'] = bin2hex(random_bytes(16));

    ob_start();
    $activeFilters = ['search' => 'Keyword', 'aksara' => 'Aksara', 'bahasa' => 'Bahasa', 'alas_tulis' => 'Bahan', 'id_lokasi' => 'Lembaga', 'relasi_bibliografi' => 'Relasi bibliografi', 'digital_iiif' => 'Akses digital', 'digital_pdf' => 'Akses digital'];
    foreach ($activeFilters as $key => $label) {
        if (!empty($_GET[$key])) {
            $val = (string)$_GET[$key];
            if ($key == 'id_lokasi') { $id = (int)$val; $get = mysqli_query($conn, "SELECT nama_tempat FROM tb_lokasi WHERE id_lokasi = $id"); $val = mysqli_fetch_assoc($get)['nama_tempat'] ?? 'Lokasi'; }
            elseif ($key == 'aksara') { $id = (int)$val; $get = mysqli_query($conn, "SELECT nama_aksara FROM tb_aksara WHERE id_aksara = $id"); $val = mysqli_fetch_assoc($get)['nama_aksara'] ?? 'Aksara'; }
            elseif ($key == 'bahasa') { $id = (int)$val; $get = mysqli_query($conn, "SELECT nama_bahasa FROM tb_bahasa WHERE id_bahasa = $id"); $val = mysqli_fetch_assoc($get)['nama_bahasa'] ?? 'Bahasa'; }
            elseif ($key == 'alas_tulis') { $id = (int)$val; $get = mysqli_query($conn, "SELECT nama_alas_tulis FROM tb_alas_tulis WHERE id_alas_tulis = $id"); $val = mysqli_fetch_assoc($get)['nama_alas_tulis'] ?? 'Bahan'; }
            elseif ($key === 'relasi_bibliografi') {
                $definitions = kandagaBibliographyStatusDefinitions();
                if (!isset($definitions[$val])) continue;
                $val = $definitions[$val]['label'];
            }
            elseif ($key === 'digital_iiif') $val = 'IIIF';
            elseif ($key === 'digital_pdf') $val = 'PDF';

            $val = htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
            $tmp = $_GET; unset($tmp[$key]); $tmp['page'] = 1;
            $remLink = "?" . http_build_query($tmp);
            echo "<span class='filter-badge me-2 mb-2'>$label: <strong>$val</strong> <a href='$remLink'><i class='fa-solid fa-circle-xmark'></i></a></span>";
        }
    }
    $searchHeroChips = ob_get_clean();

    kandagaSearchHero(BASE_URL . '/search.php', (string)$search_keyword, $headerHidden, $searchHeroChips);
    ?>

    <div class="container mb-5 mt-4">
        <div class="row">
            <div class="col-md-3">
                <button class="btn btn-outline-primary w-100 d-md-none mb-3" type="button" data-bs-toggle="modal" data-bs-target="#searchFiltersModal" data-bs-backdrop="static" data-bs-keyboard="false"><i class="fa-solid fa-sliders me-2"></i>Kategori dan filter</button>
                <div id="searchCategoryPanel" class="collapse d-md-block bg-white rounded-lg shadow-sm border p-2 mb-4 sticky-top" style="top: 20px;">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                        <span class="fw-bold small">KATEGORI</span>
                        <?php if ($hasActiveFilters): ?><a href="<?= htmlspecialchars(kandagaSearchLink($_GET, ['page' => 1], ['search', 'aksara', 'bahasa', 'alas_tulis', 'id_lokasi', 'relasi_bibliografi', 'digital_iiif', 'digital_pdf']), ENT_QUOTES, 'UTF-8') ?>" class="text-danger small fw-bold">Reset</a><?php endif; ?>
                    </div>
                    <ul class="list-group list-group-flush">
                        <?php
                        tampilkanKategoriModern($filterOptions['id_lokasi'], 'id_lokasi', 'Penyimpan');
                        tampilkanKategoriModern($filterOptions['alas_tulis'], 'alas_tulis', 'Alas Tulis');
                        tampilkanKategoriModern($filterOptions['aksara'], 'aksara', 'Aksara');
                        tampilkanKategoriModern($filterOptions['bahasa'], 'bahasa', 'Bahasa');
                        tampilkanRelasiBibliografiModern($bibStatusGroups, $bibStatusCounts, 'relasi_bibliografi', $s_relasi);
                        ?>
                    </ul>
                </div>
            </div>

            <div class="modal fade" id="searchFiltersModal" tabindex="-1" role="dialog" aria-labelledby="searchFiltersModalTitle" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false" data-options-url="<?= BASE_URL ?>/search.php">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="searchFiltersModalTitle"><i class="fa-solid fa-sliders me-2"></i>Kategori dan filter</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Batal"></button>
                        </div>
                        <form action="<?= BASE_URL ?>/search.php" method="GET">
                            <div class="modal-body">
                                <input type="hidden" name="search" value="<?= htmlspecialchars((string)$search_keyword, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="per_page" value="<?= (int)$perPage ?>">
                                <input type="hidden" name="sort" value="<?= htmlspecialchars(strtolower($sortOrder), ENT_QUOTES, 'UTF-8') ?>">
                                <?php
                                tampilkanPilihanFilterMobile('id_lokasi', 'Penyimpan', $filterOptions['id_lokasi'], $s_lembaga);
                                tampilkanPilihanFilterMobile('alas_tulis', 'Alas Tulis', $filterOptions['alas_tulis'], $s_alas);
                                tampilkanPilihanFilterMobile('aksara', 'Aksara', $filterOptions['aksara'], $s_aksara);
                                tampilkanPilihanFilterMobile('bahasa', 'Bahasa', $filterOptions['bahasa'], $s_bahasa);
                                tampilkanPilihanRelasiBibliografiMobile($bibStatusGroups, $bibStatusCounts, 'relasi_bibliografi', $s_relasi);
                                ?>
                                <div class="mb-3">
                                    <label class="small fw-bold text-muted mb-2">Akses digital</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="digital_iiif" value="1" id="filterDigitalIiif" <?= $digitalSelection['iiif'] ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="filterDigitalIiif"><i class="fa-solid fa-images me-1" aria-hidden="true"></i> Memiliki gambar IIIF</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="digital_pdf" value="1" id="filterDigitalPdf" <?= $digitalSelection['pdf'] ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="filterDigitalPdf"><i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i> Memiliki PDF</label>
                                    </div>
                                    <small class="form-text text-muted">Centang keduanya untuk naskah yang memiliki IIIF atau PDF.</small>
                                </div>
                            </div>
                            <div class="modal-footer justify-content-between">
                                <a href="<?= htmlspecialchars(kandagaSearchLink($_GET, ['page' => 1], ['search', 'aksara', 'bahasa', 'alas_tulis', 'id_lokasi', 'relasi_bibliografi', 'digital_iiif', 'digital_pdf']), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-link text-danger">Reset</a>
                                <div><button type="button" class="btn btn-light me-2" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Terapkan</button></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-9">
                <div class="search-results-toolbar mb-3">
                    <div class="search-view-toggle btn-group btn-group-sm" role="group" aria-label="Mode tampilan hasil">
                        <a href="<?= htmlspecialchars(kandagaSearchLink($_GET, ['view' => 'thumbnail', 'page' => $page]), ENT_QUOTES, 'UTF-8') ?>" class="btn <?= $viewMode === 'thumbnail' ? 'btn-primary' : 'btn-outline-primary' ?>" <?= $viewMode === 'thumbnail' ? 'aria-current="true"' : '' ?>><i class="fa-solid fa-table-cells-large me-1" aria-hidden="true"></i> Thumbnail</a>
                        <a href="<?= htmlspecialchars(kandagaSearchLink($_GET, ['view' => 'list', 'page' => $page]), ENT_QUOTES, 'UTF-8') ?>" class="btn <?= $viewMode === 'list' ? 'btn-primary' : 'btn-outline-primary' ?>" <?= $viewMode === 'list' ? 'aria-current="true"' : '' ?>><i class="fa-solid fa-list me-1" aria-hidden="true"></i> List</a>
                    </div>
                    <form action="<?= BASE_URL ?>/search.php" method="GET" class="search-display-form">
                        <?php foreach ($_GET as $key => $value): ?>
                            <?php if (!in_array($key, ['sort', 'per_page', 'page'], true)): ?>
                                <input type="hidden" name="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <input type="hidden" name="page" value="1">
                        <div class="search-select-group">
                            <label for="searchPerPage">Per halaman:</label>
                            <select id="searchPerPage" name="per_page" class="form-select form-select-sm" onchange="this.form.submit()">
                                <?php foreach ($perPageOptions as $size): ?>
                                    <option value="<?= $size ?>" <?= $perPage === $size ? 'selected' : '' ?>><?= $size ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="search-select-group">
                            <label for="searchSort">Urutkan:</label>
                            <select id="searchSort" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="desc" <?= $sortOrder === 'DESC' ? 'selected' : '' ?>>Terbaru</option>
                                <option value="asc" <?= $sortOrder === 'ASC' ? 'selected' : '' ?>>Terlama</option>
                            </select>
                        </div>
                        <noscript><button type="submit" class="btn btn-sm btn-primary">Terapkan</button></noscript>
                    </form>
                </div>
                <p class="small text-muted mb-3" role="status">Menampilkan <?= $totalData > 0 ? $start + 1 : 0 ?>–<?= min($start + $perPage, (int)$totalData) ?> dari <?= (int)$totalData ?> naskah.</p>

                <div class="row">
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $row):
                            $idNaskah = (int)$row['id'];
                            $img = htmlspecialchars(kandagaImageUrl($row), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                            $judul = htmlspecialchars((string)$row['judul'], ENT_QUOTES, 'UTF-8');
                            $kode = htmlspecialchars((string)($row['kode_inventaris'] ?? ''), ENT_QUOTES, 'UTF-8');
                            $lokasi = htmlspecialchars((string)($row['nama_tempat'] ?? 'Lokasi Tidak Diketahui'), ENT_QUOTES, 'UTF-8');
                            $meta = $metaOf($idNaskah);
                            $alas_tulis_tampil = htmlspecialchars($meta['alas_tulis'], ENT_QUOTES, 'UTF-8');
                            $digital_indicator = kandagaDigitalAccessIndicatorMarkup($row, $idNaskah);
                            $hovercardId = 'naskah-hovercard-' . $idNaskah;
                            $hovercard = '<div class="kandaga-hovercard" id="' . $hovercardId . '" role="tooltip" aria-hidden="true">'
                                . '<div class="kandaga-hovercard__head">'
                                . '<img src="' . $img . '" alt="" loading="lazy"' . kandagaImageFallbackAttribute() . '>'
                                . '<div class="kandaga-hovercard__title"><strong>' . $judul . '</strong><span>' . $kode . '</span></div>'
                                . '</div>'
                                . '<dl class="kandaga-hovercard__meta">'
                                . '<div><dt>Lokasi</dt><dd>' . $lokasi . '</dd></div>'
                                . '<div><dt>Bahasa</dt><dd>' . htmlspecialchars($meta['bahasa'], ENT_QUOTES, 'UTF-8') . '</dd></div>'
                                . '<div><dt>Aksara</dt><dd>' . htmlspecialchars($meta['aksara'], ENT_QUOTES, 'UTF-8') . '</dd></div>'
                                . '<div><dt>Alas tulis</dt><dd>' . $alas_tulis_tampil . '</dd></div>'
                                . '<div><dt>Akses digital</dt><dd>' . $digital_indicator . '</dd></div>'
                                . '</dl>'
                                . '</div>';
                        ?>
                            <?php if ($viewMode === 'list'): ?>
                                <div class="col-12 mb-3 kandaga-result-item" data-kandaga-hovercard="<?= $hovercardId ?>">
                                    <article class="card search-list-card shadow-sm">
                                        <div class="search-list-layout">
                                            <a class="search-list-image-link" href="<?= BASE_URL ?>/detail.php?id=<?= $idNaskah ?>" tabindex="-1" aria-hidden="true"><img src="<?= $img ?>" alt="" class="search-list-image" loading="lazy"<?= kandagaImageFallbackAttribute() ?>></a>
                                            <div class="search-list-body">
                                                <h6 class="card-title search-list-title"><a href="<?= BASE_URL ?>/detail.php?id=<?= $idNaskah ?>"><?= $judul ?></a></h6>
                                                <p class="small text-muted mb-2"><i class="fa-solid fa-university me-1" aria-hidden="true"></i><?= $lokasi ?></p>
                                                <div class="search-list-metadata small">
                                                    <span class="text-primary fw-bold"><?= $kode ?></span>
                                                    <span class="text-muted search-material-meta"><i class="fa-solid fa-scroll me-1" aria-hidden="true"></i><?= $alas_tulis_tampil ?><?= $digital_indicator ?></span>
                                                </div>
                                            </div>
                                            <div class="search-list-actions"><?= kandagaBookmarkButton($idNaskah, $row['judul']) ?></div>
                                        </div>
                                    </article>
                                    <?= $hovercard ?>
                                </div>
                            <?php else: ?>
                            <div class="col-6 col-md-4 mb-4 kandaga-result-item" data-kandaga-hovercard="<?= $hovercardId ?>">
                                <div class="card card-naskah shadow-sm h-100">
                                    <div class="search-card-image-wrap"><a href="<?= BASE_URL ?>/detail.php?id=<?= $idNaskah ?>" aria-label="Buka detail <?= $judul ?>"><img src="<?= $img; ?>" class="card-img-top" alt="<?= $judul ?>" loading="lazy"<?= kandagaImageFallbackAttribute() ?>></a><div class="search-card-actions"><?= kandagaBookmarkButton($idNaskah, $row['judul']) ?></div></div>
                                    <div class="card-body p-3">
                                        <h6 class="card-title text-truncate"><a class="text-dark" href="<?= BASE_URL ?>/detail.php?id=<?= $idNaskah ?>"><?= $judul ?></a></h6>
                                        <p class="small text-muted mb-2"><i class="fa-solid fa-university me-1"></i><?= $lokasi ?></p>
                                        <div class="search-card-metadata">
                                            <span class="small text-primary fw-bold search-card-code"><?= $kode ?></span>
                                            <span class="small text-muted search-material-meta"><i class="fa-solid fa-scroll me-1" aria-hidden="true"></i><?= $alas_tulis_tampil ?><?= $digital_indicator ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?= $hovercard ?>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5"><p class="text-muted">Tidak ditemukan naskah.</p></div>
                    <?php endif; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php
                        $range = 2;
                        $prevParams = $_GET; $prevParams['page'] = $page - 1;
                        ?>
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?= http_build_query($prevParams) ?>">«</a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++):
                            if ($i == 1 || $i == $totalPages || ($i >= $page - $range && $i <= $page + $range)):
                                $pg = $_GET; $pg['page'] = $i;
                        ?>
                            <li class="page-item <?= ($page == $i) ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?= http_build_query($pg); ?>"><?= $i; ?></a>
                            </li>
                        <?php elseif ($i == $page - $range - 1 || $i == $page + $range + 1): ?>
                            <li class="page-item disabled"><a class="page-link">...</a></li>
                        <?php endif; endfor; ?>
                        <?php
                        $nextParams = $_GET; $nextParams['page'] = $page + 1;
                        ?>
                        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?= http_build_query($nextParams) ?>">»</a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php include __DIR__ . '/includes/footer.php'; ?>
    <script src="<?= BASE_URL; ?>/assets/js/jquery-3.6.0.min.js"></script>
    <script src="<?= BASE_URL; ?>/assets/bootstrap/js/bootstrap.bundle.min.js?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= BASE_URL; ?>/assets/js/search-hovercard.js?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>"></script>
    <script src="<?= BASE_URL; ?>/assets/js/search-filter-options.js?v=<?= htmlspecialchars(kandagaVersion(), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
