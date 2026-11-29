<?php
require_once __DIR__ . '/request.php';
require_once ROOT_PATH . '/includes/manuscript-edit-permission.php';

/** Boleh menaruh naskah pada koleksi ini? Admin selalu boleh. */
function kandagaBolehLokasi(mysqli $conn, int $idLokasi): bool
{
    $user = kandagaCurrentUser();
    if ($user['role'] === 'admin') return true;
    $kurator = kandagaKuratorIds($conn, $idLokasi);
    return !$kurator || in_array($user['id'], $kurator, true);
}

/** Boleh mengubah data koleksi? Tambah koleksi baru tetap admin-only. */
function kandagaBolehKoleksi(mysqli $conn, int $idLokasi): bool
{
    $user = kandagaCurrentUser();
    if ($user['role'] === 'admin') return true;
    return in_array($user['id'], kandagaKuratorIds($conn, $idLokasi), true);
}

/**
 * Boleh mengubah/menghapus naskah?
 *
 * Aturannya kini berada di includes/manuscript-edit-permission.php agar tombol
 * Edit di halaman publik dan gerbang form admin tidak pernah berbeda.
 */
function kandagaBolehNaskah(mysqli $conn, int $idNaskah, int $targetLokasi = 0, ?array $row = null): bool
{
    return kandagaBolehEditNaskah($conn, $idNaskah, $row, $targetLokasi, kandagaCurrentUser());
}
