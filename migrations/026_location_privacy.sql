-- Kandaga v3.1.79+ (additive, idempotent, repeatable). Select the application database first.
-- Wajib backup database penuh sebelum migrasi ini dijalankan.
-- Tidak mengubah judul, kode inventaris, Teks_Sumber, atau isi deskripsi naskah.
-- Menambah pengaturan privasi lokasi koleksi: alamat lengkap hanya tampil di
-- publik untuk institusi atau bila ada izin tertulis tercatat. Detail lengkap
-- tetap tersedia di panel admin dan laporan internal.

SET @kd26_col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE() AND table_name = 'tb_lokasi'
      AND column_name = 'jenis_koleksi'
);
SET @kd26_new = @kd26_col = 0;
SET @kd26_sql = IF(
    @kd26_new = 1,
    "ALTER TABLE tb_lokasi ADD COLUMN jenis_koleksi ENUM('institusi','pribadi','adat','lainnya') NOT NULL DEFAULT 'institusi' AFTER negara",
    'SELECT 1'
);
PREPARE kd26_stmt FROM @kd26_sql; EXECUTE kd26_stmt; DEALLOCATE PREPARE kd26_stmt;

SET @kd26_col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE() AND table_name = 'tb_lokasi'
      AND column_name = 'izin_tampil_alamat'
);
SET @kd26_sql = IF(
    @kd26_col = 0,
    'ALTER TABLE tb_lokasi ADD COLUMN izin_tampil_alamat TINYINT(1) NOT NULL DEFAULT 0 AFTER jenis_koleksi',
    'SELECT 1'
);
PREPARE kd26_stmt FROM @kd26_sql; EXECUTE kd26_stmt; DEALLOCATE PREPARE kd26_stmt;

SET @kd26_col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE() AND table_name = 'tb_lokasi'
      AND column_name = 'kota_kabupaten'
);
SET @kd26_sql = IF(
    @kd26_col = 0,
    'ALTER TABLE tb_lokasi ADD COLUMN kota_kabupaten VARCHAR(150) DEFAULT NULL AFTER izin_tampil_alamat',
    'SELECT 1'
);
PREPARE kd26_stmt FROM @kd26_sql; EXECUTE kd26_stmt; DEALLOCATE PREPARE kd26_stmt;

-- Pengisian awal hanya saat kolom baru dibuat, agar tidak menimpa keputusan kurator.
SET @kd26_sql = IF(
    @kd26_new = 1,
    "UPDATE tb_lokasi SET jenis_koleksi = 'adat'
      WHERE nama_tempat LIKE '%Kabuyutan%' OR nama_tempat LIKE '%Paseban%' OR nama_tempat LIKE '%Cigugur%'",
    'SELECT 1'
);
PREPARE kd26_stmt FROM @kd26_sql; EXECUTE kd26_stmt; DEALLOCATE PREPARE kd26_stmt;

SET @kd26_sql = IF(
    @kd26_new = 1,
    "UPDATE tb_lokasi SET jenis_koleksi = 'pribadi'
      WHERE nama_tempat IN ('Perorangan', 'Rumah Naskah Nusantara', 'Nawapustaka')
         OR nama_tempat LIKE '%Perorangan%' OR nama_tempat LIKE '%Koleksi Pribadi%'",
    'SELECT 1'
);
PREPARE kd26_stmt FROM @kd26_sql; EXECUTE kd26_stmt; DEALLOCATE PREPARE kd26_stmt;

SET @kd26_sql = IF(
    @kd26_new = 1,
    'UPDATE tb_lokasi SET izin_tampil_alamat = 1 WHERE jenis_koleksi = ''institusi''',
    'SELECT 1'
);
PREPARE kd26_stmt FROM @kd26_sql; EXECUTE kd26_stmt; DEALLOCATE PREPARE kd26_stmt;

SET @kd26_sql = IF(
    @kd26_new = 1,
    "UPDATE tb_lokasi SET kota_kabupaten = NULLIF(TRIM(REGEXP_REPLACE(
        REGEXP_SUBSTR(COALESCE(alamat, ''), '(Kota|Kabupaten|Kab\\\\.)[[:space:]]+[^,]+', 1, 1),
        '^(Kota|Kabupaten|Kab\\\\.)[[:space:]]+', '')), '')
      WHERE COALESCE(alamat, '') <> ''",
    'SELECT 1'
);
PREPARE kd26_stmt FROM @kd26_sql; EXECUTE kd26_stmt; DEALLOCATE PREPARE kd26_stmt;

ANALYZE TABLE tb_lokasi;
