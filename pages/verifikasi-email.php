<?php
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../includes/registration.php';
require_once __DIR__.'/../includes/captcha.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex');
$notice = $_SESSION['registration_notice'] ?? null;
unset($_SESSION['registration_notice']);
$title = 'Periksa email Anda';
$message = 'Masukkan email pendaftaran jika Anda memerlukan tautan baru.';
if ($notice) {
    $message = $notice['sent']
        ? 'Tautan dikirim ke '.$notice['address'].'. Periksa kotak masuk dan folder spam. Tautan berlaku 24 jam.'
        : 'Pendaftaran tersimpan, tetapi email belum terkirim. Coba kirim ulang nanti atau hubungi administrator.';
}
$done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    try {
        if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token) || !kandagaRegistrationReady($conn)) {
            $message = 'Permintaan tidak dapat diproses. Muat ulang halaman.';
        } elseif (isset($_POST['confirmation'])) {
            $state = kandagaConfirmEmail($conn, is_string($_POST['confirmation']) ? $_POST['confirmation'] : '');
            $done = $state !== 'invalid';
            $title = $done ? 'Email terverifikasi' : 'Tautan tidak berlaku';
            $message = match ($state) {
                'approved'=>'Akun Anda telah disetujui. Silakan masuk.',
                'pending'=>'Pendaftaran menunggu persetujuan administrator. Keputusan akan dikirim melalui email.',
                default=>'Tautan telah digunakan, kedaluwarsa, atau tidak valid. Gunakan email terbaru atau minta tautan baru.',
            };
        } elseif (!kandagaCaptchaVerify($_POST['captcha'] ?? null)) {
            $message = 'Kode keamanan salah. Silakan coba lagi.';
        } else {
            $email = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
            $message = 'Jika akun masih menunggu konfirmasi, kami akan mengirimkan tautan. Periksa folder spam dan tunggu satu menit sebelum meminta lagi.';
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $user = kandagaRegistrationQuery($conn, 'SELECT id FROM users WHERE email=? AND registered_public_at IS NOT NULL', [$email])->get_result()->fetch_assoc();
                if ($user) kandagaSendVerification($conn, (int)$user['id']);
            }
        }
    } catch (Throwable $error) {
        error_log('Kandaga: konfirmasi email gagal diproses.');
        $message = 'Layanan konfirmasi belum tersedia. Silakan coba lagi nanti.';
    }
}
?>
<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verifikasi email · KANDAGA</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style-login.css">
</head><body>
<main class="login-card">
    <div class="text-center fw-bold text-success mb-3">KANDAGA</div>
    <h1 class="h4 text-center" id="heading"><?= htmlspecialchars($title) ?></h1>
    <p id="message" class="text-center text-break"><?= htmlspecialchars($message) ?></p>
    <?php if (!$done): ?>
    <form method="post" id="confirm" hidden>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="confirmation">
        <button class="btn btn-login w-100">Konfirmasi email</button>
    </form>
    <form method="post" id="resend">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <label class="form-label" for="email">Email pendaftaran</label>
        <input class="form-control mb-3" type="email" name="email" id="email" autocomplete="email" required>
        <label for="captcha">Ketik enam karakter miring</label>
        <button class="btn p-0 d-block mb-2" type="button" id="refresh" aria-label="Ganti kode keamanan"><img id="challenge" alt="Kode keamanan"></button>
        <input id="captcha" name="captcha" class="form-control mb-3" autocomplete="off" required>
        <button class="btn btn-login w-100">Kirim ulang email</button>
    </form>
    <noscript>Aktifkan JavaScript untuk mengonfirmasi atau mengirim ulang email.</noscript>
    <script>
    // Keep the email secret out of web access logs and require explicit confirmation.
    const confirmation = location.hash.slice(1);
    if (confirmation) history.replaceState(null, '', location.pathname);
    if (/^[a-f0-9]{64}$/.test(confirmation)) {
        document.getElementById('heading').textContent = 'Konfirmasi email Anda';
        document.getElementById('message').textContent = 'Lanjutkan hanya jika Anda mendaftar sebagai kontributor KANDAGA.';
        document.getElementById('resend').hidden = true;
        document.getElementById('confirm').hidden = false;
        document.querySelector('[name=confirmation]').value = confirmation;
    } else {
        const refresh = () => document.getElementById('challenge').src = '<?= BASE_URL ?>/modules/captcha.php?' + Date.now();
        document.getElementById('refresh').onclick = refresh;
        refresh();
    }
    </script>
    <?php endif; ?>
    <div class="text-center mt-3"><a href="<?= BASE_URL ?>/login.php">Masuk</a> · <a href="<?= BASE_URL ?>/">Kembali ke katalog</a></div>
</main></body></html>
