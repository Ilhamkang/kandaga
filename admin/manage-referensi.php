<?php
require_once __DIR__.'/includes/request.php';
require_once __DIR__.'/includes/catalog-preferences.php';
kandagaAuthorize(true);
$tabs = kandagaPreferenceDefinitions();
$param = static fn($name) => is_string($_GET[$name] ?? null) ? trim($_GET[$name]) : '';
$tab = isset($tabs[$param('tab')]) ? $param('tab') : 'aksara';
$def = $tabs[$tab];
$providerReady = kandagaDigitalProviderSchemaReady($conn);
$available = $tab !== 'penyedia' || $providerReady;
$e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$number = static fn($n) => number_format($n, 0, ',', '.');
$q = mb_substr($param('q'), 0, 120);
$usage = $param('relasi');
$sort = $param('urut');
$pg = max(1, (int)$param('hal'));
$url = static function(array $changes = []) use ($tab, $q, $usage, $sort, $pg) {
    $filters = ['page'=>'manage-referensi','tab'=>$tab,'q'=>$q,'relasi'=>$usage,'urut'=>$sort,'hal'=>$pg];
    return 'index.php?'.http_build_query(array_filter(array_replace($filters, $changes), static fn($v) => $v !== ''));
};
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kandagaCsrf();
    try {
        if (!$available) throw new InvalidArgumentException('Data penyedia belum tersedia.');
        $_SESSION['pref_notice'] = ['success', kandagaSavePreference($conn, $tab, $def)];
    } catch (InvalidArgumentException $error) {
        $_SESSION['pref_notice'] = ['warning', $error->getMessage()];
    } catch (Throwable $error) {
        error_log('Preferensi katalog: '.$error->getMessage());
        $_SESSION['pref_notice'] = ['danger', match ($error->getCode()) {
            1062 => 'Nama sudah digunakan.', 1451 => 'Entri masih digunakan data lain.',
            default => 'Perubahan gagal disimpan. Silakan coba lagi.',
        }];
    }
    header('Location: '.$url(), true, 303);
    exit;
}
$notice = $_SESSION['pref_notice'] ?? null;
unset($_SESSION['pref_notice']);
$counts = [];
foreach ($tabs as $key => $item) {
    $counts[$key] = $key === 'penyedia' && !$providerReady ? null :
        (int)$conn->query("SELECT COUNT(*) FROM {$item['master']}")->fetch_row()[0];
}
kandagaPageHeader('Preferensi Katalog', 'fa-scroll', 'Kelola data acuan katalog dan lihat naskah yang menggunakan setiap entri.');
?>
<nav class="bib-tabs pref-tabs" aria-label="Preferensi katalog">
    <?php foreach ($tabs as $key => $item): ?>
        <a class="bib-tab bib-<?= $item['color'] ?>" href="index.php?page=manage-referensi&amp;tab=<?= $key ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>>
            <i class="fa-solid <?= $item['icon'] ?>" aria-hidden="true"></i>
            <?= $item['label'] ?><strong><?= $counts[$key] === null ? '—' : $number($counts[$key]) ?></strong>
        </a>
    <?php endforeach; ?>
</nav>
<?php if (!$available): ?>
    <div class="alert alert-warning">Data penyedia belum tersedia. Periksa migrasi 024 di Pusat Pembaruan.</div>
    <?php return; ?>
<?php endif; ?>
<?php
$table = $def['master'];
$pk = $def['id'];
$name = $def['name'];
$columns = [$name=>'Nama'] + $def['fields'];
[$from, $field] = kandagaPreferenceRelation($def);
$where = [];
$params = [];
if ($q !== '') {
    $search = [];
    foreach (array_keys($columns) as $column) {
        if (in_array($column, ['aktif','urutan','logo_url'], true)) continue;
        $search[] = "m.$column LIKE ?";
        $params[] = "%$q%";
    }
    $where[] = '('.implode(' OR ', $search).')';
}
if ($usage === 'ada') $where[] = 'r.total IS NOT NULL';
if ($usage === 'kosong') $where[] = 'r.total IS NULL';
$base = " FROM $table m LEFT JOIN (
    SELECT $field AS ref_id, COUNT(DISTINCT k.id) AS total FROM $from GROUP BY $field
) r ON r.ref_id=m.$pk".($where ? ' WHERE '.implode(' AND ', $where) : '');
$total = $where ? (int)kandagaPrefQuery($conn, 'SELECT COUNT(*)'.$base, $params)->get_result()->fetch_row()[0] : $counts[$tab];
$pages = max(1, (int)ceil($total / 30));
$pg = min($pg, $pages);
$offset = ($pg - 1) * 30;
$order = match ($sort) {
    'banyak'=>'linked_count DESC, ', 'sedikit'=>'linked_count ASC, ', 'nama'=>'',
    default=>$tab === 'penyedia' ? 'm.urutan, ' : '',
};
$fields = implode(', m.', [$pk, ...array_keys($columns)]);
if ($tab === 'lokasi') $fields .= ', m.foto_lokasi';
$rows = kandagaPrefQuery($conn, "SELECT m.$fields, COALESCE(r.total,0) AS linked_count".$base.
    " ORDER BY $order m.$name, m.$pk LIMIT 30 OFFSET $offset", $params)->get_result();
$label = $def['label'];
?>
<?php if ($notice): ?><div class="alert alert-<?= $e($notice[0]) ?>" role="status"><?= $e($notice[1]) ?></div><?php endif; ?>
<section class="pref-panel">
    <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
        <h2 class="h5 mb-0 me-auto"><?= $label ?></h2>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#prefEditor">
            <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tambah <?= $tab === 'penyedia' ? 'Penyedia' : $label ?>
        </button>
    </div>
    <form method="get" action="index.php" class="pref-filters mb-3">
        <input type="hidden" name="page" value="manage-referensi">
        <input type="hidden" name="tab" value="<?= $tab ?>">
        <input class="form-control form-control-sm" type="search" name="q" value="<?= $e($q) ?>" placeholder="Cari <?= mb_strtolower($label) ?>…" aria-label="Cari <?= $label ?>">
        <select name="relasi" class="form-select form-select-sm" aria-label="Penggunaan">
            <option value="">Semua penggunaan</option>
            <option value="ada" <?= $usage === 'ada' ? 'selected' : '' ?>>Sudah digunakan</option>
            <option value="kosong" <?= $usage === 'kosong' ? 'selected' : '' ?>>Belum digunakan</option>
        </select>
        <select name="urut" class="form-select form-select-sm" aria-label="Urutkan">
            <?php if ($tab === 'penyedia'): ?><option value="">Urutan penyedia</option><?php endif; ?>
            <option value="nama" <?= $sort === 'nama' ? 'selected' : '' ?>>Nama A–Z</option>
            <option value="banyak" <?= $sort === 'banyak' ? 'selected' : '' ?>>Naskah terbanyak</option>
            <option value="sedikit" <?= $sort === 'sedikit' ? 'selected' : '' ?>>Naskah tersedikit</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
        <?php if ($q !== '' || $usage || $sort): ?><a class="btn btn-sm btn-link" href="index.php?page=manage-referensi&amp;tab=<?= $tab ?>">Reset</a><?php endif; ?>
    </form>
    <div class="d-flex align-items-center flex-wrap gap-3 small text-muted mb-2">
        <span class="me-auto"><?= $total ? ($offset+1).'–'.($offset+$rows->num_rows).' dari ' : '' ?><?= $number($total) ?> entri</span>
        <?php
        $switches = ['prefCompactRows'=>'Baris padat'];
        if ($tab === 'bahasa') $switches['prefShowIso'] = 'Kode ISO';
        if ($tab === 'lokasi') $switches['prefShowPhoto'] = 'Foto';
        foreach ($switches as $switch => $caption): ?>
            <label class="form-check form-switch mb-0"><input type="checkbox" class="form-check-input pref-setting" id="<?= $switch ?>" role="switch"> <?= $caption ?></label>
        <?php endforeach; ?>
    </div>
    <table class="table align-middle pref-table" aria-label="<?= $label ?>">
        <thead><tr><th scope="col">Nama &amp; keterangan</th><th scope="col">Relasi Naskah</th><th scope="col" class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php while ($r = $rows->fetch_assoc()):
            $id = (int)$r[$pk];
            $count = (int)$r['linked_count'];
            $description = $r['deskripsi'] ?? $r['keterangan'] ?? '';
            $logo = $r['logo_url'] ?? '';
            $web = $r['web_proyek'] ?? '';
        ?>
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <?php if (!empty($r['foto_lokasi'])): ?><img class="pref-photo-col" src="<?= BASE_URL ?>/assets/images/<?= rawurlencode($r['foto_lokasi']) ?>" alt="" loading="lazy"><?php endif; ?>
                        <?php if (preg_match('~^https?://~i', $logo)): ?><img src="<?= $e($logo) ?>" alt="" loading="lazy" referrerpolicy="no-referrer"><?php endif; ?>
                        <div>
                            <strong><?= $e($r[$name]) ?></strong>
                            <?php if (!empty($r['kode_iso'])): ?><span class="pref-iso-col badge text-bg-light"><?= $e($r['kode_iso']) ?></span><?php endif; ?>
                            <?php if (!empty($r['negara'])): ?> · <?= $e($r['negara']) ?><?php endif; ?>
                            <?php if (!empty($r['tahun_ditemukan'])): ?> · <?= $e($r['tahun_ditemukan']) ?><?php endif; ?>
                            <?php if ($tab === 'penyedia'): ?>
                                <span class="badge <?= $r['aktif'] ? 'bg-success' : 'bg-secondary' ?>"><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></span>
                                <div class="small">
                                    <?php if (preg_match('~^https?://~i', $web)): ?><a href="<?= $e($web) ?>" target="_blank" rel="noopener noreferrer">Web proyek ↗</a><?php endif; ?>
                                    <?= $e($r['email_kontak']) ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($description): ?><div class="small text-muted"><?= $e(mb_strimwidth($description, 0, 125, '…')) ?></div><?php endif; ?>
                        </div>
                    </div>
                </td>
                <td>
                    <?php if ($count): ?>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#bibRelated" data-bib-id="<?= $id ?>" data-bib-title="<?= $e($r[$name]) ?>">
                        <i class="fa-solid fa-link" aria-hidden="true"></i> <?= $number($count) ?> naskah
                    </button>
                    <?php else: ?><small class="text-muted">Belum digunakan</small><?php endif; ?>
                </td>
                <td class="text-end">
                    <div class="d-inline-flex gap-1">
                        <button type="button" class="btn btn-sm btn-light text-warning" data-bs-toggle="modal" data-bs-target="#prefEditor"
                            data-entry="<?= $e(json_encode($r, JSON_INVALID_UTF8_SUBSTITUTE)) ?>" aria-label="Edit <?= $e($r[$name]) ?>"><i class="fa-solid fa-pen-to-square"></i></button>
                        <?php if ($count): ?>
                            <span title="Digunakan oleh <?= $number($count) ?> naskah"><button type="button" class="btn btn-sm btn-light" disabled aria-label="Tidak dapat dihapus: digunakan oleh <?= $count ?> naskah"><i class="fa-solid fa-lock"></i></button></span>
                        <?php else: ?>
                            <form method="post" class="kandaga-confirm-form" data-confirm-message="Hapus <?= $e($r[$name]) ?>?">
                                <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="del_<?= $tab ?>" value="<?= $id ?>">
                                <button type="submit" class="btn btn-sm btn-light text-danger" aria-label="Hapus <?= $e($r[$name]) ?>"><i class="fa-solid fa-trash-can"></i></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if (!$total): ?><tr><td class="empty-row" colspan="3">Tidak ada entri yang sesuai.</td></tr><?php endif; ?>
        </tbody>
    </table>
    <?php if ($pages > 1): ?>
        <nav class="d-flex justify-content-center gap-2 align-items-center small" aria-label="Halaman <?= $label ?>">
            <?php if ($pg > 1): ?><a rel="prev" class="btn btn-sm btn-outline-secondary" href="<?= $e($url(['hal'=>$pg-1])) ?>">Sebelumnya</a><?php endif; ?>
            <?= $pg ?> / <?= $pages ?>
            <?php if ($pg < $pages): ?><a rel="next" class="btn btn-sm btn-outline-secondary" href="<?= $e($url(['hal'=>$pg+1])) ?>">Berikutnya</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<?php $relatedSource = $tab; require __DIR__.'/includes/related-manuscripts.php'; ?>
<div class="modal fade" id="prefEditor" tabindex="-1" aria-labelledby="prefTitle" data-label="<?= $label ?>" data-images="<?= BASE_URL ?>/assets/images/">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="<?= $pk ?>" value="" data-record-id>
            <input type="hidden" name="simpan_<?= $tab ?>" value="1">
            <div class="modal-header">
                <h2 class="modal-title h5" id="prefTitle"><?= $label ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <?php foreach ($columns as $fieldName => $fieldLabel):
                    $type = match ($fieldName) {
                        'web_proyek','logo_url'=>'url', 'email_kontak'=>'email',
                        'tahun_ditemukan','urutan'=>'number', default=>'text',
                    };
                ?>
                    <div class="mb-3">
                        <label class="form-label" for="pref-<?= $fieldName ?>"><?= $fieldLabel ?></label>
                        <?php if (in_array($fieldName, ['deskripsi','alamat','keterangan'], true)): ?>
                            <textarea class="form-control" id="pref-<?= $fieldName ?>" name="<?= $fieldName ?>" rows="3" <?= $fieldName === 'keterangan' ? 'maxlength="500"' : '' ?>></textarea>
                        <?php elseif ($fieldName === 'aktif'): ?>
                            <input class="form-check-input" type="checkbox" name="aktif" id="pref-aktif" checked>
                        <?php else: ?>
                            <input class="form-control" type="<?= $type ?>" id="pref-<?= $fieldName ?>" name="<?= $fieldName ?>"
                                <?= $fieldName === $name ? 'required' : '' ?> <?= $fieldName === 'urutan' ? 'min="0" max="9999" value="0"' : '' ?>>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if ($tab === 'lokasi'): ?>
                    <img id="prefPreview" alt="Foto lokasi saat ini" width="110" class="mb-2 rounded" hidden>
                    <label for="prefPhoto" class="form-label d-block">Foto lokasi</label>
                    <input class="form-control" type="file" name="foto_lokasi" id="prefPhoto" accept="image/jpeg,image/png,image/gif,image/webp">
                <?php elseif ($tab === 'penyedia'): ?>
                    <small class="text-muted">Logo ditampilkan melalui URL eksternal. KANDAGA tidak menyimpan berkas logo penyedia.</small>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
<script src="<?= BASE_URL ?>/admin/assets/js/admin-preferensi.js?v=<?= $e(kandagaVersion()) ?>"></script>
