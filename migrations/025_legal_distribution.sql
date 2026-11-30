-- Kandaga v3.1.79+ (additive, idempotent, repeatable). Select the application database first.
-- Wajib backup database penuh sebelum migrasi ini dijalankan.
-- Tidak mengubah judul, kode inventaris, Teks_Sumber, atau isi deskripsi naskah.
-- Menambah status sensitivitas adat/izin publikasi, log take-down, serta
-- menganonimisasi IP historis dan menghapus user-agent mentah sesuai retensi 90 hari.

CREATE TABLE IF NOT EXISTS kandaga_takedown_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    jenis_objek ENUM('naskah','gambar','lokasi','teks','lainnya') NOT NULL DEFAULT 'naskah',
    id_objek BIGINT UNSIGNED DEFAULT NULL,
    identifier VARCHAR(255) DEFAULT NULL,
    kategori ENUM('hak_cipta','privasi','adat','lainnya') NOT NULL,
    pemohon_nama VARCHAR(255) DEFAULT NULL,
    pemohon_email VARCHAR(254) DEFAULT NULL,
    bukti VARCHAR(500) DEFAULT NULL,
    permintaan TEXT NOT NULL,
    tindakan ENUM('dihapus','disunting','ditangguhkan','ditolak') NOT NULL,
    keputusan TEXT NOT NULL,
    diproses_oleh VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_kd25_takedown_created (created_at),
    KEY idx_kd25_takedown_objek (jenis_objek, id_objek)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @kd25_col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE() AND table_name = 'katalog'
      AND column_name = 'sensitif_adat'
);
SET @kd25_sql = IF(
    @kd25_col = 0,
    'ALTER TABLE katalog ADD COLUMN sensitif_adat TINYINT(1) NOT NULL DEFAULT 0 AFTER status_arsip_digital',
    'SELECT 1'
);
PREPARE kd25_stmt FROM @kd25_sql; EXECUTE kd25_stmt; DEALLOCATE PREPARE kd25_stmt;

SET @kd25_col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE() AND table_name = 'katalog'
      AND column_name = 'izin_publikasi'
);
SET @kd25_sql = IF(
    @kd25_col = 0,
    "ALTER TABLE katalog ADD COLUMN izin_publikasi ENUM('terbit','terbatas','menunggu') NOT NULL DEFAULT 'terbit' AFTER sensitif_adat",
    'SELECT 1'
);
PREPARE kd25_stmt FROM @kd25_sql; EXECUTE kd25_stmt; DEALLOCATE PREPARE kd25_stmt;

SET @kd25_col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE() AND table_name = 'katalog'
      AND column_name = 'bukti_persetujuan'
);
SET @kd25_sql = IF(
    @kd25_col = 0,
    'ALTER TABLE katalog ADD COLUMN bukti_persetujuan VARCHAR(255) DEFAULT NULL AFTER izin_publikasi',
    'SELECT 1'
);
PREPARE kd25_stmt FROM @kd25_sql; EXECUTE kd25_stmt; DEALLOCATE PREPARE kd25_stmt;

SET @kd25_index = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE table_schema = DATABASE() AND table_name = 'katalog'
      AND index_name = 'idx_katalog_izin_publikasi'
);
SET @kd25_sql = IF(
    @kd25_index = 0,
    'ALTER TABLE katalog ADD INDEX idx_katalog_izin_publikasi (izin_publikasi, sensitif_adat)',
    'SELECT 1'
);
PREPARE kd25_stmt FROM @kd25_sql; EXECUTE kd25_stmt; DEALLOCATE PREPARE kd25_stmt;

-- IP historis dipangkas ke tingkat jaringan. IPv4: /24. IPv6: /64.
-- Nilai yang sudah teranonimisasi tidak berubah saat migrasi diulang.
UPDATE naskah_views
SET ip_address = CASE
        WHEN ip_address REGEXP '^[0-9]+\\.[0-9]+\\.[0-9]+\\.[0-9]+$'
            THEN INET_NTOA(INET_ATON(ip_address) & 0xFFFFFF00)
        WHEN INET6_ATON(ip_address) IS NOT NULL
            THEN INET6_NTOA(INET6_ATON(ip_address) & UNHEX('FFFFFFFFFFFFFFFF0000000000000000'))
        ELSE ''
    END,
    user_agent = NULL
WHERE ip_address IS NOT NULL OR user_agent IS NOT NULL;

UPDATE website_visits
SET ip_address = CASE
        WHEN ip_address REGEXP '^[0-9]+\\.[0-9]+\\.[0-9]+\\.[0-9]+$'
            THEN INET_NTOA(INET_ATON(ip_address) & 0xFFFFFF00)
        WHEN INET6_ATON(ip_address) IS NOT NULL
            THEN INET6_NTOA(INET6_ATON(ip_address) & UNHEX('FFFFFFFFFFFFFFFF0000000000000000'))
        ELSE ''
    END,
    user_agent = NULL
WHERE ip_address IS NOT NULL OR user_agent IS NOT NULL;

UPDATE user_logs
SET ip_address = CASE
        WHEN ip_address REGEXP '^[0-9]+\\.[0-9]+\\.[0-9]+\\.[0-9]+$'
            THEN INET_NTOA(INET_ATON(ip_address) & 0xFFFFFF00)
        WHEN INET6_ATON(ip_address) IS NOT NULL
            THEN INET6_NTOA(INET6_ATON(ip_address) & UNHEX('FFFFFFFFFFFFFFFF0000000000000000'))
        ELSE ''
    END
WHERE ip_address IS NOT NULL;

-- Retensi 90 hari mengikuti config/analytics.php:detail_retention_days.
DELETE FROM naskah_views WHERE visited_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
DELETE FROM website_visits WHERE visited_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
DELETE FROM user_logs WHERE waktu < DATE_SUB(NOW(), INTERVAL 90 DAY);

ANALYZE TABLE katalog, naskah_views, website_visits, user_logs, kandaga_takedown_log;
