<?php
// Geolokasi dan analitik detail aplikasi telah dinonaktifkan sejak v3.1.54.
// Fungsi-fungsi ini dipertahankan sebagai stub agar pemanggil lama tidak error,
// tetapi tidak lagi membaca/menulis website_geo_cache atau melakukan request jaringan.

function kandagaGeoResponse($raw, $ip) {
    return null;
}

function kandagaResolveGeoBatch($conn, $limit = 5) {
    return [
        'processed' => 0,
        'resolved' => 0,
        'message' => 'Pemetaan lokasi aplikasi telah dinonaktifkan; gunakan log akses server bila diperlukan.',
    ];
}
