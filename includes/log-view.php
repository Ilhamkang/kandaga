<?php
// /includes/log_view.php
// Logger lama: kini hanya menyimpan hit agregat. IP dan user-agent sengaja
// tidak direkam sesuai kebijakan privasi KANDAGA.

function catatKunjungan($conn, $id_naskah) {
    if (empty($id_naskah) || !is_numeric($id_naskah)) return;
    $stmt = $conn->prepare('INSERT INTO naskah_views (id_naskah, visited_at) VALUES (?, NOW())');
    if (!$stmt) return;
    $stmt->bind_param('i', $id_naskah);
    @$stmt->execute();
    $stmt->close();
}
