<?php
/**
 * Laporan Terpadu — read-only admin JSON endpoint.
 *
 * Domain tahap awal: naskah, lokasi, penyedia arsip. Semua keluaran ditujukan
 * untuk panel admin; tidak ada rute publik atau ekspor massal.
 */
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../../includes/data-license.php';
require_once __DIR__ . '/../../includes/access-options.php';

kandagaAuthorize(true);
if (!kandagaSameOriginRequest()) kandagaJson(false, 'Permintaan lintas situs ditolak.', [], 403);

if (!function_exists('lp_h')) {
    function lp_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
if (!function_exists('lp_param')) {
    function lp_param(array $source, string $key, string $default = ''): string
    {
        $value = $source[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }
}
if (!function_exists('lp_int')) {
    function lp_int($value): int
    {
        $value = filter_var($value, FILTER_VALIDATE_INT);
        return $value === false ? 0 : (int) $value;
    }
}
if (!function_exists('lp_badge')) {
    function lp_badge(string $text, string $tone = 'secondary'): string
    {
        return '<span class="badge bg-' . lp_h($tone) . ' laporan-badge">' . lp_h($text) . '</span>';
    }
}
if (!function_exists('lp_digital_badges')) {
    function lp_digital_badges(array $row): string
    {
        $out = [];
        if (trim((string) ($row['iiif_manifest'] ?? '')) !== '') $out[] = lp_badge('IIIF', 'primary');
        if (trim((string) ($row['url_pdf'] ?? '')) !== '') $out[] = lp_badge('PDF', 'info');
        if (!$out) $out[] = lp_badge('Tanpa', 'secondary');
        return implode(' ', $out);
    }
}
if (!function_exists('lp_license_note')) {
    function lp_license_note(array $row): string
    {
        $license = kandagaRecordLicense($row);
        return '<span class="laporan-license" title="' . lp_h($license['sumber']) . ' · ' . lp_h($license['rights']) . '">'
            . 'Fakta CC BY 4.0 · teks asli CC BY-NC-SA 4.0 · citra hak penyedia</span>';
    }
}
if (!function_exists('lp_wilayah')) {
    function lp_wilayah(array $row): string
    {
        $parts = kandagaPublicLocationParts($row);
        return $parts ? lp_h(implode(' · ', $parts)) : '<span class="text-muted">—</span>';
    }
}
if (!function_exists('lp_filter_summary')) {
    function lp_filter_summary(array $f, string $domain): string
    {
        $label = ['naskah' => 'Naskah', 'lokasi' => 'Lokasi', 'penyedia' => 'Penyedia arsip'][$domain] ?? $domain;
        $parts = ['Domain: ' . $label];
        $map = [
            'q' => 'Kata kunci', 'dari' => 'Dari', 'sampai' => 'Sampai', 'status' => 'Status',
            'digital' => 'Akses digital', 'mode' => 'Akses fisik', 'penyedia' => 'Penyedia',
            'negara' => 'Negara', 'provinsi' => 'Provinsi', 'kabupaten' => 'Kabupaten',
            'bahasa' => 'Bahasa', 'aksara' => 'Aksara', 'alas' => 'Alas tulis',
            'penginput' => 'Penginput', 'jenis' => 'Jenis koleksi', 'izin' => 'Izin alamat', 'aktif' => 'Status aktif',
        ];
        foreach ($map as $key => $name) {
            $value = $f[$key] ?? '';
            if ($value !== '' && $value !== 'semua') $parts[] = $name . ': ' . $value;
        }
        if (!empty($f['sensitif'])) $parts[] = 'Sensitif adat';
        if (!empty($f['punya_id'])) $parts[] = 'Punya identifier';
        if (!empty($f['ada_naskah'])) $parts[] = 'Ada naskah';
        return implode(' · ', $parts);
    }
}
if (!function_exists('lp_pagination')) {
    function lp_pagination(int $page, int $pages, int $total): string
    {
        if ($pages <= 1) return '';
        $items = [];
        $from = max(1, $page - 2);
        $to = min($pages, $page + 2);
        $make = function (int $p, string $label, bool $active = false, bool $disabled = false): string {
            $class = 'page-link' . ($active ? ' active' : '');
            $attr = $disabled ? ' disabled aria-disabled="true"' : ' data-page="' . $p . '"';
            return '<li class="page-item' . ($disabled ? ' disabled' : '') . '"><button type="button" class="' . $class . '"' . $attr . '>' . lp_h($label) . '</button></li>';
        };
        $items[] = $make(max(1, $page - 1), '‹', false, $page <= 1);
        for ($p = $from; $p <= $to; $p++) $items[] = $make($p, (string) $p, $p === $page);
        $items[] = $make(min($pages, $page + 1), '›', false, $page >= $pages);
        return '<nav class="laporan-pagination mt-3" aria-label="Halaman laporan"><ul class="pagination pagination-sm justify-content-end mb-0">'
            . implode('', $items) . '</ul></nav><p class="laporan-pagination-note small text-muted text-end mb-0">Total ' . number_format($total, 0, ',', '.') . ' baris</p>';
    }
}
if (!function_exists('lp_empty')) {
    function lp_empty(string $message): string
    {
        return '<div class="laporan-empty"><i class="fa-regular fa-folder-open fa-2x mb-2" aria-hidden="true"></i><p class="mb-0">' . lp_h($message) . '</p></div>';
    }
}

try {
    $domain = lp_param($_GET, 'domain', 'naskah');
    if (!in_array($domain, ['naskah', 'lokasi', 'penyedia'], true)) $domain = 'naskah';
    $view = lp_param($_GET, 'view', 'tabel');
    if (!in_array($view, ['tabel', 'kartu'], true)) $view = 'tabel';
    $print = lp_param($_GET, 'print', '0') === '1';

    $f = [
        'q' => lp_param($_GET, 'q'),
        'dari' => lp_param($_GET, 'dari'),
        'sampai' => lp_param($_GET, 'sampai'),
        'status' => lp_param($_GET, 'status', 'semua'),
        'sensitif' => in_array(lp_param($_GET, 'sensitif'), ['1', 'on', 'true'], true),
        'digital' => lp_param($_GET, 'digital', 'semua'),
        'mode' => lp_param($_GET, 'mode', 'semua'),
        'penyedia' => lp_param($_GET, 'penyedia'),
        'negara' => lp_param($_GET, 'negara'),
        'provinsi' => lp_param($_GET, 'provinsi'),
        'kabupaten' => lp_param($_GET, 'kabupaten'),
        'bahasa' => lp_param($_GET, 'bahasa'),
        'aksara' => lp_param($_GET, 'aksara'),
        'alas' => lp_param($_GET, 'alas'),
        'penginput' => lp_param($_GET, 'penginput'),
        'punya_id' => in_array(lp_param($_GET, 'punya_id'), ['1', 'on', 'true'], true),
        'jenis' => lp_param($_GET, 'jenis', 'semua'),
        'izin' => lp_param($_GET, 'izin', 'semua'),
        'aktif' => lp_param($_GET, 'aktif', 'semua'),
        'ada_naskah' => in_array(lp_param($_GET, 'ada_naskah'), ['1', 'on', 'true'], true),
    ];
    if (!in_array($f['status'], ['semua', 'terbit', 'terbatas', 'menunggu'], true)) $f['status'] = 'semua';
    if (!in_array($f['digital'], ['semua', 'iiif', 'pdf', 'keduanya', 'tanpa'], true)) $f['digital'] = 'semua';
    if (!array_key_exists($f['mode'], kandagaAccessModeOptions())) $f['mode'] = 'semua';
    if (!in_array($f['izin'], ['semua', 'tampil', 'sembunyi'], true)) $f['izin'] = 'semua';
    if (!in_array($f['aktif'], ['semua', 'aktif', 'nonaktif'], true)) $f['aktif'] = 'semua';
    foreach (['penyedia', 'bahasa', 'aksara', 'alas'] as $key) {
        if ($f[$key] === 'semua') $f[$key] = '';
    }

    foreach (['dari', 'sampai'] as $key) {
        if ($f[$key] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f[$key])) $f[$key] = '';
    }

    $tableExists = function (string $table) use ($conn): bool {
        $stmt = $conn->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE table_schema = DATABASE() AND table_name = ?');
        $stmt->bind_param('s', $table);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_row()[0] > 0;
    };
    $katalogCols = kandagaAvailableColumns($conn, 'katalog', ['izin_publikasi', 'sensitif_adat', 'iiif_manifest', 'url_pdf', 'mode_akses_fisik', 'id_penyedia_arsip']);
    $lokasiCols = kandagaAvailableColumns($conn, 'tb_lokasi', ['jenis_koleksi', 'izin_tampil_alamat', 'kota_kabupaten']);
    $providerReady = $tableExists('tb_penyedia_arsip');
    $identifierReady = $tableExists('katalog_identifiers');
    $bahasaReady = $tableExists('naskah_bahasa') && $tableExists('tb_bahasa');
    $aksaraReady = $tableExists('naskah_aksara') && $tableExists('tb_aksara');
    $alasReady = $tableExists('naskah_alas_tulis') && $tableExists('tb_alas_tulis');

    $conditions = [];
    $params = [];
    $types = '';
    $add = function (string $clause, string $type = '', array $values = []) use (&$conditions, &$params, &$types): void {
        $conditions[] = $clause;
        if ($type !== '') $types .= $type;
        foreach ($values as $value) $params[] = $value;
    };
    $like = '%' . $f['q'] . '%';
    $applyDate = function (string $column) use ($add, $f): void {
        if ($f['dari'] !== '') $add("DATE($column) >= ?", 's', [$f['dari']]);
        if ($f['sampai'] !== '') $add("DATE($column) <= ?", 's', [$f['sampai']]);
    };

    $select = '';
    $from = '';
    $order = '';

    if ($domain === 'naskah') {
        $select = "k.*, l.nama_tempat, l.negara, l.alamat AS lokasi_alamat";
        if (in_array('kota_kabupaten', $lokasiCols, true)) $select .= ', l.kota_kabupaten';
        if ($providerReady) $select .= ', p.nama AS penyedia_nama, p.web_proyek AS penyedia_web';
        $from = 'FROM katalog k LEFT JOIN tb_lokasi l ON l.id_lokasi = k.id_lokasi';
        if ($providerReady && in_array('id_penyedia_arsip', $katalogCols, true)) {
            $from .= ' LEFT JOIN tb_penyedia_arsip p ON p.id_penyedia_arsip = k.id_penyedia_arsip';
        }
        $order = 'ORDER BY k.tanggal_update DESC, k.id DESC';

        if ($f['q'] !== '') {
            $qParts = ['(k.judul LIKE ? OR k.kode_inventaris LIKE ? OR k.lembaga_penyimpan LIKE ? OR l.nama_tempat LIKE ?)'];
            $add(implode('', $qParts), 'ssss', [$like, $like, $like, $like]);
        }
        $applyDate('k.tanggal_input');
        if ($f['status'] !== 'semua' && in_array('izin_publikasi', $katalogCols, true)) {
            $add('k.izin_publikasi = ?', 's', [$f['status']]);
        }
        if ($f['sensitif'] && in_array('sensitif_adat', $katalogCols, true)) {
            $add('k.sensitif_adat = 1');
        }
        if (in_array('iiif_manifest', $katalogCols, true) && in_array('url_pdf', $katalogCols, true)) {
            if ($f['digital'] === 'iiif') $add("TRIM(k.iiif_manifest) <> ''");
            elseif ($f['digital'] === 'pdf') $add("TRIM(k.url_pdf) <> ''");
            elseif ($f['digital'] === 'keduanya') $add("(TRIM(k.iiif_manifest) <> '' OR TRIM(k.url_pdf) <> '')");
            elseif ($f['digital'] === 'tanpa') $add("(TRIM(k.iiif_manifest) = '' AND TRIM(k.url_pdf) = '')");
        }
        if ($f['mode'] !== 'semua' && in_array('mode_akses_fisik', $katalogCols, true)) {
            $add('k.mode_akses_fisik = ?', 's', [$f['mode']]);
        }
        if ($f['penyedia'] !== '' && $providerReady && in_array('id_penyedia_arsip', $katalogCols, true)) {
            $add('k.id_penyedia_arsip = ?', 'i', [lp_int($f['penyedia'])]);
        }
        if ($f['negara'] !== '') $add('l.negara LIKE ?', 's', ['%' . $f['negara'] . '%']);
        if ($f['provinsi'] !== '') $add('l.alamat LIKE ?', 's', ['%' . $f['provinsi'] . '%']);
        if ($f['kabupaten'] !== '') {
            if (in_array('kota_kabupaten', $lokasiCols, true)) $add('l.kota_kabupaten LIKE ?', 's', ['%' . $f['kabupaten'] . '%']);
            else $add('l.alamat LIKE ?', 's', ['%' . $f['kabupaten'] . '%']);
        }
        if ($f['penginput'] !== '') {
            $add('(k.penginput_awal LIKE ? OR k.penyunting_terakhir LIKE ?)', 'ss', ['%' . $f['penginput'] . '%', '%' . $f['penginput'] . '%']);
        }
        if ($f['punya_id'] && $identifierReady) {
            $add('EXISTS (SELECT 1 FROM katalog_identifiers ki WHERE ki.id_naskah = k.id)');
        }
        if ($f['bahasa'] !== '' && $bahasaReady) $add('EXISTS (SELECT 1 FROM naskah_bahasa nb WHERE nb.id_naskah = k.id AND nb.id_bahasa = ?)', 'i', [lp_int($f['bahasa'])]);
        if ($f['aksara'] !== '' && $aksaraReady) $add('EXISTS (SELECT 1 FROM naskah_aksara na WHERE na.id_naskah = k.id AND na.id_aksara = ?)', 'i', [lp_int($f['aksara'])]);
        if ($f['alas'] !== '' && $alasReady) $add('EXISTS (SELECT 1 FROM naskah_alas_tulis nl WHERE nl.id_naskah = k.id AND nl.id_alas_tulis = ?)', 'i', [lp_int($f['alas'])]);
    } elseif ($domain === 'lokasi') {
        $select = 'l.*, (SELECT COUNT(*) FROM katalog k WHERE k.id_lokasi = l.id_lokasi) AS jumlah_naskah';
        $from = 'FROM tb_lokasi l';
        $order = 'ORDER BY l.id_lokasi DESC';

        if ($f['q'] !== '') {
            $clause = '(l.nama_tempat LIKE ? OR l.slug LIKE ? OR l.negara LIKE ? OR l.alamat LIKE ?)';
            $values = [$like, $like, $like, $like];
            $type = 'ssss';
            if (in_array('kota_kabupaten', $lokasiCols, true)) {
                $clause = '(l.nama_tempat LIKE ? OR l.slug LIKE ? OR l.negara LIKE ? OR l.alamat LIKE ? OR l.kota_kabupaten LIKE ?)';
                $values[] = $like;
                $type .= 's';
            }
            $add($clause, $type, $values);
        }
        $applyDate('l.tanggal_input');
        if ($f['negara'] !== '') $add('l.negara LIKE ?', 's', ['%' . $f['negara'] . '%']);
        if ($f['provinsi'] !== '') $add('l.alamat LIKE ?', 's', ['%' . $f['provinsi'] . '%']);
        if ($f['kabupaten'] !== '') {
            if (in_array('kota_kabupaten', $lokasiCols, true)) $add('l.kota_kabupaten LIKE ?', 's', ['%' . $f['kabupaten'] . '%']);
            else $add('l.alamat LIKE ?', 's', ['%' . $f['kabupaten'] . '%']);
        }
        if ($f['jenis'] !== 'semua' && in_array('jenis_koleksi', $lokasiCols, true)) $add('l.jenis_koleksi = ?', 's', [$f['jenis']]);
        if ($f['izin'] !== 'semua' && in_array('izin_tampil_alamat', $lokasiCols, true)) {
            $add($f['izin'] === 'tampil' ? 'l.izin_tampil_alamat = 1' : 'l.izin_tampil_alamat = 0');
        }
        if ($f['ada_naskah']) $add('(SELECT COUNT(*) FROM katalog k WHERE k.id_lokasi = l.id_lokasi) > 0');
    } else {
        if (!$providerReady) {
            kandagaJson(true, 'Laporan siap.', [
                'domain' => $domain, 'view' => $view, 'html' => lp_empty('Tabel penyedia arsip belum tersedia pada skema ini.'),
                'total' => 0, 'page' => 1, 'pages' => 0, 'perPage' => 0, 'printed' => 0,
                'filterSummary' => lp_filter_summary($f, $domain), 'print' => $print,
            ]);
        }
        $countNaskah = '(SELECT COUNT(*) FROM katalog k WHERE k.id_penyedia_arsip = p.id_penyedia_arsip)';
        $iiifExpr = in_array('iiif_manifest', $katalogCols, true)
            ? "(SELECT COUNT(*) FROM katalog k WHERE k.id_penyedia_arsip = p.id_penyedia_arsip AND TRIM(k.iiif_manifest) <> '')"
            : '0';
        $pdfExpr = in_array('url_pdf', $katalogCols, true)
            ? "(SELECT COUNT(*) FROM katalog k WHERE k.id_penyedia_arsip = p.id_penyedia_arsip AND TRIM(k.url_pdf) <> '')"
            : '0';
        $select = "p.*, $countNaskah AS jumlah_naskah, $iiifExpr AS jumlah_iiif, $pdfExpr AS jumlah_pdf";
        $from = 'FROM tb_penyedia_arsip p';
        $order = 'ORDER BY p.urutan ASC, p.id_penyedia_arsip DESC';

        if ($f['q'] !== '') {
            $add('(p.nama LIKE ? OR p.web_proyek LIKE ? OR p.keterangan LIKE ? OR p.email_kontak LIKE ?)', 'ssss', [$like, $like, $like, $like]);
        }
        if ($f['dari'] !== '') $add('DATE(p.created_at) >= ?', 's', [$f['dari']]);
        if ($f['sampai'] !== '') $add('DATE(p.created_at) <= ?', 's', [$f['sampai']]);
        if ($f['aktif'] !== 'semua') $add($f['aktif'] === 'aktif' ? 'p.aktif = 1' : 'p.aktif = 0');
        if ($f['ada_naskah']) $add("$countNaskah > 0");
        if ($f['digital'] === 'iiif') $add("$iiifExpr > 0");
        elseif ($f['digital'] === 'pdf') $add("$pdfExpr > 0");
        elseif ($f['digital'] === 'keduanya') $add("($iiifExpr > 0 OR $pdfExpr > 0)");
        elseif ($f['digital'] === 'tanpa') $add("($iiifExpr = 0 AND $pdfExpr = 0)");
    }

    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : 'WHERE 1=1';
    $countStmt = $conn->prepare("SELECT COUNT(*) AS total $from $where");
    if ($params) $countStmt->bind_param($types, ...$params);
    $countStmt->execute();
    $total = (int) $countStmt->get_result()->fetch_assoc()['total'];

    $perPage = $print ? 500 : 50;
    $page = $print ? 1 : max(1, lp_int($_GET['halaman'] ?? 1));
    $pages = $total > 0 ? (int) ceil($total / $perPage) : 0;
    if ($pages > 0) $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;
    $limit = max(0, min($perPage, $total - $offset));

    $rows = [];
    if ($limit > 0) {
        $sql = "SELECT $select $from $where $order LIMIT ? OFFSET ?";
        $dataStmt = $conn->prepare($sql);
        $allTypes = $types . 'ii';
        $allParams = array_merge($params, [$limit, $offset]);
        $dataStmt->bind_param($allTypes, ...$allParams);
        $dataStmt->execute();
        $rows = $dataStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    $renderRow = function (array $row) use ($domain): string {
        if ($domain === 'naskah') {
            $judul = lp_h($row['judul'] ?? '-');
            $edit = BASE_URL . '/admin/index.php?page=form-edit&id=' . (int) $row['id'];
            $detail = BASE_URL . '/detail.php?id=' . (int) $row['id'];
            $status = lp_h($row['izin_publikasi'] ?? 'terbit');
            $tone = $status === 'terbit' ? 'success' : ($status === 'menunggu' ? 'warning' : 'danger');
            $lokasi = lp_h($row['nama_tempat'] ?? '-');
            $penyedia = lp_h($row['penyedia_nama'] ?? ($row['penyedia_akses'] ?? '-'));
            $mode = lp_h($row['mode_akses_fisik'] ?? '-');
            $update = lp_h($row['tanggal_update'] ?? '-');
            return '<tr>'
                . '<td class="laporan-id">#' . (int) $row['id'] . '</td>'
                . '<td><a href="' . lp_h($edit) . '" class="laporan-link fw-semibold">' . $judul . '</a>'
                . '<div class="laporan-sub">' . lp_h($row['kode_inventaris'] ?? '-') . '</div></td>'
                . '<td>' . $lokasi . '<div class="laporan-sub">' . lp_h($row['negara'] ?? '-') . '</div></td>'
                . '<td>' . lp_badge($status, $tone) . (!empty($row['sensitif_adat']) ? ' ' . lp_badge('Sensitif adat', 'warning') : '') . '</td>'
                . '<td>' . lp_h($mode) . '</td>'
                . '<td>' . lp_digital_badges($row) . '</td>'
                . '<td>' . $penyedia . '</td>'
                . '<td>' . lp_h($row['penginput_awal'] ?? '-') . '</td>'
                . '<td class="laporan-tanggal">' . $update . '</td>'
                . '<td>' . lp_license_note($row) . '</td>'
                . '<td class="laporan-aksi"><a href="' . lp_h($detail) . '" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a></td>'
                . '</tr>';
        }
        if ($domain === 'lokasi') {
            $id = (int) $row['id_lokasi'];
            $edit = BASE_URL . '/admin/index.php?page=form-edit_lokasi&id=' . $id;
            $jenis = lp_h($row['jenis_koleksi'] ?? 'institusi');
            $izin = !empty($row['izin_tampil_alamat']);
            return '<tr>'
                . '<td class="laporan-id">#' . $id . '</td>'
                . '<td><a href="' . lp_h($edit) . '" class="laporan-link fw-semibold">' . lp_h($row['nama_tempat'] ?? '-') . '</a></td>'
                . '<td>' . lp_badge($jenis, $jenis === 'institusi' ? 'primary' : 'warning') . '</td>'
                . '<td>' . lp_h($row['negara'] ?? '-') . '</td>'
                . '<td>' . lp_wilayah($row) . '</td>'
                . '<td class="laporan-alamat">' . lp_h($row['alamat'] ?? '-') . '</td>'
                . '<td>' . lp_badge($izin ? 'Tampil' : 'Tersembunyi', $izin ? 'success' : 'secondary') . '</td>'
                . '<td>' . number_format((int) ($row['jumlah_naskah'] ?? 0), 0, ',', '.') . '</td>'
                . '<td>' . (trim((string) ($row['foto_lokasi'] ?? '')) !== '' ? 'Ada' : '—') . '</td>'
                . '<td class="laporan-tanggal">' . lp_h($row['tanggal_input'] ?? '-') . '</td>'
                . '</tr>';
        }
        $id = (int) $row['id_penyedia_arsip'];
        $edit = BASE_URL . '/admin/index.php?page=manage-referensi&tab=penyedia';
        $web = trim((string) ($row['web_proyek'] ?? ''));
        $webHtml = $web !== '' && filter_var($web, FILTER_VALIDATE_URL)
            ? '<a href="' . lp_h($web) . '" target="_blank" rel="noopener noreferrer" class="laporan-link">' . lp_h($web) . '</a>'
            : lp_h($web !== '' ? $web : '-');
        return '<tr>'
            . '<td class="laporan-id">#' . $id . '</td>'
            . '<td><a href="' . lp_h($edit) . '" class="laporan-link fw-semibold">' . lp_h($row['nama'] ?? '-') . '</a></td>'
            . '<td>' . $webHtml . '</td>'
            . '<td>' . (trim((string) ($row['logo_url'] ?? '')) !== '' ? 'Ada' : '—') . '</td>'
            . '<td>' . lp_h($row['email_kontak'] ?? '-') . '</td>'
            . '<td>' . lp_badge(!empty($row['aktif']) ? 'Aktif' : 'Nonaktif', !empty($row['aktif']) ? 'success' : 'secondary') . '</td>'
            . '<td>' . number_format((int) ($row['jumlah_naskah'] ?? 0), 0, ',', '.') . '</td>'
            . '<td>' . number_format((int) ($row['jumlah_iiif'] ?? 0), 0, ',', '.') . '</td>'
            . '<td>' . number_format((int) ($row['jumlah_pdf'] ?? 0), 0, ',', '.') . '</td>'
            . '<td class="laporan-keterangan">' . lp_h($row['keterangan'] ?? '-') . '</td>'
            . '<td class="laporan-tanggal">' . lp_h($row['updated_at'] ?? $row['created_at'] ?? '-') . '</td>'
            . '</tr>';
    };

    $renderCard = function (array $row) use ($domain): string {
        if ($domain === 'naskah') {
            $judul = lp_h($row['judul'] ?? '-');
            $status = lp_h($row['izin_publikasi'] ?? 'terbit');
            $tone = $status === 'terbit' ? 'success' : ($status === 'menunggu' ? 'warning' : 'danger');
            return '<div class="col"><div class="card laporan-card h-100 shadow-sm border-0">'
                . '<div class="card-body"><div class="d-flex justify-content-between gap-2 mb-2">'
                . lp_badge('#' . (int) $row['id'], 'light') . lp_badge($status, $tone) . '</div>'
                . '<h6 class="laporan-card-title mb-1">' . $judul . '</h6>'
                . '<p class="laporan-card-meta mb-2"><i class="fa-solid fa-location-dot me-1" aria-hidden="true"></i>' . lp_h($row['nama_tempat'] ?? '-') . '</p>'
                . '<div class="mb-2">' . lp_digital_badges($row) . '</div>'
                . '<p class="laporan-card-note mb-2">' . lp_h($row['penyedia_nama'] ?? ($row['penyedia_akses'] ?? 'Provenansi belum tercatat')) . '</p>'
                . '<div class="laporan-card-foot"><a href="' . lp_h(BASE_URL . '/admin/index.php?page=form-edit&id=' . (int) $row['id']) . '" class="laporan-link">Edit naskah</a>'
                . '<a href="' . lp_h(BASE_URL . '/detail.php?id=' . (int) $row['id']) . '" target="_blank" rel="noopener noreferrer" class="laporan-link">Detail <i class="fa-solid fa-arrow-up-right-from-square ms-1" aria-hidden="true"></i></a></div>'
                . '</div></div></div>';
        }
        if ($domain === 'lokasi') {
            return '<div class="col"><div class="card laporan-card h-100 shadow-sm border-0">'
                . '<div class="card-body">' . lp_badge('#' . (int) $row['id_lokasi'], 'light')
                . '<h6 class="laporan-card-title mb-1 mt-2">' . lp_h($row['nama_tempat'] ?? '-') . '</h6>'
                . '<p class="laporan-card-meta mb-2">' . lp_h($row['negara'] ?? '-') . ' · ' . lp_wilayah($row) . '</p>'
                . '<p class="laporan-card-note mb-2">' . lp_h($row['jenis_koleksi'] ?? 'institusi') . ' · ' . number_format((int) ($row['jumlah_naskah'] ?? 0), 0, ',', '.') . ' naskah</p>'
                . '<p class="laporan-card-note small mb-0">Alamat: ' . lp_h($row['alamat'] ?? '-') . '</p>'
                . '</div></div></div>';
        }
        return '<div class="col"><div class="card laporan-card h-100 shadow-sm border-0">'
            . '<div class="card-body">' . lp_badge('#' . (int) $row['id_penyedia_arsip'], 'light')
            . (!empty($row['aktif']) ? lp_badge('Aktif', 'success') : lp_badge('Nonaktif', 'secondary'))
            . '<h6 class="laporan-card-title mb-1 mt-2">' . lp_h($row['nama'] ?? '-') . '</h6>'
            . '<p class="laporan-card-note mb-2">' . lp_h($row['keterangan'] ?? '-') . '</p>'
            . '<div class="laporan-card-meta">IIIF ' . number_format((int) ($row['jumlah_iiif'] ?? 0), 0, ',', '.')
            . ' · PDF ' . number_format((int) ($row['jumlah_pdf'] ?? 0), 0, ',', '.')
            . ' · naskah ' . number_format((int) ($row['jumlah_naskah'] ?? 0), 0, ',', '.') . '</div>'
            . '</div></div></div>';
    };

    $headers = [
        'naskah' => ['ID', 'Judul / Kode', 'Lokasi', 'Status', 'Akses fisik', 'Digital', 'Penyedia', 'Penginput', 'Update', 'Lisensi', ''],
        'lokasi' => ['ID', 'Nama tempat', 'Jenis', 'Negara', 'Wilayah', 'Alamat (internal)', 'Izin alamat', 'Naskah', 'Foto', 'Input'],
        'penyedia' => ['ID', 'Penyedia', 'Web proyek', 'Logo', 'Email', 'Aktif', 'Naskah', 'IIIF', 'PDF', 'Keterangan', 'Update'],
    ];

    if (!$rows) {
        $html = lp_empty('Tidak ada baris yang cocok dengan kombinasi filter ini.');
    } elseif ($view === 'kartu' && !$print) {
        $html = '<div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">' . implode('', array_map($renderCard, $rows)) . '</div>'
            . lp_pagination($page, $pages, $total);
    } else {
        $head = '';
        foreach ($headers[$domain] as $label) $head .= '<th scope="col">' . lp_h($label) . '</th>';
        $body = implode('', array_map($renderRow, $rows));
        $html = '<div class="table-responsive laporan-table-wrap"><table class="table table-hover table-sm laporan-table mb-0">'
            . '<thead><tr>' . $head . '</tr></thead><tbody>' . $body . '</tbody></table></div>'
            . lp_pagination($page, $pages, $total);
    }

    $filterSummary = lp_filter_summary($f, $domain);
    if ($print) {
        $domainLabel = ['naskah' => 'Naskah', 'lokasi' => 'Lokasi & Koleksi', 'penyedia' => 'Penyedia Arsip'][$domain];
        $printed = count($rows);
        $batas = $printed < $total
            ? '<p class="laporan-print-warning">Menampilkan ' . number_format($printed, 0, ',', '.') . ' dari ' . number_format($total, 0, ',', '.') . ' baris (batas cetak 500).</p>'
            : '';
        $html = '<div class="laporan-print-doc">'
            . '<header class="laporan-print-head"><p class="laporan-print-brand">KANDAGA · LAPORAN INTERNAL</p>'
            . '<h1>' . lp_h($domainLabel) . '</h1>'
            . '<p>Dicetak: ' . lp_h(date('d/m/Y H:i')) . ' WIB · Baris: ' . number_format($printed, 0, ',', '.') . ' dari ' . number_format($total, 0, ',', '.') . '</p>'
            . '<p class="laporan-print-filter">' . lp_h($filterSummary) . '</p>' . $batas . '</header>' . $html
            . '<footer class="laporan-print-foot">Laporan internal KANDAGA untuk analisis manual · hak data mengikuti matriks lisensi dan ketentuan penyedia.</footer></div>';
    } else {
        $from = $total > 0 ? ($offset + 1) : 0;
        $to = $offset + count($rows);
        $html = '<div class="laporan-meta"><span>Menampilkan <strong>' . number_format($from, 0, ',', '.') . '–' . number_format($to, 0, ',', '.')
            . '</strong> dari <strong>' . number_format($total, 0, ',', '.') . '</strong> baris</span>'
            . '<span class="text-muted">' . lp_h($filterSummary) . '</span></div>' . $html;
    }

    kandagaJson(true, 'Laporan siap.', [
        'domain' => $domain,
        'view' => $view,
        'html' => $html,
        'total' => $total,
        'page' => $page,
        'pages' => $pages,
        'perPage' => $perPage,
        'printed' => count($rows),
        'filterSummary' => $filterSummary,
        'print' => $print,
    ]);
} catch (Throwable $error) {
    kandagaFailure($error);
}
