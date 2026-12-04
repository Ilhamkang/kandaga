<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/includes/request.php';
require_once __DIR__ . '/includes/ownership.php';
kandagaAuthorize(false);
require_once ROOT_PATH . '/includes/catalog-filters.php';
require_once ROOT_PATH . '/includes/access-options.php';
require_once ROOT_PATH . '/includes/digital-access.php';

if (!function_exists('kandagaTampilTableReady')) {
    function kandagaTampilTableReady(mysqli $conn, string $table): bool
    {
        static $ready = [];
        if (array_key_exists($table, $ready)) return $ready[$table];
        $stmt = $conn->prepare('SELECT COUNT(*) AS n FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        if (!$stmt) return $ready[$table] = false;
        $stmt->bind_param('s', $table);
        $stmt->execute();
        $ready[$table] = (int)$stmt->get_result()->fetch_assoc()['n'] === 1;
        $stmt->close();
        return $ready[$table];
    }
}

if (!function_exists('kandagaTampilText')) {
    function kandagaTampilText(array $query, string $key, int $max = 120): string
    {
        $value = $query[$key] ?? '';
        if (!is_scalar($value)) return '';
        return mb_substr(trim((string)$value), 0, $max, 'UTF-8');
    }
}

if (!function_exists('kandagaTampilOptions')) {
    /** Fetch static option lists: SELECT must alias val, nama and jumlah. */
    function kandagaTampilOptions(mysqli $conn, string $sql): array
    {
        $stmt = $conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->execute();
        $out = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $out[] = [
                'val' => (string)($row['val'] ?? ''),
                'nama' => (string)($row['nama'] ?? ''),
                'jumlah' => array_key_exists('jumlah', $row) ? (int)$row['jumlah'] : null,
            ];
        }
        $stmt->close();
        return $out;
    }
}

if (!function_exists('kandagaTampilLink')) {
    function kandagaTampilLink(array $state, array $changes = [], array $remove = []): string
    {
        foreach ($remove as $key) unset($state[$key]);
        unset($state['page'], $state['p']);
        $state = array_replace($state, $changes);
        foreach ($state as $key => $value) {
            if ($value === '' || $value === null || $value === 0 || $value === 'all') unset($state[$key]);
        }
        return 'index.php?' . http_build_query(['page' => 'tampil-naskah'] + $state, '', '&', PHP_QUERY_RFC3986);
    }
}

if (!function_exists('kandagaTampilSelect')) {
    function kandagaTampilSelect(string $name, string $label, array $options, $selected, string $empty = 'Semua'): string
    {
        $esc = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $id = 'kt-' . preg_replace('/[^a-z0-9_-]/i', '', $name);
        $html = '<div><label class="form-label small fw-semibold mb-1" for="' . $esc($id) . '">' . $esc($label) . '</label>'
            . '<select id="' . $esc($id) . '" name="' . $esc($name) . '" class="form-select form-select-sm">'
            . ($empty === '' ? '' : '<option value="">' . $esc($empty) . '</option>');
        foreach ($options as $option) {
            $value = (string)($option['val'] ?? '');
            $nama = (string)($option['nama'] ?? '');
            $jumlah = $option['jumlah'] ?? null;
            $suffix = $jumlah === null ? '' : ' (' . (int)$jumlah . ')';
            $html .= '<option value="' . $esc($value) . '"' . ((string)$selected === $value ? ' selected' : '') . '>' . $esc($nama . $suffix) . '</option>';
        }
        return $html . '</select></div>';
    }
}

if (!function_exists('kandagaTampilChip')) {
    function kandagaTampilChip(string $label, string $value, string $href): string
    {
        $esc = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<span class="katalog-chip badge rounded-pill">' . $esc($label) . ': <strong>' . $esc($value) . '</strong>'
            . '<a href="' . $esc($href) . '" aria-label="Hapus filter ' . $esc($label) . '"><i class="fa-solid fa-xmark ms-1" aria-hidden="true"></i></a></span>';
    }
}

if (!function_exists('kandagaTampilMetadata')) {
    /**
     * One metadata query for the whole page, instead of a correlated subquery
     * per table row. Only saved canonical relations are read here.
     */
    function kandagaTampilMetadata(
        mysqli $conn,
        array $ids,
        bool $bibReady,
        bool $structureReady,
        bool $identifierReady,
        bool $historyReady
    ): array {
        $out = [];
        if ($ids === []) return $out;

        $unions = [];
        $params = [];
        $types = '';
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $addUnion = static function (string $sql) use (&$unions, &$params, &$types, $ids): void {
            $unions[] = $sql;
            $params = array_merge($params, $ids);
            $types .= str_repeat('i', count($ids));
        };
        $addUnion("SELECT nb.id_naskah, CONVERT('bahasa' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS jenis, CONVERT(b.nama_bahasa USING utf8mb4) COLLATE utf8mb4_unicode_ci AS nama FROM naskah_bahasa nb JOIN tb_bahasa b ON b.id_bahasa = nb.id_bahasa WHERE nb.id_naskah IN ($placeholders)");
        $addUnion("SELECT na.id_naskah, CONVERT('aksara' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS jenis, CONVERT(a.nama_aksara USING utf8mb4) COLLATE utf8mb4_unicode_ci AS nama FROM naskah_aksara na JOIN tb_aksara a ON a.id_aksara = na.id_aksara WHERE na.id_naskah IN ($placeholders)");
        $addUnion("SELECT nm.id_naskah, CONVERT('alas_tulis' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS jenis, CONVERT(m.nama_alas_tulis USING utf8mb4) COLLATE utf8mb4_unicode_ci AS nama FROM naskah_alas_tulis nm JOIN tb_alas_tulis m ON m.id_alas_tulis = nm.id_alas_tulis WHERE nm.id_naskah IN ($placeholders)");
        if ($bibReady) {
            $addUnion("SELECT nbi.id_naskah, CONVERT('bibliografi' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS jenis, CONVERT(bib.judul USING utf8mb4) COLLATE utf8mb4_unicode_ci AS nama FROM naskah_bibliografi nbi JOIN tb_bibliografi bib ON bib.id = nbi.id_bibliografi WHERE nbi.id_naskah IN ($placeholders)");
        }
        if ($identifierReady) {
            $addUnion("SELECT i.id_naskah, CONVERT('identifier' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS jenis, CONVERT(CONCAT(i.scheme, ': ', i.identifier_value) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS nama FROM katalog_identifiers i WHERE i.id_naskah IN ($placeholders)");
        }

        $stmt = $conn->prepare('SELECT id_naskah, jenis, nama FROM (' . implode(' UNION ALL ', $unions) . ') AS kmeta ORDER BY id_naskah, jenis, nama');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            mysqli_stmt_execute($stmt);
            foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                $id = (int)$row['id_naskah'];
                $out[$id]['labels'][$row['jenis']][] = (string)$row['nama'];
            }
            $stmt->close();
        }

        $structureSelect = $structureReady ? 's.record_type, s.parent_id, s.unit_label,' : "'' AS record_type, NULL AS parent_id, '' AS unit_label,";
        $identifierCount = $identifierReady ? '(SELECT COUNT(*) FROM katalog_identifiers ki WHERE ki.id_naskah = k.id)' : '0';
        $historyCount = $historyReady ? '(SELECT COUNT(*) FROM katalog_location_history kh WHERE kh.id_naskah = k.id)' : '0';
        $joinStructure = $structureReady ? 'LEFT JOIN katalog_structure s ON s.id_naskah = k.id' : '';
        $flagStmt = $conn->prepare("SELECT k.id, $structureSelect $identifierCount AS identifier_count, $historyCount AS history_count FROM katalog k $joinStructure WHERE k.id IN ($placeholders)");
        if ($flagStmt) {
            mysqli_stmt_bind_param($flagStmt, str_repeat('i', count($ids)), ...$ids);
            mysqli_stmt_execute($flagStmt);
            foreach ($flagStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                $out[(int)$row['id']]['flags'] = [
                    'record_type' => (string)($row['record_type'] ?? ''),
                    'parent_id' => ($row['parent_id'] === null ? null : (int)$row['parent_id']),
                    'unit_label' => (string)($row['unit_label'] ?? ''),
                    'identifier_count' => (int)$row['identifier_count'],
                    'history_count' => (int)$row['history_count'],
                ];
            }
            $flagStmt->close();
        }
        return $out;
    }
}

// --- State: only canonical catalogue dimensions, never importer staging data.
$raw = [];
foreach ($_GET as $key => $value) if (is_scalar($value)) $raw[$key] = (string)$value;

$definitions = kandagaCatalogFilterDefinitions();
$state = [];
foreach ($definitions as $param => $definition) $state[$param] = kandagaCatalogIntParam($raw, $param);
$state['search'] = kandagaTampilText($raw, 'search', 150);
$state['negara'] = kandagaTampilText($raw, 'negara', 120);
$state['record_type'] = kandagaCatalogEnumParam($raw, 'record_type', ['induk', 'unit']);
$state['parent'] = kandagaCatalogEnumParam($raw, 'parent', ['yes', 'no']);
$state['identifier_scheme'] = kandagaTampilText($raw, 'identifier_scheme', 64);
$state['location_kind'] = kandagaTampilText($raw, 'location_kind', 32);
$state['location_certainty'] = kandagaCatalogEnumParam($raw, 'location_certainty', ['pasti', 'kemungkinan', 'dugaan', 'belum_diketahui']);
$state['location_place'] = kandagaTampilText($raw, 'location_place', 120);
$state['status_arsip_digital'] = kandagaCatalogEnumParam($raw, 'status_arsip_digital', array_keys(kandagaDigitalStatusOptions()));
$state['mode_akses_fisik'] = kandagaCatalogEnumParam($raw, 'mode_akses_fisik', array_keys(kandagaAccessModeOptions()));
$state['digital_link'] = kandagaCatalogEnumParam($raw, 'digital_link', ['ada', 'tidak_ada']);
$state['bib_kategori'] = kandagaTampilText($raw, 'bib_kategori', 40);
$state['bib_tipe'] = kandagaCatalogEnumParam($raw, 'bib_tipe', ['buku', 'jurnal']);
$bibTahun = filter_var($raw['bib_tahun'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => 2100]]);
$state['bib_tahun'] = $bibTahun === false ? '' : (int)$bibTahun;
$state['relasi_bibliografi'] = kandagaCatalogEnumParam($raw, 'relasi_bibliografi', array_keys(kandagaBibliographyStatusDefinitions()));
$kuratorValue = filter_var($raw['kurator'] ?? '', FILTER_VALIDATE_INT);
$state['kurator'] = ($kuratorValue !== false && ((int)$kuratorValue === -1 || (int)$kuratorValue >= 1)) ? (int)$kuratorValue : 0;
$state['scope'] = kandagaCatalogEnumParam($raw, 'scope', ['all', 'mine']) ?: 'all';
$state['date_field'] = kandagaCatalogEnumParam($raw, 'date_field', ['tanggal_input', 'tanggal_update']) ?: 'tanggal_input';
$state['tanggal_dari'] = kandagaCatalogDateParam($raw, 'tanggal_dari');
$state['tanggal_sampai'] = kandagaCatalogDateParam($raw, 'tanggal_sampai');
$state['penginput'] = kandagaTampilText($raw, 'penginput', 120);
$state['penyunting'] = kandagaTampilText($raw, 'penyunting', 120);
$state['sort'] = kandagaCatalogEnumParam($raw, 'sort', ['id_desc', 'id_asc', 'judul_asc', 'judul_desc', 'tanggal_input_desc', 'tanggal_input_asc', 'tanggal_update_desc']) ?: 'id_desc';
$perPage = filter_var($raw['per_page'] ?? 20, FILTER_VALIDATE_INT);
$state['per_page'] = in_array((int)$perPage, [10, 20, 50, 100], true) ? (int)$perPage : 20;
$pageNo = max(1, (int)($raw['p'] ?? 1));

$structureReady = kandagaTampilTableReady($conn, 'katalog_structure');
$identifierReady = kandagaTampilTableReady($conn, 'katalog_identifiers');
$historyReady = kandagaTampilTableReady($conn, 'katalog_location_history');
$bibReady = kandagaTampilTableReady($conn, 'tb_bibliografi') && kandagaTampilTableReady($conn, 'naskah_bibliografi');
$accessReady = kandagaAccessSchemaReady($conn);
if (!$structureReady) { $state['record_type'] = ''; $state['parent'] = ''; }
if (!$identifierReady) $state['identifier_scheme'] = '';
if (!$historyReady) { $state['location_kind'] = ''; $state['location_certainty'] = ''; $state['location_place'] = ''; }
if (!$bibReady) { $state['bibliografi'] = 0; $state['bib_kategori'] = ''; $state['bib_tipe'] = ''; $state['bib_tahun'] = ''; $state['relasi_bibliografi'] = ''; unset($definitions['bibliografi']); }
if (!$accessReady) { $state['status_arsip_digital'] = ''; $state['mode_akses_fisik'] = ''; }

$sessionUser = kandagaManuscriptSessionUser($conn);
$username = (string)($sessionUser['username'] ?? ($_SESSION['username'] ?? ''));
$userId = (int)($sessionUser['id'] ?? ($_SESSION['admin_id'] ?? 0));
$isAdmin = (string)($sessionUser['role'] ?? ($_SESSION['role'] ?? '')) === 'admin';

// Non-facet conditions are shared by the result query and by contextual facets.
$filterSql = '';
$filterParams = [];
$filterTypes = '';
$addFilter = static function (string $clause, string $bindTypes = '', ...$values) use (&$filterSql, &$filterParams, &$filterTypes): void {
    $filterSql .= ($filterSql === '' ? '' : ' AND ') . '(' . $clause . ')';
    $filterParams = array_merge($filterParams, $values);
    $filterTypes .= $bindTypes;
};

if ($state['scope'] === 'mine' && $sessionUser && $username !== '') {
    if ($isAdmin) {
        $addFilter('EXISTS (SELECT 1 FROM tb_kurasi_koleksi sk WHERE sk.id_lokasi = k.id_lokasi AND sk.id_user = ?) OR k.penginput_awal = ? OR k.penyunting_terakhir = ?', 'iss', $userId, $username, $username);
    } else {
        $addFilter('EXISTS (SELECT 1 FROM tb_kurasi_koleksi sk WHERE sk.id_lokasi = k.id_lokasi AND sk.id_user = ?) OR (NOT EXISTS (SELECT 1 FROM tb_kurasi_koleksi sn WHERE sn.id_lokasi = k.id_lokasi) AND (k.penginput_awal = ? OR k.penyunting_terakhir = ?))', 'iss', $userId, $username, $username);
    }
}
if ($state['negara'] !== '') $addFilter('l.negara = ?', 's', $state['negara']);
if ($state['record_type'] !== '') $addFilter('EXISTS (SELECT 1 FROM katalog_structure st WHERE st.id_naskah = k.id AND st.record_type = ?)', 's', $state['record_type']);
if ($state['parent'] === 'yes') $addFilter('EXISTS (SELECT 1 FROM katalog_structure sp WHERE sp.id_naskah = k.id AND sp.parent_id IS NOT NULL)');
if ($state['parent'] === 'no') $addFilter('NOT EXISTS (SELECT 1 FROM katalog_structure sp WHERE sp.id_naskah = k.id AND sp.parent_id IS NOT NULL)');
if ($state['identifier_scheme'] !== '') $addFilter('EXISTS (SELECT 1 FROM katalog_identifiers si WHERE si.id_naskah = k.id AND si.scheme = ?)', 's', $state['identifier_scheme']);
if ($state['location_kind'] !== '') $addFilter('EXISTS (SELECT 1 FROM katalog_location_history hk WHERE hk.id_naskah = k.id AND hk.location_kind = ?)', 's', $state['location_kind']);
if ($state['location_certainty'] !== '') $addFilter('EXISTS (SELECT 1 FROM katalog_location_history hc WHERE hc.id_naskah = k.id AND hc.certainty = ?)', 's', $state['location_certainty']);
if ($state['location_place'] !== '') {
    $term = kandagaCatalogLikeTerm($state['location_place']);
    $addFilter("EXISTS (SELECT 1 FROM katalog_location_history hp WHERE hp.id_naskah = k.id AND (hp.place_name LIKE ? ESCAPE '=' OR hp.district LIKE ? ESCAPE '=' OR hp.province LIKE ? ESCAPE '=' OR hp.country LIKE ? ESCAPE '='))", 'ssss', $term, $term, $term, $term);
}
if ($state['status_arsip_digital'] !== '') $addFilter('k.status_arsip_digital = ?', 's', $state['status_arsip_digital']);
if ($state['mode_akses_fisik'] !== '') $addFilter('k.mode_akses_fisik = ?', 's', $state['mode_akses_fisik']);
if ($state['digital_link'] !== '') {
    $links = "(COALESCE(k.url_pdf, '') REGEXP '^https?://' OR COALESCE(k.iiif_manifest, '') REGEXP '^https?://' OR COALESCE(k.url_repositori, '') REGEXP '^https?://')";
    $addFilter($state['digital_link'] === 'ada' ? $links : 'NOT ' . $links);
}
if ($state['bib_kategori'] !== '') $addFilter('EXISTS (SELECT 1 FROM naskah_bibliografi nbc JOIN tb_bibliografi bc ON bc.id = nbc.id_bibliografi WHERE nbc.id_naskah = k.id AND bc.kategori = ?)', 's', $state['bib_kategori']);
if ($state['bib_tipe'] !== '') $addFilter('EXISTS (SELECT 1 FROM naskah_bibliografi nbt JOIN tb_bibliografi bt ON bt.id = nbt.id_bibliografi WHERE nbt.id_naskah = k.id AND bt.tipe_item = ?)', 's', $state['bib_tipe']);
if ($state['bib_tahun'] !== '') $addFilter('EXISTS (SELECT 1 FROM naskah_bibliografi nby JOIN tb_bibliografi byr ON byr.id = nby.id_bibliografi WHERE nby.id_naskah = k.id AND byr.tahun_terbit = ?)', 's', (string)$state['bib_tahun']);
if ($state['relasi_bibliografi'] !== '') {
    [$bibRelClause, $bibRelParams, $bibRelTypes] = kandagaBibliographyStatusCondition($state['relasi_bibliografi']);
    if ($bibRelClause !== '') $addFilter($bibRelClause, $bibRelTypes, ...$bibRelParams);
}
if ($state['kurator'] === -1) $addFilter('NOT EXISTS (SELECT 1 FROM tb_kurasi_koleksi kn WHERE kn.id_lokasi = k.id_lokasi)');
if ($state['kurator'] > 0) $addFilter('EXISTS (SELECT 1 FROM tb_kurasi_koleksi ku WHERE ku.id_lokasi = k.id_lokasi AND ku.id_user = ?)', 'i', $state['kurator']);
if ($state['tanggal_dari'] !== '') $addFilter('k.' . $state['date_field'] . ' >= ?', 's', $state['tanggal_dari'] . ' 00:00:00');
if ($state['tanggal_sampai'] !== '') $addFilter('k.' . $state['date_field'] . ' <= ?', 's', $state['tanggal_sampai'] . ' 23:59:59');
if ($state['penginput'] !== '') $addFilter("k.penginput_awal LIKE ? ESCAPE '='", 's', kandagaCatalogLikeTerm($state['penginput']));
if ($state['penyunting'] !== '') $addFilter("k.penyunting_terakhir LIKE ? ESCAPE '='", 's', kandagaCatalogLikeTerm($state['penyunting']));

[$keywordSql, $keywordParams, $keywordTypes] = kandagaCatalogKeywordCondition($state['search']);

$facets = kandagaCatalogFacetOptions($conn, $state, $definitions, [
    'keyword_clause' => $keywordSql,
    'keyword_params' => $keywordParams,
    'keyword_types' => $keywordTypes,
    'extra_where' => $filterSql,
    'extra_params' => $filterParams,
    'extra_types' => $filterTypes,
]);
$facetSelect = [];
foreach (array_keys(kandagaCatalogFilterDefinitions()) as $param) {
    $facetSelect[$param] = array_map(static fn($option) => [
        'val' => (string)$option['id'],
        'nama' => (string)$option['nama'],
        'jumlah' => (int)$option['jumlah'],
    ], $facets[$param] ?? []);
}

$negaraOptions = kandagaTampilOptions($conn, "SELECT l.negara AS val, l.negara AS nama, COUNT(*) AS jumlah FROM katalog k JOIN tb_lokasi l ON l.id_lokasi = k.id_lokasi WHERE l.negara IS NOT NULL AND l.negara <> '' GROUP BY l.negara ORDER BY l.negara");
$recordTypeOptions = $structureReady ? kandagaTampilOptions($conn, 'SELECT st.record_type AS val, st.record_type AS nama, COUNT(*) AS jumlah FROM katalog_structure st JOIN katalog k ON k.id = st.id_naskah GROUP BY st.record_type ORDER BY st.record_type') : [];
$parentCounts = $structureReady ? $conn->query('SELECT SUM(parent_id IS NOT NULL) AS dengan, SUM(parent_id IS NULL) AS tanpa FROM katalog_structure')->fetch_assoc() : ['dengan' => 0, 'tanpa' => 0];
$parentOptions = [
    ['val' => 'yes', 'nama' => 'Memiliki entri induk', 'jumlah' => (int)($parentCounts['dengan'] ?? 0)],
    ['val' => 'no', 'nama' => 'Tanpa entri induk', 'jumlah' => (int)($parentCounts['tanpa'] ?? 0)],
];
$schemeOptions = $identifierReady ? kandagaTampilOptions($conn, 'SELECT i.scheme AS val, i.scheme AS nama, COUNT(*) AS jumlah FROM katalog_identifiers i JOIN katalog k ON k.id = i.id_naskah GROUP BY i.scheme ORDER BY i.scheme') : [];
$locationKindOptions = $historyReady ? kandagaTampilOptions($conn, 'SELECT h.location_kind AS val, h.location_kind AS nama, COUNT(*) AS jumlah FROM katalog_location_history h JOIN katalog k ON k.id = h.id_naskah GROUP BY h.location_kind ORDER BY h.location_kind') : [];
$locationCertaintyOptions = $historyReady ? kandagaTampilOptions($conn, "SELECT h.certainty AS val, h.certainty AS nama, COUNT(*) AS jumlah FROM katalog_location_history h JOIN katalog k ON k.id = h.id_naskah WHERE h.certainty IS NOT NULL AND h.certainty <> '' GROUP BY h.certainty ORDER BY h.certainty") : [];
$bibKategoriOptions = $bibReady ? kandagaTampilOptions($conn, 'SELECT b.kategori AS val, b.kategori AS nama, COUNT(DISTINCT k.id) AS jumlah FROM naskah_bibliografi nb JOIN tb_bibliografi b ON b.id = nb.id_bibliografi JOIN katalog k ON k.id = nb.id_naskah GROUP BY b.kategori ORDER BY b.kategori') : [];
$bibTipeOptions = $bibReady ? kandagaTampilOptions($conn, 'SELECT b.tipe_item AS val, b.tipe_item AS nama, COUNT(DISTINCT k.id) AS jumlah FROM naskah_bibliografi nb JOIN tb_bibliografi b ON b.id = nb.id_bibliografi JOIN katalog k ON k.id = nb.id_naskah GROUP BY b.tipe_item ORDER BY b.tipe_item') : [];
$relasiBibliografiOptions = [];
foreach (kandagaBibliographyStatusDefinitions() as $value => $meta) {
    $relasiBibliografiOptions[] = ['val' => $value, 'nama' => $meta['label'], 'jumlah' => null];
}
$kuratorOptions = kandagaTampilOptions($conn, "SELECT u.id AS val, COALESCE(NULLIF(u.nama, ''), u.username) AS nama, COUNT(DISTINCT k.id) AS jumlah FROM users u JOIN tb_kurasi_koleksi kk ON kk.id_user = u.id JOIN katalog k ON k.id_lokasi = kk.id_lokasi GROUP BY u.id ORDER BY nama");
$tanpaKurator = (int)$conn->query('SELECT COUNT(*) FROM katalog k WHERE NOT EXISTS (SELECT 1 FROM tb_kurasi_koleksi kk WHERE kk.id_lokasi = k.id_lokasi)')->fetch_row()[0];
array_unshift($kuratorOptions, ['val' => '-1', 'nama' => 'Tanpa kurator terdaftar', 'jumlah' => $tanpaKurator]);

$accessModeOptions = [];
foreach (kandagaAccessModeOptions() as $value => $label) $accessModeOptions[] = ['val' => $value, 'nama' => $label, 'jumlah' => null];
$digitalStatusOptions = [];
foreach (kandagaDigitalStatusOptions() as $value => $label) $digitalStatusOptions[] = ['val' => $value, 'nama' => $label, 'jumlah' => null];
$digitalLinkOptions = [
    ['val' => 'ada', 'nama' => 'Tautan digital valid tersedia', 'jumlah' => null],
    ['val' => 'tidak_ada', 'nama' => 'Tidak ada tautan digital valid', 'jumlah' => null],
];
$scopeOptions = [
    ['val' => 'all', 'nama' => 'Semua naskah yang dapat dilihat', 'jumlah' => null],
    ['val' => 'mine', 'nama' => 'Naskah yang saya pegang', 'jumlah' => null],
];
$dateFieldOptions = [
    ['val' => 'tanggal_input', 'nama' => 'Tanggal input', 'jumlah' => null],
    ['val' => 'tanggal_update', 'nama' => 'Tanggal pembaruan', 'jumlah' => null],
];
$sortOptions = [
    ['val' => 'id_desc', 'nama' => 'ID terbaru', 'jumlah' => null],
    ['val' => 'id_asc', 'nama' => 'ID terlama', 'jumlah' => null],
    ['val' => 'judul_asc', 'nama' => 'Judul A–Z', 'jumlah' => null],
    ['val' => 'judul_desc', 'nama' => 'Judul Z–A', 'jumlah' => null],
    ['val' => 'tanggal_input_desc', 'nama' => 'Input terbaru', 'jumlah' => null],
    ['val' => 'tanggal_input_asc', 'nama' => 'Input terlama', 'jumlah' => null],
    ['val' => 'tanggal_update_desc', 'nama' => 'Diperbarui terbaru', 'jumlah' => null],
];
$perPageOptions = [];
foreach ([10, 20, 50, 100] as $size) $perPageOptions[] = ['val' => (string)$size, 'nama' => $size . ' per halaman', 'jumlah' => null];

$sortSql = [
    'id_desc' => 'k.id DESC',
    'id_asc' => 'k.id ASC',
    'judul_asc' => 'k.judul ASC, k.id DESC',
    'judul_desc' => 'k.judul DESC, k.id DESC',
    'tanggal_input_desc' => 'k.tanggal_input DESC, k.id DESC',
    'tanggal_input_asc' => 'k.tanggal_input ASC, k.id DESC',
    'tanggal_update_desc' => 'k.tanggal_update DESC, k.id DESC',
][$state['sort']];

$whereParts = [];
$queryParams = [];
$queryTypes = '';
if ($filterSql !== '') { $whereParts[] = $filterSql; $queryParams = $filterParams; $queryTypes = $filterTypes; }
if ($keywordSql !== '') { $whereParts[] = $keywordSql; $queryParams = array_merge($queryParams, $keywordParams); $queryTypes .= $keywordTypes; }
foreach ($definitions as $param => $definition) {
    $value = $state[$param];
    if (!$value) continue;
    if ($definition['relation'] === null) {
        $whereParts[] = 'k.id_lokasi = ?';
    } else {
        $whereParts[] = 'EXISTS (SELECT 1 FROM ' . $definition['relation'] . ' f_' . $param . ' WHERE f_' . $param . '.id_naskah = k.id AND f_' . $param . '.' . $definition['relation_column'] . ' = ?)';
    }
    $queryParams[] = $value;
    $queryTypes .= 'i';
}
$whereSql = $whereParts ? implode(' AND ', $whereParts) : '1=1';
$fromSql = 'FROM katalog k LEFT JOIN tb_lokasi l ON l.id_lokasi = k.id_lokasi WHERE ' . $whereSql;

$countStmt = $conn->prepare('SELECT COUNT(*) AS total ' . $fromSql);
if ($countStmt) {
    if ($queryTypes !== '') mysqli_stmt_bind_param($countStmt, $queryTypes, ...$queryParams);
    mysqli_stmt_execute($countStmt);
    $totalRows = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['total'];
    mysqli_stmt_close($countStmt);
} else {
    $totalRows = 0;
}
$totalPages = max(1, (int)ceil($totalRows / $state['per_page']));
$pageNo = min($pageNo, $totalPages);
$offset = ($pageNo - 1) * $state['per_page'];

$listParams = $queryParams;
$listParams[] = $offset;
$listParams[] = $state['per_page'];
$mainStmt = $conn->prepare('SELECT k.*, l.nama_tempat, l.negara ' . $fromSql . ' ORDER BY ' . $sortSql . ' LIMIT ?, ?');
$rows = [];
if ($mainStmt) {
    mysqli_stmt_bind_param($mainStmt, $queryTypes . 'ii', ...$listParams);
    mysqli_stmt_execute($mainStmt);
    $rows = mysqli_stmt_get_result($mainStmt)->fetch_all(MYSQLI_ASSOC);
    mysqli_stmt_close($mainStmt);
}
$metadataById = kandagaTampilMetadata($conn, array_values(array_unique(array_map('intval', array_column($rows, 'id')))), $bibReady, $structureReady, $identifierReady, $historyReady);

$activeLabels = [
    'search' => 'Kata kunci',
    'id_lokasi' => 'Lembaga',
    'alas_tulis' => 'Alas tulis',
    'aksara' => 'Aksara',
    'bahasa' => 'Bahasa',
    'bibliografi' => 'Bibliografi',
    'negara' => 'Negara',
    'record_type' => 'Jenis rekaman',
    'parent' => 'Induk',
    'identifier_scheme' => 'Skema identitas',
    'location_kind' => 'Jenis lokasi historis',
    'location_certainty' => 'Keyakinan lokasi',
    'location_place' => 'Tempat historis',
    'status_arsip_digital' => 'Status arsip digital',
    'mode_akses_fisik' => 'Akses fisik',
    'digital_link' => 'Tautan digital',
    'bib_kategori' => 'Kategori bibliografi',
    'bib_tipe' => 'Tipe bibliografi',
    'bib_tahun' => 'Tahun bibliografi',
    'relasi_bibliografi' => 'Relasi bibliografi',
    'kurator' => 'Kurator',
    'scope' => 'Cakupan',
    'tanggal_dari' => 'Tanggal mulai',
    'tanggal_sampai' => 'Tanggal akhir',
    'penginput' => 'Penginput awal',
    'penyunting' => 'Penyunting terakhir',
];
$activeChips = [];
foreach ($activeLabels as $key => $label) {
    $value = $state[$key] ?? '';
    if ($value === '' || $value === 0 || $value === 'all') continue;
    $display = (string)$value;
    if (isset($facetSelect[$key])) {
        foreach ($facetSelect[$key] as $option) if ($option['val'] === (string)$value) { $display = $option['nama']; break; }
    } elseif ($key === 'kurator') {
        if ((int)$value === -1) $display = 'Tanpa kurator terdaftar';
        else foreach ($kuratorOptions as $option) if ($option['val'] === (string)$value) { $display = $option['nama']; break; }
    } elseif ($key === 'parent') $display = (string)$value === 'yes' ? 'Memiliki entri induk' : 'Tanpa entri induk';
    elseif ($key === 'scope') $display = 'Naskah yang saya pegang';
    elseif ($key === 'digital_link') $display = (string)$value === 'ada' ? 'Tautan digital valid' : 'Tanpa tautan digital valid';
    elseif ($key === 'status_arsip_digital') $display = kandagaDigitalStatusOptions()[(string)$value] ?? $display;
    elseif ($key === 'mode_akses_fisik') $display = kandagaAccessModeOptions()[(string)$value] ?? $display;
    elseif ($key === 'record_type') $display = (string)$value === 'unit' ? 'Unit' : 'Induk';
    elseif ($key === 'relasi_bibliografi') {
        $defs = kandagaBibliographyStatusDefinitions();
        $display = $defs[(string)$value]['label'] ?? $display;
    }
    $activeChips[] = kandagaTampilChip($label, $display, kandagaTampilLink($state, ['p' => 1], [$key]));
}

$esc = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$resetLink = 'index.php?page=tampil-naskah';
?>
<div class="admin-page-header d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div><h1><i class="fa-solid fa-database me-2" aria-hidden="true"></i>Daftar Naskah</h1><p class="mb-0">Telusuri dan kurasi entri katalog tersimpan berdasarkan metadata kanonik.</p></div>
    <div class="admin-page-header__actions"><a href="index.php?page=form-input" class="btn btn-primary px-4 shadow-sm"><i class="fa-solid fa-circle-plus me-2" aria-hidden="true"></i>Tambah Naskah</a></div>
</div>

<?php if (!$accessReady || !$structureReady || !$identifierReady || !$historyReady || !$bibReady): ?>
    <div class="alert alert-info small py-2" role="status">Sebagian dimensi lanjutan belum tersedia pada database ini. Filter yang bersangkutan disembunyikan sampai migrasi terkait diterapkan.</div>
<?php endif; ?>

<div class="table-card katalog-browser">
    <div class="p-3 border-bottom bg-light">
        <form id="katalogFilterForm" method="GET" action="index.php" class="katalog-filter-bar">
            <input type="hidden" name="page" value="tampil-naskah">
            <div class="row g-2 align-items-end">
                <div class="col-xl-5 col-lg-5 col-md-7">
                    <label class="form-label small fw-semibold mb-1" for="kt-search">Kata kunci</label>
                    <input id="kt-search" type="search" name="search" class="form-control form-control-sm" maxlength="150" placeholder="Judul, kode, riwayat, deskripsi, kata kunci..." value="<?= $esc($state['search']) ?>">
                </div>
                <div class="col-xl-3 col-lg-3 col-md-5">
                    <?= kandagaTampilSelect('id_lokasi', 'Lembaga penyimpan', $facetSelect['id_lokasi'], $state['id_lokasi'], 'Semua lembaga') ?>
                </div>
                <div class="col-xl-4 col-lg-4 col-md-12 katalog-filter-actions">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i>Cari</button>
                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#katalogAdvancedModal" data-bs-backdrop="static" data-bs-keyboard="false"><i class="fa-solid fa-sliders me-1" aria-hidden="true"></i>Filter lanjutan</button>
                    <a href="<?= $esc($resetLink) ?>" class="btn btn-light border btn-sm"><i class="fa-solid fa-rotate-left me-1" aria-hidden="true"></i>Reset</a>
                </div>
            </div>

            <?php if ($activeChips): ?>
                <div class="katalog-chips mt-3 d-flex flex-wrap gap-2" aria-label="Filter aktif"><?= implode('', $activeChips) ?></div>
            <?php endif; ?>

            <div class="modal fade katalog-advanced-modal" id="katalogAdvancedModal" tabindex="-1" aria-labelledby="katalogAdvancedTitle" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="katalogAdvancedTitle"><i class="fa-solid fa-sliders me-2" aria-hidden="true"></i>Filter kuratorial lanjutan</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted mb-3">Semua pilihan dihitung dari relasi naskah yang sudah tersimpan di katalog. Antrean dan draf importer tidak termasuk.</p>
                            <div class="katalog-filter-grid">
                                <fieldset>
                                    <legend>Klasifikasi</legend>
                                    <?= kandagaTampilSelect('negara', 'Negara', $negaraOptions, $state['negara']) ?>
                                    <?= kandagaTampilSelect('alas_tulis', 'Alas tulis', $facetSelect['alas_tulis'], $state['alas_tulis']) ?>
                                    <?= kandagaTampilSelect('aksara', 'Aksara', $facetSelect['aksara'], $state['aksara']) ?>
                                    <?= kandagaTampilSelect('bahasa', 'Bahasa', $facetSelect['bahasa'], $state['bahasa']) ?>
                                    <?= kandagaTampilSelect('bibliografi', 'Bibliografi', $facetSelect['bibliografi'], $state['bibliografi'], 'Semua bibliografi') ?>
                                    <?= kandagaTampilSelect('relasi_bibliografi', 'Status relasi bibliografi', $relasiBibliografiOptions, $state['relasi_bibliografi']) ?>
                                    <?= kandagaTampilSelect('bib_kategori', 'Kategori bibliografi', $bibKategoriOptions, $state['bib_kategori']) ?>
                                    <?= kandagaTampilSelect('bib_tipe', 'Tipe bibliografi', $bibTipeOptions, $state['bib_tipe']) ?>
                                    <div><label class="form-label small fw-semibold mb-1" for="kt-bib-tahun">Tahun bibliografi</label><input id="kt-bib-tahun" type="number" min="1000" max="2100" name="bib_tahun" class="form-control form-control-sm" value="<?= $esc($state['bib_tahun']) ?>"></div>
                                </fieldset>
                                <fieldset>
                                    <legend>Kodikologi &amp; provenansi</legend>
                                    <?= kandagaTampilSelect('record_type', 'Jenis rekaman', $recordTypeOptions, $state['record_type']) ?>
                                    <?= kandagaTampilSelect('parent', 'Hubungan induk', $parentOptions, $state['parent']) ?>
                                    <?= kandagaTampilSelect('identifier_scheme', 'Skema identitas', $schemeOptions, $state['identifier_scheme']) ?>
                                    <?= kandagaTampilSelect('location_kind', 'Jenis lokasi historis', $locationKindOptions, $state['location_kind']) ?>
                                    <?= kandagaTampilSelect('location_certainty', 'Keyakinan lokasi', $locationCertaintyOptions, $state['location_certainty']) ?>
                                    <div><label class="form-label small fw-semibold mb-1" for="kt-location-place">Tempat historis</label><input id="kt-location-place" type="search" name="location_place" class="form-control form-control-sm" maxlength="120" value="<?= $esc($state['location_place']) ?>" placeholder="Tempat, kabupaten, provinsi, negara"></div>
                                </fieldset>
                                <fieldset>
                                    <legend>Akses naskah</legend>
                                    <?= kandagaTampilSelect('status_arsip_digital', 'Status arsip digital', $digitalStatusOptions, $state['status_arsip_digital']) ?>
                                    <?= kandagaTampilSelect('mode_akses_fisik', 'Mode akses fisik', $accessModeOptions, $state['mode_akses_fisik']) ?>
                                    <?= kandagaTampilSelect('digital_link', 'Tautan digital', $digitalLinkOptions, $state['digital_link']) ?>
                                </fieldset>
                                <fieldset>
                                    <legend>Kurator &amp; aktivitas</legend>
                                    <?= kandagaTampilSelect('kurator', 'Kurator penanggung jawab', $kuratorOptions, $state['kurator'], 'Semua kurator') ?>
                                    <?= kandagaTampilSelect('scope', 'Cakupan', $scopeOptions, $state['scope'], '') ?>
                                    <?= kandagaTampilSelect('date_field', 'Dasar tanggal', $dateFieldOptions, $state['date_field'], '') ?>
                                    <div class="row g-2">
                                        <div class="col-6"><label class="form-label small fw-semibold mb-1" for="kt-tanggal-dari">Dari</label><input id="kt-tanggal-dari" type="date" name="tanggal_dari" class="form-control form-control-sm" value="<?= $esc($state['tanggal_dari']) ?>"></div>
                                        <div class="col-6"><label class="form-label small fw-semibold mb-1" for="kt-tanggal-sampai">Sampai</label><input id="kt-tanggal-sampai" type="date" name="tanggal_sampai" class="form-control form-control-sm" value="<?= $esc($state['tanggal_sampai']) ?>"></div>
                                    </div>
                                    <div><label class="form-label small fw-semibold mb-1" for="kt-penginput">Penginput awal</label><input id="kt-penginput" type="search" name="penginput" class="form-control form-control-sm" maxlength="120" value="<?= $esc($state['penginput']) ?>"></div>
                                    <div><label class="form-label small fw-semibold mb-1" for="kt-penyunting">Penyunting terakhir</label><input id="kt-penyunting" type="search" name="penyunting" class="form-control form-control-sm" maxlength="120" value="<?= $esc($state['penyunting']) ?>"></div>
                                </fieldset>
                                <fieldset>
                                    <legend>Tampilan hasil</legend>
                                    <?= kandagaTampilSelect('sort', 'Urutan', $sortOptions, $state['sort'], '') ?>
                                    <?= kandagaTampilSelect('per_page', 'Jumlah per halaman', $perPageOptions, (string)$state['per_page'], '') ?>
                                </fieldset>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <a href="<?= $esc($resetLink) ?>" class="btn btn-link text-danger">Hapus semua filter</a>
                            <div class="d-flex gap-2"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="fa-solid fa-check me-1" aria-hidden="true"></i>Terapkan</button></div>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div class="katalog-results-bar d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">
                <?= $totalRows ? (int)(($pageNo - 1) * $state['per_page'] + 1) : 0 ?>–<?= (int)min($pageNo * $state['per_page'], $totalRows) ?> dari <?= (int)$totalRows ?> naskah
            </small>
            <form method="GET" action="index.php" class="katalog-display-form d-flex flex-wrap align-items-center gap-2">
                <input type="hidden" name="page" value="tampil-naskah">
                <?php foreach ($state as $key => $value): ?>
                    <?php if (in_array($key, ['sort', 'per_page', 'p', 'page'], true) || $value === '' || $value === 0 || $value === 'all') continue; ?>
                    <input type="hidden" name="<?= $esc($key) ?>" value="<?= $esc($value) ?>">
                <?php endforeach; ?>
                <label class="visually-hidden" for="kt-toolbar-sort">Urutan</label>
                <select id="kt-toolbar-sort" name="sort" class="form-select form-select-sm w-auto"><?php foreach ($sortOptions as $option): ?><option value="<?= $esc($option['val']) ?>"<?= $state['sort'] === $option['val'] ? ' selected' : '' ?>><?= $esc($option['nama']) ?></option><?php endforeach; ?></select>
                <label class="visually-hidden" for="kt-toolbar-per-page">Jumlah per halaman</label>
                <select id="kt-toolbar-per-page" name="per_page" class="form-select form-select-sm w-auto"><?php foreach ($perPageOptions as $option): ?><option value="<?= $esc($option['val']) ?>"<?= (string)$state['per_page'] === $option['val'] ? ' selected' : '' ?>><?= $esc($option['nama']) ?></option><?php endforeach; ?></select>
                <button type="submit" class="btn btn-sm btn-light border"><i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i><span class="visually-hidden">Terapkan tampilan</span></button>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover w-100 mb-0 katalog-table">
            <thead>
                <tr>
                    <th width="5%">Foto</th>
                    <th width="22%">Judul</th>
                    <th width="14%">Lembaga &amp; negara</th>
                    <th width="12%">Kode inv.</th>
                    <th width="19%">Klasifikasi</th>
                    <th width="16%">Kuratorial</th>
                    <th width="12%">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows): ?>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $id = (int)$row['id'];
                        $foto = kandagaImageUrl($row);
                        $urlDetail = BASE_URL . '/detail.php?id=' . $id;
                        $meta = $metadataById[$id] ?? [];
                        $labels = $meta['labels'] ?? [];
                        $flags = $meta['flags'] ?? [];
                        $bolehUbah = kandagaBolehNaskah($conn, $id, 0, $row);
                        ?>
                        <tr>
                            <td><a href="<?= $esc($urlDetail) ?>" target="_blank" rel="noopener noreferrer"><img src="<?= $esc($foto) ?>" class="img-thumb-admin" alt=""<?= kandagaImageFallbackAttribute() ?>></a></td>
                            <td class="fw-bold"><a href="<?= $esc($urlDetail) ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-dark"><?= $esc($row['judul']) ?></a><?php if (!empty($row['tanggal_update'])): ?><div class="small text-muted mt-1">Diperbarui <?= $esc(date('d M Y', strtotime((string)$row['tanggal_update']))) ?></div><?php endif; ?></td>
                            <td><span class="d-block"><?= $esc($row['nama_tempat'] ?? '-') ?></span><span class="small text-muted"><?= $esc($row['negara'] ?? '-') ?></span></td>
                            <td><code><?= $esc($row['kode_inventaris']) ?></code></td>
                            <td>
                                <div class="katalog-meta-stack">
                                    <?php foreach (['aksara' => 'Aksara', 'bahasa' => 'Bahasa', 'alas_tulis' => 'Bahan', 'bibliografi' => 'Biblio.'] as $kind => $caption): ?>
                                        <?php if (empty($labels[$kind])) continue; ?>
                                        <span class="katalog-meta-line"><span class="katalog-meta-caption"><?= $esc($caption) ?></span><?php foreach (array_slice(array_unique($labels[$kind]), 0, 3) as $name): ?><span class="badge katalog-meta-badge" title="<?= $esc($name) ?>"><?= $esc(mb_strimwidth((string)$name, 0, 28, '…', 'UTF-8')) ?></span><?php endforeach; ?></span>
                                    <?php endforeach; ?>
                                    <?php if (!$labels): ?><span class="text-muted small">Belum ada klasifikasi.</span><?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="katalog-meta-stack">
                                    <?php if (!empty($flags['record_type'])): ?><span><i class="fa-solid fa-sitemap me-1" aria-hidden="true"></i><?= $esc($flags['record_type'] === 'unit' ? 'Unit' : 'Induk') ?><?php if ($flags['parent_id']): ?> · #<?= (int)$flags['parent_id'] ?><?php endif; ?><?php if ($flags['unit_label'] !== ''): ?> · <?= $esc(mb_strimwidth((string)$flags['unit_label'], 0, 20, '…', 'UTF-8')) ?><?php endif; ?></span><?php endif; ?>
                                    <?php if (!empty($flags['identifier_count'])): ?><span><i class="fa-solid fa-fingerprint me-1" aria-hidden="true"></i><?= (int)$flags['identifier_count'] ?> identitas alternatif</span><?php endif; ?>
                                    <?php if (!empty($flags['history_count'])): ?><span><i class="fa-solid fa-route me-1" aria-hidden="true"></i><?= (int)$flags['history_count'] ?> riwayat lokasi</span><?php endif; ?>
                                    <?php if (kandagaHasDigitalArchiveLink($row)): ?><span><i class="fa-solid fa-circle-check text-success me-1" aria-hidden="true"></i>Tautan digital valid</span><?php endif; ?>
                                    <?php if (empty($flags['record_type']) && empty($flags['identifier_count']) && empty($flags['history_count']) && !kandagaHasDigitalArchiveLink($row)): ?><span class="text-muted small">Belum ada metadata kuratorial.</span><?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="btn-group btn-action-group">
                                    <a href="<?= $esc($urlDetail) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light text-primary kandaga-action-btn" data-bs-toggle="tooltip" title="Lihat" aria-label="Lihat naskah"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
                                    <?php if ($bolehUbah): ?>
                                        <a href="index.php?page=form-edit&amp;id=<?= $id ?>" class="btn btn-sm btn-light text-warning kandaga-action-btn" data-bs-toggle="tooltip" title="Edit" aria-label="Edit naskah"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>
                                        <button type="button" class="btn btn-sm btn-light text-danger kandaga-action-btn btn-hapus" data-bs-toggle="tooltip" title="Hapus" aria-label="Hapus naskah" data-id="<?= $id ?>" data-judul="<?= $esc($row['judul']) ?>"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="empty-row">Tidak ada naskah yang sesuai dengan filter ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white py-3">
            <nav aria-label="Halaman daftar naskah">
                <ul class="pagination justify-content-center mb-0 flex-wrap">
                    <li class="page-item <?= $pageNo <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $esc(kandagaTampilLink($state, ['p' => max(1, $pageNo - 1)])) ?>" aria-label="Sebelumnya">&laquo;</a></li>
                    <?php
                    $start = max(1, $pageNo - 2);
                    $end = min($totalPages, $pageNo + 2);
                    if ($start > 1) echo '<li class="page-item disabled"><a class="page-link">…</a></li>';
                    for ($i = $start; $i <= $end; $i++): ?>
                        <li class="page-item <?= $i === $pageNo ? 'active' : '' ?>"><a class="page-link" href="<?= $esc(kandagaTampilLink($state, ['p' => $i])) ?>"><?= $i ?></a></li>
                    <?php endfor;
                    if ($end < $totalPages) echo '<li class="page-item disabled"><a class="page-link">…</a></li>';
                    ?>
                    <li class="page-item <?= $pageNo >= $totalPages ? 'disabled' : '' ?>"><a class="page-link" href="<?= $esc(kandagaTampilLink($state, ['p' => min($totalPages, $pageNo + 1)])) ?>" aria-label="Berikutnya">&raquo;</a></li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<script>
(function ($) {
    'use strict';
    $(function () {
        $(document).on('click', '.btn-hapus', function () {
            var button = $(this), id = button.data('id'), judul = button.data('judul') || 'naskah ini';
            if (!window.kandagaDialog) return;
            window.kandagaDialog.confirm('Hapus naskah "' + judul + '"? Data yang dihapus tidak dapat dikembalikan.', {
                title: 'Konfirmasi hapus', icon: 'warning', confirmLabel: 'Ya, hapus', danger: true
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: 'actions/proses-hapus.php',
                    type: 'POST',
                    data: { id: id },
                    dataType: 'json',
                    success: function (response) {
                        if (response.status === 'success') {
                            $('#adminModule').load('tampil-naskah.php' + (location.search || ''));
                            window.kandagaDialog.alert(response.message, { title: 'Berhasil', icon: 'success' });
                        } else {
                            window.kandagaDialog.alert(response.message || 'Naskah gagal dihapus.', { title: 'Gagal', icon: 'error' });
                        }
                    },
                    error: function () {
                        window.kandagaDialog.alert('Permintaan hapus gagal. Muat ulang halaman dan coba lagi.', { title: 'Gagal', icon: 'error' });
                    }
                });
            });
        });
    });
})(window.jQuery);
</script>
