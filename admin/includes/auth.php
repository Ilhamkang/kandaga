<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/page-header.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
if (($_SESSION['status'] ?? '') !== 'login' || empty($_SESSION['admin_id'])) {
    header('Location: ' . BASE_URL . '/login.php?pesan=belum_login'); exit;
}
$id = (int)$_SESSION['admin_id'];
$user = kandagaRefreshAccount($conn, $id);
if (!$user) {
    header('Location: ' . BASE_URL . '/login.php?pesan=akses_ditolak'); exit;
}
