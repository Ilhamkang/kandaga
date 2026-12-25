<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/captcha.php';
require_once __DIR__ . '/../includes/registration.php';

header('Content-Type: application/json; charset=utf-8');

// Proteksi Method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit(json_encode(['success' => false, 'message' => 'Invalid Request']));
}

if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    exit(json_encode(['success'=>false,'message'=>'Muat ulang halaman pendaftaran.']));
}
if (!kandagaRegistrationReady($conn)) {
    exit(json_encode(['success'=>false,'message'=>'Pendaftaran belum tersedia. Hubungi administrator.']));
}
if (!kandagaCaptchaVerify($_POST['captcha'] ?? null)) {
    exit(json_encode(['success' => false, 'message' => 'Kode keamanan salah! Klik gambar untuk kode baru.']));
}

// Sanitasi & Input
foreach (['username','email','password','password_confirm'] as $field) {
    if (!is_string($_POST[$field] ?? null)) exit(json_encode(['success'=>false,'message'=>'Data pendaftaran belum lengkap.']));
}
$username = trim($_POST['username']);
$email    = trim($_POST['email']);
$password = $_POST['password'];
$pass_conf= $_POST['password_confirm'];

// --- LOGIKA NAMA ---
$nama = is_string($_POST['nama'] ?? null) && trim($_POST['nama']) !== '' ? trim($_POST['nama']) : $username;

// Server-side Validation
if (empty($username) || empty($email) || empty($password)) {
    exit(json_encode(['success' => false, 'message' => 'Semua field wajib diisi!']));
}

if ($password !== $pass_conf) {
    exit(json_encode(['success' => false, 'message' => 'Kata sandi tidak cocok!']));
}

if (strlen($password) < 6) {
    exit(json_encode(['success' => false, 'message' => 'Password minimal 6 karakter!']));
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit(json_encode(['success' => false, 'message' => 'Format email salah!']));
}

try {
    $check = kandagaRegistrationQuery($conn, 'SELECT id FROM users WHERE username=? OR email=? LIMIT 1', [$username,$email]);
    if ($check->get_result()->num_rows) {
        exit(json_encode(['success' => false, 'message' => 'Username atau email sudah terdaftar. Jika perlu, kirim ulang verifikasi dari halaman login.']));
    }
    $stmt = kandagaRegistrationQuery($conn, "INSERT INTO users
        (username,email,password,role,status_akun,nama,status_verifikasi,registered_public_at)
        VALUES (?,?,?,'kontributor','aktif',?,'pending',UTC_TIMESTAMP())",
        [$username,$email,password_hash($password, PASSWORD_DEFAULT),$nama]);
    $userId = (int)$stmt->insert_id;
} catch (Throwable $error) {
    exit(json_encode(['success'=>false,'message'=>'Pendaftaran belum dapat disimpan. Periksa data dan coba lagi.']));
}
try {
    $sent = kandagaSendVerification($conn, $userId) === 'sent';
} catch (Throwable $error) {
    $sent = false;
    error_log('Kandaga: pengiriman konfirmasi pendaftaran tertunda.');
}
$_SESSION['registration_notice'] = ['sent'=>$sent, 'address'=>substr($email,0,1).'***'.strrchr($email,'@')];
echo json_encode(['success'=>true, 'message'=>'Pendaftaran tersimpan.']);
