<?php
require_once __DIR__ . '/includes/request.php';
kandagaAuthorize(true);
require_once __DIR__ . '/../config/bootstrap.php';

$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kandagaCsrf();
    try {
        $jenis = (string) ($_POST['jenis_objek'] ?? 'naskah');
        $kategori = (string) ($_POST['kategori'] ?? 'lainnya');
        $tindakan = (string) ($_POST['tindakan'] ?? 'ditangguhkan');
        $jenisAllowed = ['naskah', 'gambar', 'lokasi', 'teks', 'lainnya'];
        $kategoriAllowed = ['hak_cipta', 'privasi', 'adat', 'lainnya'];
        $tindakanAllowed = ['dihapus', 'disunting', 'ditangguhkan', 'ditolak'];
        if (!in_array($jenis, $jenisAllowed, true) || !in_array($kategori, $kategoriAllowed, true) || !in_array($tindakan, $tindakanAllowed, true)) {
            throw new InvalidArgumentException('Jenis objek, kategori, atau tindakan tidak valid.');
        }
        $permintaan = trim(strip_tags((string) ($_POST['permintaan'] ?? '')));
        $keputusan = trim(strip_tags((string) ($_POST['keputusan'] ?? '')));
        if ($permintaan === '' || $keputusan === '') {
            throw new InvalidArgumentException('Ringkasan permintaan dan keputusan wajib diisi.');
        }
        $email = trim((string) ($_POST['pemohon_email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Email pemohon tidak valid.');
        }
        $idObjek = filter_var($_POST['id_objek'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $stmt = $conn->prepare(
            'INSERT INTO kandaga_takedown_log
             (jenis_objek, id_objek, identifier, kategori, pemohon_nama, pemohon_email,
              bukti, permintaan, tindakan, keputusan, diproses_oleh, decided_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $binding = [
            $jenis,
            $idObjek ?: null,
            trim(strip_tags((string) ($_POST['identifier'] ?? ''))),
            $kategori,
            trim(strip_tags((string) ($_POST['pemohon_nama'] ?? ''))),
            $email,
            trim(strip_tags((string) ($_POST['bukti'] ?? ''))),
            $permintaan,
            $tindakan,
            $keputusan,
            (string) ($_SESSION['username'] ?? ''),
        ];
        $stmt->bind_param('sisssssssss', ...$binding);
        $stmt->execute();
        $stmt->close();
        $notice = 'Catatan keputusan take-down tersimpan.';
    } catch (Throwable $error) {
        $error = $error instanceof InvalidArgumentException ? $error->getMessage() : 'Gagal menyimpan catatan take-down.';
    }
}

$logs = [];
$tableReady = (int) $conn->query("SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'kandaga_takedown_log'")->fetch_assoc()['n'] === 1;
if ($tableReady) {
    $result = $conn->query('SELECT * FROM kandaga_takedown_log ORDER BY created_at DESC, id DESC LIMIT 50');
    if ($result) {
        while ($row = $result->fetch_assoc()) $logs[] = $row;
    }
}
$escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<?php if (!defined('KANDAGA_ADMIN_SHELL')): ?><div class="container-fluid admin-module-surface py-4"><?php endif; ?>
    <?php kandagaPageHeader('Log Take-down', 'fa-shield-halved', 'Catatan permintaan penurunan konten dan keputusan yang diambil.'); ?>

    <?php if ($notice !== ''): ?><div class="alert alert-success small"><?= $escape($notice) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-danger small"><?= $escape($error) ?></div><?php endif; ?>

    <?php if (!$tableReady): ?>
        <div class="alert alert-warning">Tabel <code>kandaga_takedown_log</code> belum tersedia. Jalankan migrasi <code>025_legal_distribution.sql</code> terlebih dahulu.</div>
    <?php endif; ?>

    <div class="card shadow-sm border-0 card-custom mb-4">
        <div class="card-body">
            <h5 class="mb-3"><i class="fa-solid fa-plus me-2"></i>Catat Keputusan Baru</h5>
            <form method="post" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token'] ?? '') ?>">
                <div class="col-md-4">
                    <label class="form-label">Jenis Objek</label>
                    <select name="jenis_objek" class="form-control">
                        <option value="naskah">Naskah</option>
                        <option value="gambar">Gambar</option>
                        <option value="lokasi">Lokasi</option>
                        <option value="teks">Teks</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">ID Objek</label>
                    <input type="number" min="1" name="id_objek" class="form-control" placeholder="Opsional">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Identifier / Kode</label>
                    <input type="text" name="identifier" class="form-control" maxlength="255">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Kategori</label>
                    <select name="kategori" class="form-control">
                        <option value="hak_cipta">Hak cipta</option>
                        <option value="privasi">Privasi</option>
                        <option value="adat">Adat / komunitas</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nama Pemohon</label>
                    <input type="text" name="pemohon_nama" class="form-control" maxlength="255">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Email Pemohon</label>
                    <input type="email" name="pemohon_email" class="form-control" maxlength="254">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Bukti / Checklist</label>
                    <input type="text" name="bukti" class="form-control" maxlength="500" placeholder="Contoh: surat kepemilikan, identitas digitalisasi, izin pemangku adat">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Tindakan</label>
                    <select name="tindakan" class="form-control">
                        <option value="ditangguhkan">Ditangguhkan</option>
                        <option value="disunting">Disunting</option>
                        <option value="dihapus">Dihapus</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Ringkasan Permintaan</label>
                    <textarea name="permintaan" class="form-control" rows="3" required></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Keputusan</label>
                    <textarea name="keputusan" class="form-control" rows="3" required></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 card-custom">
        <div class="table-responsive">
            <table class="table table-hover m-0">
                <thead class="bg-light">
                    <tr><th>Waktu</th><th>Objek</th><th>Kategori</th><th>Tindakan</th><th>Pemohon</th><th>Keputusan</th><th>Oleh</th></tr>
                </thead>
                <tbody>
                    <?php if ($logs): ?>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= $escape($log['created_at']) ?></td>
                            <td><?= $escape($log['jenis_objek']) ?> <?= $log['id_objek'] ? '#' . $escape($log['id_objek']) : '' ?></td>
                            <td><?= $escape($log['kategori']) ?></td>
                            <td><?= $escape($log['tindakan']) ?></td>
                            <td><?= $escape($log['pemohon_nama'] !== '' ? $log['pemohon_nama'] : '-') ?></td>
                            <td><?= nl2br($escape($log['keputusan'])) ?></td>
                            <td><?= $escape($log['diproses_oleh'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="empty-row">Belum ada catatan take-down.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php if (!defined('KANDAGA_ADMIN_SHELL')): ?></div><?php endif; ?>
