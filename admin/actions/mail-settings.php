<?php
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../../includes/mail-settings.php';
require_once __DIR__ . '/../../includes/smtp-mailer.php';
kandagaPost(true);
$redirect = BASE_URL . '/admin/index.php?page=pengaturan';
try {
    $action = (string)($_POST['action'] ?? 'save');
    if ($action === 'registration') {
        require_once __DIR__.'/../../includes/registration.php';
        $site = rtrim(trim((string)($_POST['site_url'] ?? '')), '/');
        $recipient = trim((string)($_POST['notify_email'] ?? ''));
        $parts = parse_url($site);
        $local = in_array($parts['host'] ?? '', ['localhost','127.0.0.1','[::1]'], true);
        if (!filter_var($site, FILTER_VALIDATE_URL) || strlen($site)>500 ||
            !(($parts['scheme'] ?? '') === 'https' || ($local && $parts['scheme'] === 'http')) ||
            array_intersect(['user','pass','query','fragment'], array_keys($parts))) {
            throw new InvalidArgumentException('Gunakan URL utama HTTPS tanpa parameter. HTTP hanya untuk localhost.');
        }
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || strlen($recipient)>254) {
            throw new InvalidArgumentException('Alamat notifikasi administrator tidak valid.');
        }
        $auto = ($_POST['mode'] ?? '') === 'auto' ? 1 : 0;
        kandagaRegistrationQuery($conn, 'INSERT INTO kandaga_registration_settings (id,automatic,site_url,notify_email)
            VALUES(1,?,?,?) ON DUPLICATE KEY UPDATE automatic=?,site_url=?,notify_email=?',
            [$auto,$site,$recipient,$auto,$site,$recipient]);
        header('Location: '.$redirect.'&registration=1'); exit;
    }
    if ($action === 'save') {
        kandagaMailSaveSettings($conn, $_POST);
        header('Location: ' . $redirect . '&saved=1'); exit;
    }
    if ($action === 'test') {
        $recipient = trim((string)($_POST['test_recipient'] ?? ''));
        $config = kandagaMailRuntimeConfig($conn);
        if ($recipient === '') $recipient = (string)$config['test_recipient'];
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Alamat penerima uji belum valid.');
        kandagaSmtpSend($conn, $recipient, 'Uji koneksi email Kandaga', "Uji koneksi SMTP berhasil.\n\nPesan ini dikirim dari menu Pengaturan Kandaga.", true);
        kandagaMailEnsureSchema($conn);
        $conn->query('UPDATE kandaga_mail_settings SET enabled=1 WHERE id=1');
        header('Location: ' . $redirect . '&tested=1'); exit;
    }
    throw new InvalidArgumentException('Aksi pengaturan email tidak valid.');
} catch (Throwable $error) {
    header('Location: ' . $redirect . '&error=' . rawurlencode($error->getMessage())); exit;
}
