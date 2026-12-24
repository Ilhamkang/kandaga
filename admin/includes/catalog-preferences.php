<?php
require_once __DIR__ . '/../../includes/catalog-filters.php';
require_once __DIR__ . '/../../includes/digital-provider.php';

function kandagaPreferenceDefinitions(): array {
    $catalog = kandagaCatalogFilterDefinitions();
    return [
        'aksara' => $catalog['aksara'] + [
            'label'=>'Aksara', 'icon'=>'fa-pen-fancy', 'color'=>'catalog',
            'fields'=>['deskripsi'=>'Deskripsi', 'tahun_ditemukan'=>'Tahun ditemukan'],
        ],
        'alas' => $catalog['alas_tulis'] + [
            'label'=>'Alas Tulis', 'icon'=>'fa-scroll', 'color'=>'primary', 'fields'=>[],
        ],
        'bahasa' => $catalog['bahasa'] + [
            'label'=>'Bahasa', 'icon'=>'fa-language', 'color'=>'secondary',
            'fields'=>['kode_iso'=>'Kode ISO', 'deskripsi'=>'Deskripsi'],
        ],
        'lokasi' => $catalog['id_lokasi'] + [
            'label'=>'Lokasi', 'icon'=>'fa-location-dot', 'color'=>'all',
            'fields'=>['negara'=>'Negara', 'alamat'=>'Alamat', 'deskripsi'=>'Deskripsi'],
        ],
        'penyedia' => [
            'master'=>'tb_penyedia_arsip', 'id'=>'id_penyedia_arsip', 'name'=>'nama', 'relation'=>null,
            'label'=>'Penyedia Arsip Digital', 'icon'=>'fa-cloud', 'color'=>'cloud',
            'fields'=>['web_proyek'=>'Web proyek', 'logo_url'=>'URL logo penyedia',
                'keterangan'=>'Keterangan proyek digitalisasi', 'email_kontak'=>'Email kontak', 'urutan'=>'Urutan', 'aktif'=>'Aktif'],
        ],
    ];
}

// Use the same canonical manuscript IDs as the catalog and reporting modules.
function kandagaPreferenceRelation(array $def): array {
    if (!$def['relation']) return ['katalog k', 'k.'.$def['id']];
    return ["katalog k JOIN {$def['relation']} j ON j.id_naskah=k.id", 'j.'.$def['relation_column']];
}

function kandagaPrefQuery(mysqli $conn, string $sql, array $params = []): mysqli_stmt {
    $stmt = $conn->prepare($sql);
    if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    return $stmt;
}

function kandagaSavePreference(mysqli $conn, string $tab, array $def): string {
    $table = $def['master'];
    $pk = $def['id'];
    $name = $def['name'];
    $delete = isset($_POST['del_'.$tab]) || ($tab === 'penyedia' && isset($_POST['hapus_penyedia']));
    $rawId = $_POST['del_'.$tab] ?? $_POST[$pk] ?? '';
    $id = $rawId === '' ? 0 : filter_var($rawId, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($id === false || ($delete && !$id)) throw new InvalidArgumentException('ID entri tidak valid.');
    if ($delete) {
        [$from, $field] = kandagaPreferenceRelation($def);
        $stmt = kandagaPrefQuery($conn, "DELETE FROM $table WHERE $pk=? AND NOT EXISTS
            (SELECT 1 FROM $from WHERE $field=?)", [$id, $id]);
        if (!$stmt->affected_rows) throw new InvalidArgumentException('Entri masih digunakan naskah atau sudah dihapus.');
        return 'Entri dihapus.';
    }
    if (!isset($_POST['simpan_'.$tab])) throw new InvalidArgumentException('Pilih tindakan yang sesuai.');
    if ($tab === 'penyedia') {
        $checked = kandagaDigitalProviderSanitize($_POST);
        if ($checked['errors']) throw new InvalidArgumentException(implode(' ', $checked['errors']));
        $data = $checked['data'];
    } else {
        $data = [];
        foreach ([$name, ...array_keys($def['fields'])] as $column) {
            $data[$column] = trim(is_string($_POST[$column] ?? null) ? $_POST[$column] : '');
        }
        if ($data[$name] === '') throw new InvalidArgumentException('Nama wajib diisi.');
        if ($tab === 'aksara') $data['tahun_ditemukan'] = (int)$data['tahun_ditemukan'];
    }
    $duplicate = kandagaPrefQuery($conn, "SELECT 1 FROM $table WHERE TRIM($name)=? AND $pk<>? LIMIT 1",
        [$data[$name], $id])->get_result()->num_rows;
    if ($duplicate) throw new InvalidArgumentException('Nama sudah digunakan pada tab ini.');
    $newPhoto = null;
    if ($tab === 'lokasi') {
        require_once __DIR__.'/upload.php';
        $newPhoto = kandagaUpload('foto_lokasi', ROOT_PATH.'/assets/images', 'lokasi');
        if ($newPhoto || !$id) $data['foto_lokasi'] = $newPhoto ?? '';
    }
    // Column names come only from the fixed definitions or the provider sanitizer.
    $columns = array_keys($data);
    $values = array_values($data);
    if ($id) {
        $set = implode('=?, ', $columns).'=?';
        if ($tab === 'penyedia') $set .= ', updated_at=NOW()';
        $sql = "UPDATE $table SET $set WHERE $pk=?";
        $values[] = $id;
    } else {
        $sql = "INSERT INTO $table (".implode(',', $columns).') VALUES ('.implode(',', array_fill(0, count($values), '?')).')';
    }
    try {
        kandagaPrefQuery($conn, $sql, $values);
    } catch (Throwable $ex) {
        if ($newPhoto) kandagaRemoveUpload(ROOT_PATH.'/assets/images', $newPhoto);
        throw $ex;
    }
    return 'Perubahan disimpan.';
}
