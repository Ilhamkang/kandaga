<?php
require_once __DIR__ . '/../includes/request.php';
require_once __DIR__ . '/../includes/ownership.php';
require_once __DIR__ . '/../includes/log-tracker.php';
kandagaPost();
$started = false;
try {
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) throw new InvalidArgumentException('ID naskah tidak valid.');
    $conn->begin_transaction(); $started = true;
    $stmt = $conn->prepare('SELECT judul, gambar, id_lokasi, penginput_awal, penyunting_terakhir FROM katalog WHERE id = ? FOR UPDATE');
    $stmt->bind_param('i', $id); $stmt->execute(); $data = $stmt->get_result()->fetch_assoc();
    if (!$data) throw new InvalidArgumentException('Naskah tidak ditemukan.');
    if (!kandagaBolehNaskah($conn, $id, 0, $data)) {
        kandagaDeny('Naskah ini dipegang kurator. Hanya kurator penanggung jawab atau administrator yang dapat menghapusnya.');
    }
    // Bersihkan semua relasi anak sebelum induk dihapus, termasuk struktur dan feedback.
    $relations = [
        'naskah_aksara', 'naskah_bahasa', 'naskah_alas_tulis', 'naskah_bibliografi', 'naskah_views',
        'katalog_structure', 'katalog_identifiers', 'katalog_location_history',
    ];
    foreach ($relations as $table) {
        $stmt = $conn->prepare("DELETE FROM $table WHERE id_naskah = ?");
        $stmt->bind_param('i', $id); $stmt->execute();
    }

    $feedback = $conn->prepare('SELECT id_feedback FROM tb_naskah_feedback WHERE id_naskah = ?');
    $feedback->bind_param('i', $id); $feedback->execute();
    $feedbackIds = array_column($feedback->get_result()->fetch_all(MYSQLI_ASSOC), 'id_feedback');
    $feedback->close();
    $threadTables = (int)$conn->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('kandaga_feedback_threads','kandaga_naskah_feedback_replies')")->fetch_row()[0] === 2;
    foreach ($feedbackIds as $feedbackId) {
        if ($threadTables) {
            foreach (['kandaga_naskah_feedback_replies', 'kandaga_feedback_threads'] as $table) {
                $stmt = $conn->prepare("DELETE FROM $table WHERE id_feedback = ?");
                $stmt->bind_param('i', $feedbackId); $stmt->execute();
            }
        }
        $stmt = $conn->prepare('DELETE FROM tb_naskah_feedback WHERE id_feedback = ?');
        $stmt->bind_param('i', $feedbackId); $stmt->execute();
    }

    $stmt = $conn->prepare('DELETE FROM katalog WHERE id = ?'); $stmt->bind_param('i', $id); $stmt->execute();
    logAktivitas($conn, 'hapus', 'Menghapus naskah: ' . $data['judul'], $id);
    $conn->commit(); $started = false;
    // Keep existing server images: they may also be referenced by other records.
    kandagaJson(true, 'Data naskah berhasil dihapus.');
} catch (Throwable $error) {
    if ($started) $conn->rollback(); kandagaFailure($error);
}
