<?php
require_once __DIR__ . '/../includes/request.php';
$source = $_GET['source'] ?? 'bibliografi';
kandagaAuthorize($source !== 'bibliografi');
require_once __DIR__ . '/../includes/catalog-preferences.php';
$definition = is_string($source) ? (kandagaPreferenceDefinitions()[$source] ?? null) : null;
if ($source === 'bibliografi') $definition = kandagaCatalogFilterDefinitions()['bibliografi'];
if (!$definition) kandagaJson(false, 'Sumber tidak valid.', [], 400);
header('Cache-Control: no-store');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$offset = filter_input(INPUT_GET, 'offset', FILTER_VALIDATE_INT) ?? 0;
if (!$id || $id < 1 || $offset === false || $offset < 0) {
    kandagaJson(false, 'Parameter pustaka tidak valid.', [], 400);
}
try {
    $limit = 25;
    $take = $limit + 1;
    [$from, $field] = kandagaPreferenceRelation($definition);
    $stmt = $conn->prepare("SELECT DISTINCT k.id, k.judul, k.kode_inventaris, l.nama_tempat
        FROM $from
        LEFT JOIN tb_lokasi l ON l.id_lokasi=k.id_lokasi
        WHERE $field=? ORDER BY k.judul, k.id LIMIT ? OFFSET ?");
    $stmt->bind_param('iii', $id, $take, $offset);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    kandagaJson(true, '', ['items'=>array_slice($items, 0, $limit), 'more'=>count($items)>$limit]);
} catch (Throwable $e) {
    error_log('Pustaka: ' . $e->getMessage());
    kandagaJson(false, 'Daftar naskah belum dapat dimuat.', [], 500);
}
