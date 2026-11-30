<?php
function logAktivitas($conn, $kategori, $deskripsi, $id_target = NULL) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $username = $_SESSION['username'] ?? 'System';

    // IP tidak direkam lagi; detail historis sudah dianonimkan oleh migrasi 025.
    $stmt = $conn->prepare("INSERT INTO user_logs (username, kategori_aksi, id_target, aksi, waktu) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("ssis", $username, $kategori, $id_target, $deskripsi);
    $stmt->execute();
    $stmt->close();
}
?>