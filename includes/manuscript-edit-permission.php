<?php
/**
 * Single source of truth for "may this user edit this manuscript?"
 *
 * Used by the public detail page to decide whether to show the editor shortcut,
 * and by the admin panel to guard the actual edit form. Kurator status comes
 * from tb_kurasi_koleksi, never from users.role; only admin/kontributor are
 * valid role values.
 */
if (!function_exists('kandagaKuratorIds')) {
    function kandagaKuratorIds(mysqli $conn, int $idLokasi): array
    {
        if ($idLokasi < 1) return [];
        $stmt = $conn->prepare('SELECT id_user FROM tb_kurasi_koleksi WHERE id_lokasi = ?');
        if (!$stmt) return [];
        $stmt->bind_param('i', $idLokasi);
        $stmt->execute();
        $ids = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $ids[] = (int)$row['id_user'];
        }
        $stmt->close();
        return $ids;
    }
}

if (!function_exists('kandagaManuscriptSessionUser')) {
    /**
     * Resolve the current login from the database instead of trusting a stale
     * session role. Returns null for guests, disabled, and unverified users.
     */
    function kandagaManuscriptSessionUser(mysqli $conn): ?array
    {
        if (($_SESSION['status'] ?? '') !== 'login' || empty($_SESSION['admin_id'])) {
            return null;
        }

        $stmt = $conn->prepare('SELECT id, username, role, status_akun, status_verifikasi FROM users WHERE id = ?');
        if (!$stmt) return null;
        $id = (int)$_SESSION['admin_id'];
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || $user['status_akun'] !== 'aktif' || $user['status_verifikasi'] !== 'verified') {
            return null;
        }

        $_SESSION['role'] = (string)$user['role'];
        $_SESSION['username'] = (string)$user['username'];

        return [
            'id' => (int)$user['id'],
            'username' => (string)$user['username'],
            'role' => (string)$user['role'],
        ];
    }
}

if (!function_exists('kandagaBolehEditNaskah')) {
    /**
     * @param array|null $row Baris katalog. Bila null, diambil dari database.
     * @param int $targetLokasi Lokasi tujuan saat naskah dipindahkan.
     * @param array|null $user Konteks user admin. Null = dibaca dari sesi dan
     *                         divalidasi ulang terhadap tabel users.
     */
    function kandagaBolehEditNaskah(
        mysqli $conn,
        int $idNaskah,
        ?array $row = null,
        int $targetLokasi = 0,
        ?array $user = null
    ): bool {
        if ($user === null) $user = kandagaManuscriptSessionUser($conn);
        if (!is_array($user)) return false;
        if (($user['role'] ?? '') === 'admin') return true;
        if ($idNaskah < 1) return false;

        if ($row === null) {
            $stmt = $conn->prepare('SELECT id_lokasi, penginput_awal, penyunting_terakhir FROM katalog WHERE id = ?');
            if (!$stmt) return false;
            $stmt->bind_param('i', $idNaskah);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
        if (!$row) return false;

        $lokasi = array_values(array_unique(array_filter([
            (int)($row['id_lokasi'] ?? 0),
            $targetLokasi,
        ])));

        $adaKurator = false;
        foreach ($lokasi as $idLokasi) {
            $kurator = kandagaKuratorIds($conn, $idLokasi);
            if (!$kurator) continue;
            $adaKurator = true;
            if (!in_array((int)($user['id'] ?? 0), $kurator, true)) return false;
        }
        if ($adaKurator) return true;

        $username = (string)($user['username'] ?? '');
        if ($username === '') return false;

        return hash_equals((string)($row['penginput_awal'] ?? ''), $username)
            || hash_equals((string)($row['penyunting_terakhir'] ?? ''), $username);
    }
}
