<?php
// Statistik detail dan geolokasi aplikasi telah dinonaktifkan sejak v3.1.54.
// Berkas ini sengaja dipertahankan agar cron lama tidak menemukan 404, tetapi tidak menyentuh database.
$message = 'Pemeliharaan analitik lama telah dinonaktifkan; statistik agregat tetap tersedia.';
header('Content-Type: application/json; charset=utf-8');
if (PHP_SAPI !== 'cli') {
    http_response_code(410);
    echo json_encode(['success' => false, 'disabled' => true, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}
echo json_encode(['success' => false, 'disabled' => true, 'message' => $message], JSON_UNESCAPED_UNICODE) . "\n";
