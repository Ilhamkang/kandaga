<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/includes/request.php'; kandagaAuthorize(true);
/**
 * daftar-pengguna.php
 * Halaman Manajemen Pengguna terintegrasi dengan Master Config
 */
require_once '../config.php';

// 1. SESSION GUARD
if (empty($_SESSION['status']) || $_SESSION['status'] !== 'login') {
    header("Location: ../login.php"); // Sesuaikan jika perlu
    exit();
}

// 2. QUERY DATA
// Menggunakan $conn dari config.php
require_once __DIR__.'/../includes/registration.php';
$registrationReady = kandagaRegistrationReady($conn);
$extra = $registrationReady ? ',registered_public_at,email_verified_at,approved_at,approved_by,review_note,
    (SELECT delivery FROM kandaga_email_verifications v WHERE v.user_id=users.id ORDER BY v.id DESC LIMIT 1) AS delivery' : '';
$query = "SELECT id,username,email,role,status_verifikasi,status_akun $extra FROM users ORDER BY id DESC";
$result = $conn->query($query);
?>

<?php kandagaPageHeader('Daftar Pengguna', 'fa-users', 'Tinjau konfirmasi email dan persetujuan akun secara terpisah.', '<a href="index.php?page=form-pendaftaran-user" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tambah Pengguna</a>'); ?>
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <div class="d-flex gap-2 flex-wrap">
            <select class="form-select form-select-sm w-auto" id="userStatus" aria-label="Persetujuan akun">
                <option value="">Semua keputusan</option>
                <option value="review">Siap ditinjau (<?= (int)($reviewCount ?? 0) ?>)</option>
                <option value="pending">Menunggu</option>
                <option value="verified">Disetujui</option>
                <option value="rejected">Ditolak</option>
            </select>
            <select class="form-select form-select-sm w-auto" id="emailStatus" aria-label="Verifikasi email">
                <option value="">Semua status email</option>
                <option value="confirmed">Terverifikasi</option>
                <option value="waiting">Belum dikonfirmasi</option>
                <option value="legacy">Tidak diwajibkan</option>
            </select>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tabelUser">
                <thead class="table-light">
                    <tr>
                        <th width="50" class="text-center">No</th>
                        <th>User</th>
                        <th class="text-center">Verifikasi email</th>
                        <th class="text-center">Persetujuan</th>
                        <th class="text-center">Peran</th>
                        <th width="150" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    while ($row = $result->fetch_assoc()) :
                        $status = $row['status_verifikasi'] ?? 'pending';
                        $emailState = !empty($row['email_verified_at']) ? 'confirmed' : (empty($row['registered_public_at']) ? 'legacy' : 'waiting');
                        $canReview = $status === 'pending' && $emailState !== 'waiting' && $row['status_akun'] === 'aktif';
                    ?>
                    <tr class="user-row" data-status="<?= htmlspecialchars($status) ?>" data-email="<?= $emailState ?>" data-review="<?= (int)$canReview ?>">
                        <td class="text-center"><?php echo $no++; ?></td>
                        <td>
                            <div class="fw-bold"><?php echo htmlspecialchars($row['username']); ?></div>
                            <small class="text-muted"><?php echo htmlspecialchars($row['email'] ?? '-'); ?></small>
                            <?php if (!empty($row['registered_public_at'])): ?><small class="d-block text-muted">Daftar: <?= htmlspecialchars($row['registered_public_at']) ?> UTC</small><?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($emailState === 'confirmed'): ?>
                                <span class="badge bg-success">Terverifikasi</span>
                                <small class="d-block text-muted"><?= htmlspecialchars($row['email_verified_at']) ?> UTC</small>
                            <?php elseif ($emailState === 'waiting'): ?>
                                <span class="badge bg-warning text-dark">Belum dikonfirmasi</span>
                                <?php if ($status === 'pending' && $row['status_akun'] === 'aktif'): ?>
                                <small class="d-block text-muted"><?= match ($row['delivery']) {'sent'=>'Terkirim','failed'=>'Gagal dikirim','pending'=>'Diproses',default=>'Belum dikirim'} ?></small>
                                <button type="button" class="btn btn-sm btn-link resend-email" data-id="<?= (int)$row['id'] ?>">Kirim ulang</button>
                                <?php endif; ?>
                            <?php else: ?><span class="text-muted small">Tidak diwajibkan</span><?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php
                            $badge = ($status == 'verified') ? 'bg-success' : (($status == 'pending') ? 'bg-warning text-dark' : 'bg-danger');
                            echo '<span class="badge '.$badge.'">'.match ($status) {
                                'verified'=>'Disetujui', 'rejected'=>'Ditolak', default=>$emailState === 'waiting' ? 'Menunggu email' : 'Menunggu tinjauan'
                            }.'</span>';
                            if (!empty($row['approved_at'])) echo '<small class="d-block text-muted">'.htmlspecialchars($row['approved_at']).' UTC · '.($row['approved_by'] ? 'Admin #'.(int)$row['approved_by'] : 'Otomatis').'</small>';
                            ?>
                        </td>
                        <td class="text-center text-capitalize"><?php echo htmlspecialchars($row['role']); ?></td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-light text-info kandaga-action-btn btn-detail" data-bs-toggle="tooltip" title="Lihat" aria-label="Lihat pengguna"
                                    data-id="<?php echo $row['id']; ?>"
                                    data-username="<?php echo htmlspecialchars($row['username']); ?>"
                                     data-role="<?php echo htmlspecialchars($row['role']); ?>"
                                     data-note="<?= htmlspecialchars($row['review_note'] ?? '', ENT_QUOTES) ?>"
                                    data-status="<?php echo htmlspecialchars($status); ?>">
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-light text-danger kandaga-action-btn btn-hapus" data-bs-toggle="tooltip" title="Hapus" aria-label="Hapus pengguna"
                                    data-id="<?php echo $row['id']; ?>"
                                    data-user="<?php echo htmlspecialchars($row['username']); ?>">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDetailUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formVerifikasi" method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Kelola Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="user_id" id="modal_user_id">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control" id="modal_username" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tentukan Peran</label>
                    <select name="role" class="form-select" id="modal_role">
                        <option value="kontributor">Kontributor</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Persetujuan akun</label>
                    <select name="status" class="form-select" id="modal_status">
                        <option value="pending">Menunggu</option>
                        <option value="verified">Disetujui</option>
                        <option value="rejected">Ditolak</option>
                    </select>
                </div>
                <?php if ($registrationReady): ?>
                <label class="form-label" for="reviewNote">Catatan internal (tidak dikirim lewat email)</label>
                <textarea class="form-control" name="note" id="reviewNote" maxlength="500"></textarea>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalHapusUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center p-4">
                <h5>Konfirmasi Hapus</h5>
                <p>Yakin menghapus user <b id="namaUser"></b>?</p>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="confirmHapus" class="btn btn-danger">Ya, Hapus!</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // 1. TAB FILTERING
    $('#userStatus,#emailStatus').on('change', function () {
        const status = $('#userStatus').val(), email = $('#emailStatus').val();
        $('.user-row').each(function () {
            $(this).toggle((!email || email === this.dataset.email) &&
                (!status || (status === 'review' ? this.dataset.review === '1' : status === this.dataset.status)));
        });
    }).first().trigger('change');

    function submitReview(button, data) {
        button.prop('disabled', true);
        $.post('actions/proses-verifikasi-user.php', data, null, 'json')
            .done(function (res) {
                if (res.success && !res.warning && !data.resend) return location.reload();
                kandagaDialog.show({title:'Pendaftaran', message:res.message, icon:res.warning || !res.success ? 'warning' : 'success'})
                    .then(() => { if (res.success) location.reload(); });
            })
            .fail(xhr => kandagaDialog.show({title:'Gagal', message:xhr.responseJSON?.message || 'Permintaan gagal.', icon:'error'}))
            .always(() => button.prop('disabled', false));
    }
    $('.resend-email').on('click', function () {
        submitReview($(this), {user_id:this.dataset.id, resend:1});
    });

    // 2. OPEN DETAIL MODAL
    $('.btn-detail').on('click', function() {
        $('#modal_user_id').val($(this).data('id'));
        $('#modal_username').val($(this).data('username'));
        $('#modal_role').val($(this).data('role'));
        $('#modal_status').val($(this).data('status'));
        const waiting = this.closest('tr').dataset.email === 'waiting';
        $('#modal_status option[value=verified],#modal_role option[value=admin]').prop('disabled', waiting);
        $('#reviewNote').val(this.dataset.note);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailUser')).show();
    });

    // 3. SUBMIT VERIFIKASI
    $('#formVerifikasi').on('submit', function(e) {
        e.preventDefault();
        submitReview($(this).find('[type=submit]'), $(this).serialize());
    });

// 4. DELETE LOGIC
    let userId = null;
    $(".btn-hapus").on('click', function() {
        userId = $(this).data('id');
        $("#namaUser").text($(this).data('user'));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalHapusUser')).show();
    });

    $("#confirmHapus").on('click', function() {
    // Tambahkan '?v=' + Date.now() untuk memaksa browser tidak memakai cache
    $.ajax({
        url: 'actions/proses-hapus-user.php?v=' + Date.now(),
        type: 'POST',
        data: { id: userId },
        success: function(res) {
            console.log("Respon Server: " + res);
            if (res.trim() === "success") {
                location.reload();
            } else {
                kandagaDialog.show({title: 'Gagal', message: "Gagal menghapus: " + res, icon: 'error'});
            }
        },
        error: function(xhr, status, error) {
            console.error("AJAX Error: " + error);
            kandagaDialog.show({title: 'Error', message: "Error: " + status + ". Cek apakah file benar-benar ada di folder admin/actions/", icon: 'error'});
        }
    });
});
});
</script>
