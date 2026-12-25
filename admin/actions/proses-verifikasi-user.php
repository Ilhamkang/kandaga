<?php
require_once __DIR__.'/../includes/request.php';
require_once __DIR__.'/../../includes/registration.php';
kandagaPost(true);
$id = filter_var($_POST['user_id'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if (!$id) kandagaJson(false, 'Pengguna tidak valid.', [], 422);
$ready = kandagaRegistrationReady($conn);
if (isset($_POST['resend'])) {
    try {
        $delivery = kandagaSendVerification($conn, $id);
        kandagaJson($delivery === 'sent', match ($delivery) {
            'sent'=>'Email verifikasi dikirim.',
            'limited'=>'Tunggu minimal satu menit. Maksimal lima permintaan dalam satu jam.',
            'unavailable'=>'Akun tidak menunggu konfirmasi email.',
            default=>'Email belum terkirim. Periksa URL utama dan konfigurasi SMTP.',
        });
    } catch (Throwable $e) {
        kandagaJson(false, 'Pengiriman gagal. Coba lagi nanti.', [], 500);
    }
}
$role = $_POST['role'] ?? '';
$status = $_POST['status'] ?? '';
$note = trim(is_string($_POST['note'] ?? null) ? $_POST['note'] : '');
if (!in_array($role, ['admin','kontributor'], true) || !in_array($status, ['pending','verified','rejected'], true) || mb_strlen($note)>500) {
    kandagaJson(false, 'Periksa peran, status, dan panjang catatan.', [], 422);
}
if ($id === (int)$_SESSION['admin_id'] && ($role !== 'admin' || $status !== 'verified')) {
    kandagaJson(false, 'Anda tidak dapat menonaktifkan akses sendiri.', [], 422);
}
$dbFields = $ready ? ',registered_public_at,email_verified_at' : '';
$conn->begin_transaction();
try {
    $user = kandagaRegistrationQuery($conn, "SELECT email,status_verifikasi $dbFields FROM users WHERE id=? FOR UPDATE", [$id])->get_result()->fetch_assoc();
    if (!$user) throw new InvalidArgumentException('Akun tidak ditemukan.');
    $public = !empty($user['registered_public_at']);
    if ($public && !$user['email_verified_at'] && ($status === 'verified' || $role !== 'kontributor')) {
        throw new InvalidArgumentException('Tunggu konfirmasi email sebelum menyetujui akun atau mengubah perannya.');
    }
    $changed = $status !== $user['status_verifikasi'];
    $set = 'role=?, status_verifikasi=?';
    $values = [$role, $status];
    if ($ready) {
        $set .= ', review_note=?';
        $values[] = $note;
        if ($changed && $status === 'verified') {
            $set .= ', approved_at=UTC_TIMESTAMP(), approved_by=?';
            $values[] = $_SESSION['admin_id'];
        } elseif ($changed) {
            $set .= ', approved_at=NULL, approved_by=NULL';
        }
        if ($status === 'rejected') {
            kandagaRegistrationQuery($conn, 'UPDATE kandaga_email_verifications SET token_hash=NULL WHERE user_id=?', [$id]);
        }
    }
    $values[] = $id;
    kandagaRegistrationQuery($conn, "UPDATE users SET $set WHERE id=?", $values);
    $conn->commit();
} catch (Throwable $error) {
    $conn->rollback();
    kandagaFailure($error);
}
$notify = $changed && $public && !empty($user['email_verified_at']) && $status !== 'pending';
if ($notify && !kandagaDecisionMail($conn, kandagaRegistrationSettings($conn), $user['email'], $status)) {
    kandagaJson(true, 'Keputusan disimpan, tetapi email gagal dikirim. Periksa SMTP.', ['warning'=>true]);
}
kandagaJson(true, 'Perubahan disimpan.');
