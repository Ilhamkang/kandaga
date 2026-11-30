-- Kandaga v3.1.80 → v3.1.81 (additive, idempotent, repeatable). Select the application database first.
-- Wajib backup database penuh sebelum migrasi ini dijalankan.
-- Pengganti kompatibel untuk 026_location_privacy.sql. File 026 sengaja tidak
-- diubah agar checksum yang sudah tercatat pada instalasi lama tetap valid.
-- Tidak mengubah judul, kode inventaris, Teks_Sumber, atau isi deskripsi naskah.
-- Menambah/mengisi pengaturan privasi lokasi koleksi dengan sintaks REGEXP yang
-- didukung MariaDB 10.11+ dan MySQL 8.0+: REGEXP_SUBSTR memakai dua argumen.

SET @kd27_jenis_col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE() AND table_name = 'tb_lokasi'
      AND column_name = 'jenis_koleksi'
);
SET @kd27_jenis_new = @kd27_jenis_col = 0;
SET @kd27_sql = IF(
    @kd27_jenis_new = 1,
    "ALTER TABLE tb_lokasi ADD COLUMN jenis_koleksi ENUM('institusi','pribadi','adat','lainnya') NOT NULL DEFAULT 'institusi' AFTER negara",
    'SELECT 1'
);
PREPARE kd27_stmt FROM @kd27_sql; EXECUTE kd27_stmt; DEALLOCATE PREPARE kd27_stmt;

SET @kd27_izin_col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE() AND table_name = 'tb_lokasi'
      AND column_name = 'izin_tampil_alamat'
);
SET @kd27_izin_new = @kd27_izin_col = 0;
SET @kd27_sql = IF(
    @kd27_izin_new = 1,
    'ALTER TABLE tb_lokasi ADD COLUMN izin_tampil_alamat TINYINT(1) NOT NULL DEFAULT 0 AFTER jenis_koleksi',
    'SELECT 1'
);
PREPARE kd27_stmt FROM @kd27_sql; EXECUTE kd27_stmt; DEALLOCATE PREPARE kd27_stmt;

SET @kd27_kota_col = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE() AND table_name = 'tb_lokasi'
      AND column_name = 'kota_kabupaten'
);
SET @kd27_sql = IF(
    @kd27_kota_col = 0,
    'ALTER TABLE tb_lokasi ADD COLUMN kota_kabupaten VARCHAR(150) DEFAULT NULL AFTER izin_tampil_alamat',
    'SELECT 1'
);
PREPARE kd27_stmt FROM @kd27_sql; EXECUTE kd27_stmt; DEALLOCATE PREPARE kd27_stmt;

-- Pengisian awal hanya saat kolom baru dibuat, agar tidak menimpa keputusan kurator.
SET @kd27_sql = IF(
    @kd27_jenis_new = 1,
    "UPDATE tb_lokasi SET jenis_koleksi = 'adat'
      WHERE nama_tempat LIKE '%Kabuyutan%' OR nama_tempat LIKE '%Paseban%' OR nama_tempat LIKE '%Cigugur%'",
    'SELECT 1'
);
PREPARE kd27_stmt FROM @kd27_sql; EXECUTE kd27_stmt; DEALLOCATE PREPARE kd27_stmt;

SET @kd27_sql = IF(
    @kd27_jenis_new = 1,
    "UPDATE tb_lokasi SET jenis_koleksi = 'pribadi'
      WHERE nama_tempat IN ('Perorangan', 'Rumah Naskah Nusantara', 'Nawapustaka')
         OR nama_tempat LIKE '%Perorangan%' OR nama_tempat LIKE '%Koleksi Pribadi%'",
    'SELECT 1'
);
PREPARE kd27_stmt FROM @kd27_sql; EXECUTE kd27_stmt; DEALLOCATE PREPARE kd27_stmt;

SET @kd27_sql = IF(
    @kd27_izin_new = 1,
    'UPDATE tb_lokasi SET izin_tampil_alamat = 1 WHERE jenis_koleksi = ''institusi''',
    'SELECT 1'
);
PREPARE kd27_stmt FROM @kd27_sql; EXECUTE kd27_stmt; DEALLOCATE PREPARE kd27_stmt;

-- Isi hanya nilai kota/kabupaten yang masih kosong. REGEXP_SUBSTR memakai dua
-- argumen agar kompatibel dengan MariaDB; [.] menghindari backslash regex.
UPDATE tb_lokasi
SET kota_kabupaten = NULLIF(TRIM(REGEXP_REPLACE(
        REGEXP_SUBSTR(COALESCE(alamat, ''), '(Kota|Kabupaten|Kab[.])[[:space:]]+[^,]+'),
        '^(Kota|Kabupaten|Kab[.])[[:space:]]+', '')), '')
WHERE COALESCE(kota_kabupaten, '') = ''
  AND COALESCE(alamat, '') <> '';

ANALYZE TABLE tb_lokasi;
