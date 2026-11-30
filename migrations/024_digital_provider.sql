-- Kandaga (additive, idempotent, repeatable). Select the application database first.
-- Wajib backup database penuh sebelum migrasi ini dijalankan.
-- Menambah master penyedia arsip digital dan relasi opsional dari katalog.
-- Tidak mengubah judul, kode inventaris, Teks_Sumber, atau data naskah lainnya.

CREATE TABLE IF NOT EXISTS tb_penyedia_arsip (
    id_penyedia_arsip INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(255) NOT NULL,
    web_proyek VARCHAR(255) DEFAULT NULL,
    logo_url VARCHAR(255) DEFAULT NULL,
    keterangan VARCHAR(500) DEFAULT NULL,
    email_kontak VARCHAR(255) DEFAULT NULL,
    urutan INT NOT NULL DEFAULT 0,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id_penyedia_arsip),
    UNIQUE KEY uq_penyedia_arsip_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @kd24_col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE() AND table_name = 'katalog'
      AND column_name = 'id_penyedia_arsip'
);
SET @kd24_sql = IF(
    @kd24_col = 0,
    'ALTER TABLE katalog ADD COLUMN id_penyedia_arsip INT UNSIGNED DEFAULT NULL AFTER penyedia_akses',
    'SELECT 1'
);
PREPARE kd24_stmt FROM @kd24_sql; EXECUTE kd24_stmt; DEALLOCATE PREPARE kd24_stmt;

SET @kd24_index = (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE table_schema = DATABASE() AND table_name = 'katalog'
      AND index_name = 'idx_katalog_penyedia_arsip'
);
SET @kd24_sql = IF(
    @kd24_index = 0,
    'ALTER TABLE katalog ADD INDEX idx_katalog_penyedia_arsip (id_penyedia_arsip)',
    'SELECT 1'
);
PREPARE kd24_stmt FROM @kd24_sql; EXECUTE kd24_stmt; DEALLOCATE PREPARE kd24_stmt;

SET @kd24_fk = (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE table_schema = DATABASE() AND table_name = 'katalog'
      AND constraint_name = 'fk24_katalog_penyedia_arsip'
);
SET @kd24_sql = IF(
    @kd24_fk = 0,
    'ALTER TABLE katalog ADD CONSTRAINT fk24_katalog_penyedia_arsip FOREIGN KEY (id_penyedia_arsip) REFERENCES tb_penyedia_arsip (id_penyedia_arsip) ON DELETE SET NULL ON UPDATE CASCADE',
    'SELECT 1'
);
PREPARE kd24_stmt FROM @kd24_sql; EXECUTE kd24_stmt; DEALLOCATE PREPARE kd24_stmt;

-- Benih nama dari nilai yang sudah dipakai. Kolom deskriptif sengaja dikosongkan
-- agar tidak mengarang data; DREAMSEA diisi web proyek sesuai informasi yang
-- diberikan pengguna.
INSERT INTO tb_penyedia_arsip (nama)
SELECT DISTINCT TRIM(penyedia_akses)
FROM katalog
WHERE penyedia_akses IS NOT NULL AND TRIM(penyedia_akses) <> ''
ON DUPLICATE KEY UPDATE nama = nama;

UPDATE tb_penyedia_arsip
SET web_proyek = 'https://dreamsea.co'
WHERE nama = 'DREAMSEA' AND (web_proyek IS NULL OR web_proyek = '');

UPDATE katalog k
JOIN tb_penyedia_arsip p ON p.nama = TRIM(k.penyedia_akses)
SET k.id_penyedia_arsip = p.id_penyedia_arsip
WHERE k.id_penyedia_arsip IS NULL;

ANALYZE TABLE tb_penyedia_arsip, katalog;
