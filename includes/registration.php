<?php
require_once __DIR__.'/smtp-mailer.php';

function kandagaRegistrationReady(mysqli $db): bool {
    static $ready;
    return $ready ??= (int)$db->query("SELECT COUNT(*) FROM information_schema.tables
        WHERE table_schema=DATABASE() AND table_name IN ('kandaga_registration_settings','kandaga_email_verifications')")->fetch_row()[0] === 2;
}

function kandagaRegistrationSettings(mysqli $db): array {
    $defaults = ['automatic'=>0, 'site_url'=>'', 'notify_email'=>''];
    if (!kandagaRegistrationReady($db)) return $defaults;
    return $db->query('SELECT automatic,site_url,notify_email FROM kandaga_registration_settings WHERE id=1')->fetch_assoc() ?: $defaults;
}

function kandagaRegistrationQuery(mysqli $db, string $sql, array $values): mysqli_stmt {
    $stmt = $db->prepare($sql);
    $stmt->bind_param(str_repeat('s', count($values)), ...$values);
    $stmt->execute();
    return $stmt;
}

function kandagaRegistrationMail(mysqli $db, string $email, string $subject, string $body): bool {
    try {
        kandagaSmtpSend($db, $email, 'KANDAGA — '.$subject, $body);
        return true;
    } catch (Throwable $e) {
        error_log('Kandaga: pengiriman email pendaftaran gagal ('.$subject.').');
        return false;
    }
}

function kandagaSendVerification(mysqli $db, int $id): string {
    $settings = kandagaRegistrationSettings($db);
    if (!$settings['site_url']) return 'unconfigured';
    $db->begin_transaction();
    try {
        $user = kandagaRegistrationQuery($db, "SELECT email FROM users WHERE id=? AND registered_public_at IS NOT NULL
            AND email_verified_at IS NULL AND status_verifikasi='pending' AND status_akun='aktif' FOR UPDATE", [$id])->get_result()->fetch_assoc();
        if (!$user) {
            $db->rollback();
            return 'unavailable';
        }
        $recent = kandagaRegistrationQuery($db, "SELECT COUNT(*) AS total, MAX(created_at) > UTC_TIMESTAMP()-INTERVAL 60 SECOND AS cooling
            FROM kandaga_email_verifications WHERE user_id=? AND created_at > UTC_TIMESTAMP()-INTERVAL 1 HOUR", [$id])->get_result()->fetch_assoc();
        if ($recent['cooling'] || $recent['total'] >= 5) {
            $db->rollback();
            return 'limited';
        }
        $token = bin2hex(random_bytes(32));
        $insert = kandagaRegistrationQuery($db, "INSERT INTO kandaga_email_verifications
            (user_id,email_hash,token_hash,created_at,expires_at) VALUES(?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP()+INTERVAL 24 HOUR)",
            [$id, hash('sha256', $user['email'], true), hash('sha256', $token, true)]);
        $request = $insert->insert_id;
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    // SMTP may initialize mail settings. Never hold a transaction during delivery.
    $link = $settings['site_url'].'/pages/verifikasi-email.php#'.$token;
    $ok = kandagaRegistrationMail($db, $user['email'], 'Konfirmasi alamat email',
        "Terima kasih telah mendaftar sebagai kontributor KANDAGA.\n\nBuka tautan berikut dan tekan Konfirmasi email:\n$link\n\nTautan berlaku 24 jam untuk satu kali konfirmasi. Jika Anda tidak mendaftar, abaikan email ini.");
    $delivery = $ok ? 'sent' : 'failed';
    $db->begin_transaction();
    try {
        kandagaRegistrationQuery($db, 'SELECT id FROM users WHERE id=? FOR UPDATE', [$id])->get_result();
        kandagaRegistrationQuery($db, 'UPDATE kandaga_email_verifications SET delivery=? WHERE id=?', [$delivery,$request]);
        // Preserve the previous link when a resend fails.
        kandagaRegistrationQuery($db, 'UPDATE kandaga_email_verifications SET token_hash=NULL WHERE user_id=? AND id '.($ok ? '<' : '=').' ?', [$id,$request]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    return $delivery;
}

function kandagaDecisionMail(mysqli $db, array $settings, string $email, string $status): bool {
    if ($status === 'verified') {
        return kandagaRegistrationMail($db, $email, 'Pendaftaran disetujui',
            "Pendaftaran Anda telah disetujui. Silakan masuk ke KANDAGA:\n".$settings['site_url'].'/login.php');
    }
    return kandagaRegistrationMail($db, $email, 'Keputusan pendaftaran',
        'Terima kasih atas minat Anda. Pendaftaran kontributor KANDAGA Anda belum dapat kami setujui.');
}

function kandagaConfirmEmail(mysqli $db, string $token): string {
    if (!preg_match('/^[a-f0-9]{64}$/D', $token)) return 'invalid';
    $digest = hash('sha256', $token, true);
    $request = kandagaRegistrationQuery($db, 'SELECT user_id FROM kandaga_email_verifications WHERE token_hash=?', [$digest])->get_result()->fetch_assoc();
    if (!$request) return 'invalid';
    $id = $request['user_id'];
    $settings = kandagaRegistrationSettings($db);
    $db->begin_transaction();
    try {
        $user = kandagaRegistrationQuery($db, "SELECT email, role FROM users WHERE id=? AND registered_public_at IS NOT NULL
            AND email_verified_at IS NULL AND status_akun='aktif' AND status_verifikasi='pending' FOR UPDATE", [$id])->get_result()->fetch_assoc();
        if (!$user || !kandagaRegistrationQuery($db, "UPDATE kandaga_email_verifications SET used_at=UTC_TIMESTAMP()
            WHERE user_id=? AND token_hash=? AND email_hash=? AND used_at IS NULL AND expires_at>UTC_TIMESTAMP() AND delivery='sent'",
            [$id,$digest,hash('sha256',$user['email'],true)])->affected_rows) {
            $db->rollback();
            return 'invalid';
        }
        $automatic = $settings['automatic'] && $user['role'] === 'kontributor';
        $approval = $automatic ? ", status_verifikasi='verified', approved_at=UTC_TIMESTAMP(), approved_by=NULL" : '';
        kandagaRegistrationQuery($db, "UPDATE users SET email_verified_at=UTC_TIMESTAMP()$approval WHERE id=?", [$id]);
        kandagaRegistrationQuery($db, 'UPDATE kandaga_email_verifications SET token_hash=NULL WHERE user_id=?', [$id]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    if ($automatic) kandagaDecisionMail($db, $settings, $user['email'], 'verified');
    if ($settings['notify_email']) {
        kandagaRegistrationMail($db, $settings['notify_email'], 'Pendaftaran kontributor baru',
            ($automatic ? 'Akun baru disetujui otomatis.' : 'Pendaftar telah mengonfirmasi email dan menunggu peninjauan.').
            "\n".$settings['site_url'].'/admin/index.php?page=daftar-pengguna');
    }
    return $automatic ? 'approved' : 'pending';
}
