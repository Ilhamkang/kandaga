<?php
require_once __DIR__ . '/includes/request.php';
kandagaAuthorize(true);
if ($_SERVER['REQUEST_METHOD'] === 'POST') kandagaCsrf();

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/digital-provider.php';

$ready = kandagaDigitalProviderSchemaReady($conn);
$flash = ['status' => '', 'message' => ''];
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$js = static fn($value): string => htmlspecialchars(
    json_encode((string) $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

if ($ready && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['hapus_penyedia'])) {
            $id = filter_var($_POST['id_penyedia_arsip'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id) throw new InvalidArgumentException('Penyedia tidak valid.');
            if (kandagaDigitalProviderUsage($conn, (int) $id) > 0) {
                throw new InvalidArgumentException('Penyedia masih dipakai naskah. Lepaskan relasinya terlebih dahulu.');
            }
            $stmt = $conn->prepare('DELETE FROM tb_penyedia_arsip WHERE id_penyedia_arsip = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $flash = ['status' => 'success', 'message' => 'Penyedia arsip digital dihapus.'];
        } elseif (isset($_POST['simpan_penyedia'])) {
            $id = filter_var($_POST['id_penyedia_arsip'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $id = $id ? (int) $id : 0;
            $checked = kandagaDigitalProviderSanitize($_POST);
            if ($checked['errors']) {
                throw new InvalidArgumentException(implode(' ', $checked['errors']));
            }
            $data = $checked['data'];
            if ($id > 0) {
                $stmt = $conn->prepare(
                    'UPDATE tb_penyedia_arsip SET nama=?, web_proyek=?, logo_url=?, keterangan=?,
                     email_kontak=?, urutan=?, aktif=?, updated_at=NOW()
                     WHERE id_penyedia_arsip=?'
                );
                $stmt->bind_param(
                    'sssssiii',
                    $data['nama'], $data['web_proyek'], $data['logo_url'], $data['keterangan'],
                    $data['email_kontak'], $data['urutan'], $data['aktif'], $id
                );
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO tb_penyedia_arsip (nama, web_proyek, logo_url, keterangan,
                     email_kontak, urutan, aktif) VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param(
                    'sssssii',
                    $data['nama'], $data['web_proyek'], $data['logo_url'], $data['keterangan'],
                    $data['email_kontak'], $data['urutan'], $data['aktif']
                );
            }
            $stmt->execute();
            $stmt->close();
            $flash = ['status' => 'success', 'message' => 'Penyedia arsip digital disimpan.'];
        }
    } catch (Throwable $error) {
        $message = str_contains($error->getMessage(), 'Duplicate')
            ? 'Nama penyedia sudah digunakan.'
            : $error->getMessage();
        $flash = ['status' => 'danger', 'message' => $message];
    }
}

$providers = [];
if ($ready) {
    $result = $conn->query(
        'SELECT id_penyedia_arsip, nama, web_proyek, logo_url, keterangan,
                email_kontak, urutan, aktif
         FROM tb_penyedia_arsip ORDER BY urutan, nama'
    );
    while ($row = $result->fetch_assoc()) {
        $providers[] = $row;
    }
}
?>
<?php if (!defined('KANDAGA_ADMIN_SHELL')): ?><div class="container-fluid admin-module-surface py-4"><?php endif; ?>

<?php kandagaPageHeader('Penyedia Arsip Digital', 'fa-handshake', 'Kelola identitas proyek digitalisasi yang ditampilkan ringkas pada viewer IIIF.'); ?>

<?php if (!$ready): ?>
    <div class="alert alert-warning" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2" aria-hidden="true"></i>
        Struktur pendukung belum tersedia. Jalankan <code>migrations/024_digital_provider.sql</code> terlebih dahulu.
    </div>
<?php else: ?>
    <?php if ($flash['message'] !== ''): ?>
        <div class="alert alert-<?= $e($flash['status']) ?> alert-dismissible fade show" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex align-items-center justify-content-between gap-3 py-3">
            <div>
                <h2 class="h6 mb-0">Daftar Penyedia</h2>
                <div class="small text-muted"><?= count($providers) ?> entri</div>
            </div>
            <button type="button" class="btn btn-sm btn-primary" onclick="resetPenyedia()">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tambah Penyedia
            </button>
        </div>
        <div class="card-body p-0">
            <?php if (!$providers): ?>
                <p class="text-muted text-center py-4 mb-0">Belum ada penyedia arsip digital.</p>
            <?php else: ?>
                <div class="admin-scroll-table">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Web Proyek</th>
                                <th>Logo</th>
                                <th>Kontak</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($providers as $provider): ?>
                                <?php
                                $logo = trim((string) ($provider['logo_url'] ?? ''));
                                $logoSafe = filter_var($logo, FILTER_VALIDATE_URL)
                                    && in_array(strtolower((string) parse_url($logo, PHP_URL_SCHEME)), ['http', 'https'], true)
                                    ? $logo : '';
                                ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= $e($provider['nama']) ?></div>
                                        <?php if (trim((string) ($provider['keterangan'] ?? '')) !== ''): ?>
                                            <div class="small text-muted"><?= $e(mb_strimwidth((string) $provider['keterangan'], 0, 90, '…')) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (trim((string) ($provider['web_proyek'] ?? '')) !== ''): ?>
                                            <a href="<?= $e($provider['web_proyek']) ?>" target="_blank" rel="noopener noreferrer"><?= $e($provider['web_proyek']) ?></a>
                                        <?php else: ?>
                                            <span class="text-muted fst-italic">Belum tercatat</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($logoSafe !== ''): ?>
                                            <img src="<?= $e($logoSafe) ?>" alt="Logo <?= $e($provider['nama']) ?>" style="max-height:28px;max-width:100px;object-fit:contain;">
                                        <?php else: ?>
                                            <span class="text-muted fst-italic">Belum tercatat</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $e($provider['email_kontak'] ?: 'Belum tercatat') ?></td>
                                    <td>
                                        <span class="badge rounded-pill <?= (int) $provider['aktif'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                                            <?= (int) $provider['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-light text-warning kandaga-action-btn"
                                                data-bs-toggle="tooltip" title="Edit" aria-label="Edit penyedia"
                                                onclick="editPenyedia(<?= (int) $provider['id_penyedia_arsip'] ?>, <?= $js($provider['nama']) ?>, <?= $js($provider['web_proyek']) ?>, <?= $js($provider['logo_url']) ?>, <?= $js($provider['keterangan']) ?>, <?= $js($provider['email_kontak']) ?>, <?= (int) $provider['urutan'] ?>, <?= (int) $provider['aktif'] ?>)">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                        </button>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus penyedia ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
                                            <input type="hidden" name="id_penyedia_arsip" value="<?= (int) $provider['id_penyedia_arsip'] ?>">
                                            <button type="submit" name="hapus_penyedia" value="1" class="btn btn-sm btn-light text-danger kandaga-action-btn"
                                                    data-bs-toggle="tooltip" title="Hapus" aria-label="Hapus penyedia">
                                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <div class="modal fade" id="modalPenyedia" tabindex="-1" aria-labelledby="modalPenyediaTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form method="POST" class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
                <input type="hidden" name="id_penyedia_arsip" id="id_penyedia_arsip">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPenyediaTitle"><i class="fa-solid fa-handshake me-2" aria-hidden="true"></i>Penyedia Arsip Digital</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="nama_penyedia">Nama Penyedia <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="nama_penyedia" class="form-control" maxlength="255" required placeholder="Mis. DREAMSEA">
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="web_proyek">Web Proyek</label>
                            <input type="url" name="web_proyek" id="web_proyek" class="form-control" maxlength="255" placeholder="https://dreamsea.co">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="logo_url">URL Logo Penyedia</label>
                            <input type="url" name="logo_url" id="logo_url" class="form-control" maxlength="255" placeholder="https://…/logo.png">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label" for="keterangan_penyedia">Keterangan Proyek Digitalisasi</label>
                        <textarea name="keterangan" id="keterangan_penyedia" class="form-control" rows="3" maxlength="500" placeholder="Informasi deskriptif tentang proyek digitalisasi."></textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="email_kontak">Informasi Kontak</label>
                            <input type="email" name="email_kontak" id="email_kontak" class="form-control" maxlength="255" placeholder="nama@lembaga.id">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="urutan_penyedia">Urutan</label>
                            <input type="number" name="urutan" id="urutan_penyedia" class="form-control" min="0" max="9999" value="0">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" role="switch" name="aktif" id="aktif_penyedia" checked>
                                <label class="form-check-label" for="aktif_penyedia">Aktif</label>
                            </div>
                        </div>
                    </div>
                    <p class="small text-muted mb-0 mt-3">Logo memakai URL eksternal. KANDAGA tidak mengunduh atau menyimpan logo maupun citra naskah penyedia.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_penyedia" value="1" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function resetPenyedia() {
            document.getElementById('id_penyedia_arsip').value = '';
            document.getElementById('nama_penyedia').value = '';
            document.getElementById('web_proyek').value = '';
            document.getElementById('logo_url').value = '';
            document.getElementById('keterangan_penyedia').value = '';
            document.getElementById('email_kontak').value = '';
            document.getElementById('urutan_penyedia').value = '0';
            document.getElementById('aktif_penyedia').checked = true;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPenyedia')).show();
        }

        function editPenyedia(id, nama, web, logo, keterangan, email, urutan, aktif) {
            document.getElementById('id_penyedia_arsip').value = id;
            document.getElementById('nama_penyedia').value = nama;
            document.getElementById('web_proyek').value = web;
            document.getElementById('logo_url').value = logo;
            document.getElementById('keterangan_penyedia').value = keterangan;
            document.getElementById('email_kontak').value = email;
            document.getElementById('urutan_penyedia').value = urutan;
            document.getElementById('aktif_penyedia').checked = Number(aktif) === 1;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPenyedia')).show();
        }
    </script>
<?php endif; ?>

<?php if (!defined('KANDAGA_ADMIN_SHELL')): ?></div><?php endif; ?>
