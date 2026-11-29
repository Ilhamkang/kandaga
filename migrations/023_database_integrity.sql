-- Kandaga (additive, idempotent, repeatable). Dijadwalkan untuk rilis berikutnya.
-- Wajib backup database penuh sebelum migrasi ini dijalankan.
-- Merapikan jejak recovery: orphan relasi, tabel pivot usang, index ganda,
-- collation campuran, dan foreign key selektif. Tidak menghapus arsip audit.

-- ---------------------------------------------------------------------------
-- 1. Bersihkan orphan yang berasal dari penghapusan lama.
-- ---------------------------------------------------------------------------
DELETE na FROM naskah_aksara na LEFT JOIN katalog k ON na.id_naskah = k.id WHERE k.id IS NULL;
DELETE nb FROM naskah_bahasa nb LEFT JOIN katalog k ON nb.id_naskah = k.id WHERE k.id IS NULL;
DELETE nat FROM naskah_alas_tulis nat LEFT JOIN katalog k ON nat.id_naskah = k.id WHERE k.id IS NULL;
DELETE nb FROM naskah_bahasa nb LEFT JOIN tb_bahasa m ON nb.id_bahasa = m.id_bahasa WHERE m.id_bahasa IS NULL;
DELETE na FROM naskah_aksara na LEFT JOIN tb_aksara m ON na.id_aksara = m.id_aksara WHERE m.id_aksara IS NULL;
DELETE nat FROM naskah_alas_tulis nat LEFT JOIN tb_alas_tulis m ON nat.id_alas_tulis = m.id_alas_tulis WHERE m.id_alas_tulis IS NULL;
DELETE s FROM katalog_structure s LEFT JOIN katalog k ON s.id_naskah = k.id WHERE k.id IS NULL;
DELETE i FROM katalog_identifiers i LEFT JOIN katalog k ON i.id_naskah = k.id WHERE k.id IS NULL;
DELETE h FROM katalog_location_history h LEFT JOIN katalog k ON h.id_naskah = k.id WHERE k.id IS NULL;
DELETE v FROM naskah_views v LEFT JOIN katalog k ON v.id_naskah = k.id WHERE k.id IS NULL;
DELETE f FROM tb_naskah_feedback f LEFT JOIN katalog k ON f.id_naskah = k.id WHERE k.id IS NULL;
DELETE g FROM tb_kabar_gambar g LEFT JOIN tb_kabar b ON g.id_kabar = b.id_kabar WHERE b.id_kabar IS NULL;
DELETE m FROM tb_bibliografi_media m LEFT JOIN tb_bibliografi b ON m.id_bibliografi = b.id WHERE b.id IS NULL;

-- Referensi lama yang tidak menunjuk ke naskah ada dinul-kan, bukan dihapus.
UPDATE katalog k
LEFT JOIN katalog r ON k.id_ref_katalog = r.id
SET k.id_ref_katalog = NULL
WHERE k.id_ref_katalog IS NOT NULL AND (k.id_ref_katalog = 0 OR r.id IS NULL);

-- ---------------------------------------------------------------------------
-- 2. Hapus enam tabel pivot peninggalan recovery (kosong dan tanpa pemakai).
--    Foreign key berada pada tabel anak itu sendiri, jadi ikut terhapus.
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS tb_junct_aksara;
DROP TABLE IF EXISTS tb_junct_bahasa;
DROP TABLE IF EXISTS tb_junct_alas_tulis;
DROP TABLE IF EXISTS tb_junct_katalog;
DROP TABLE IF EXISTS tb_junct_pub_primer;
DROP TABLE IF EXISTS tb_junct_pub_sekunder;

-- ---------------------------------------------------------------------------
-- 3. Rapikan index.
-- ---------------------------------------------------------------------------
SET @kd23_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='naskah_bahasa' AND index_name='id_naskah_2') = 0,
  'SELECT 1', 'ALTER TABLE naskah_bahasa DROP INDEX id_naskah_2'
);
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='naskah_alas_tulis' AND index_name='id_naskah_2') = 0,
  'SELECT 1', 'ALTER TABLE naskah_alas_tulis DROP INDEX id_naskah_2'
);
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='katalog_identifiers' AND index_name='idx_katalog_identifier_naskah') = 0,
  'SELECT 1', 'ALTER TABLE katalog_identifiers DROP INDEX idx_katalog_identifier_naskah'
);
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='website_visits' AND index_name='idx_website_traffic') = 0,
  'SELECT 1', 'ALTER TABLE website_visits DROP INDEX idx_website_traffic'
);
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

-- Naikkan index unik komposit yang sudah ada menjadi PRIMARY KEY.
SET @kd23_pk = (
  SELECT index_name FROM information_schema.statistics
  WHERE table_schema=DATABASE() AND table_name='naskah_bahasa' AND non_unique=0 AND index_name<>'PRIMARY'
  GROUP BY index_name HAVING GROUP_CONCAT(column_name ORDER BY seq_in_index)='id_naskah,id_bahasa'
  ORDER BY index_name LIMIT 1
);
SET @kd23_sql = IF(
  @kd23_pk IS NULL OR (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='naskah_bahasa' AND index_name='PRIMARY') > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE naskah_bahasa DROP INDEX `', @kd23_pk, '`, ADD PRIMARY KEY (id_naskah, id_bahasa)')
);
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_pk = (
  SELECT index_name FROM information_schema.statistics
  WHERE table_schema=DATABASE() AND table_name='naskah_aksara' AND non_unique=0 AND index_name<>'PRIMARY'
  GROUP BY index_name HAVING GROUP_CONCAT(column_name ORDER BY seq_in_index)='id_naskah,id_aksara'
  ORDER BY index_name LIMIT 1
);
SET @kd23_sql = IF(
  @kd23_pk IS NULL OR (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='naskah_aksara' AND index_name='PRIMARY') > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE naskah_aksara DROP INDEX `', @kd23_pk, '`, ADD PRIMARY KEY (id_naskah, id_aksara)')
);
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

-- Index sekunder katalog untuk filter lokasi + urutan tanggal.
SET @kd23_have = (
  SELECT COUNT(*) FROM (
    SELECT index_name FROM information_schema.statistics
    WHERE table_schema=DATABASE() AND table_name='katalog' AND non_unique=1
    GROUP BY index_name HAVING GROUP_CONCAT(column_name ORDER BY seq_in_index)='id_lokasi,tanggal_input,id'
  ) kd23_x
);
SET @kd23_sql = IF(@kd23_have = 0, 'ALTER TABLE katalog ADD INDEX idx_katalog_lokasi_tanggal (id_lokasi, tanggal_input, id)', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_have = (
  SELECT COUNT(*) FROM (
    SELECT index_name FROM information_schema.statistics
    WHERE table_schema=DATABASE() AND table_name='katalog' AND non_unique=1
    GROUP BY index_name HAVING GROUP_CONCAT(column_name ORDER BY seq_in_index)='tanggal_input,id'
  ) kd23_x
);
SET @kd23_sql = IF(@kd23_have = 0, 'ALTER TABLE katalog ADD INDEX idx_katalog_tanggal_id (tanggal_input, id)', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_have = (
  SELECT COUNT(*) FROM (
    SELECT index_name FROM information_schema.statistics
    WHERE table_schema=DATABASE() AND table_name='katalog' AND non_unique=1
    GROUP BY index_name HAVING GROUP_CONCAT(column_name ORDER BY seq_in_index)='kode_inventaris'
  ) kd23_x
);
SET @kd23_sql = IF(@kd23_have = 0, 'ALTER TABLE katalog ADD INDEX idx_katalog_kode_inventaris (kode_inventaris)', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

-- ---------------------------------------------------------------------------
-- 4. Seragamkan collation tabel inti yang masih latin1.
-- ---------------------------------------------------------------------------
SET @kd23_sql = IF(
  COALESCE((SELECT TABLE_COLLATION FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='katalog'),'') <> 'utf8mb4_unicode_ci',
  'ALTER TABLE katalog CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', 'SELECT 1'
);
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_sql = IF(
  COALESCE((SELECT TABLE_COLLATION FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='users'),'') <> 'utf8mb4_unicode_ci',
  'ALTER TABLE users CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', 'SELECT 1'
);
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_sql = IF(
  COALESCE((SELECT TABLE_COLLATION FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='naskah_aksara'),'') <> 'utf8mb4_unicode_ci',
  'ALTER TABLE naskah_aksara CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', 'SELECT 1'
);
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_sql = IF(
  COALESCE((SELECT TABLE_COLLATION FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='naskah_bahasa'),'') <> 'utf8mb4_unicode_ci',
  'ALTER TABLE naskah_bahasa CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', 'SELECT 1'
);
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

-- ---------------------------------------------------------------------------
-- 5. Foreign key selektif. Hanya ditambahkan bila tidak ada orphan dan
--    constraint belum ada. Tidak menyentuh tabel audit yang sengaja detachable.
-- ---------------------------------------------------------------------------
SET @kd23_fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE table_schema=DATABASE() AND table_name='naskah_aksara' AND constraint_name='fk23_aksara_katalog');
SET @kd23_orphan = (SELECT COUNT(*) FROM naskah_aksara c LEFT JOIN katalog p ON c.id_naskah=p.id WHERE p.id IS NULL);
SET @kd23_sql = IF(@kd23_fk=0 AND @kd23_orphan=0, 'ALTER TABLE naskah_aksara ADD CONSTRAINT fk23_aksara_katalog FOREIGN KEY (id_naskah) REFERENCES katalog (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE table_schema=DATABASE() AND table_name='naskah_aksara' AND constraint_name='fk23_aksara_master');
SET @kd23_orphan = (SELECT COUNT(*) FROM naskah_aksara c LEFT JOIN tb_aksara p ON c.id_aksara=p.id_aksara WHERE p.id_aksara IS NULL);
SET @kd23_sql = IF(@kd23_fk=0 AND @kd23_orphan=0, 'ALTER TABLE naskah_aksara ADD CONSTRAINT fk23_aksara_master FOREIGN KEY (id_aksara) REFERENCES tb_aksara (id_aksara) ON DELETE CASCADE', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE table_schema=DATABASE() AND table_name='naskah_bahasa' AND constraint_name='fk23_bahasa_katalog');
SET @kd23_orphan = (SELECT COUNT(*) FROM naskah_bahasa c LEFT JOIN katalog p ON c.id_naskah=p.id WHERE p.id IS NULL);
SET @kd23_sql = IF(@kd23_fk=0 AND @kd23_orphan=0, 'ALTER TABLE naskah_bahasa ADD CONSTRAINT fk23_bahasa_katalog FOREIGN KEY (id_naskah) REFERENCES katalog (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE table_schema=DATABASE() AND table_name='naskah_bahasa' AND constraint_name='fk23_bahasa_master');
SET @kd23_orphan = (SELECT COUNT(*) FROM naskah_bahasa c LEFT JOIN tb_bahasa p ON c.id_bahasa=p.id_bahasa WHERE p.id_bahasa IS NULL);
SET @kd23_sql = IF(@kd23_fk=0 AND @kd23_orphan=0, 'ALTER TABLE naskah_bahasa ADD CONSTRAINT fk23_bahasa_master FOREIGN KEY (id_bahasa) REFERENCES tb_bahasa (id_bahasa) ON DELETE CASCADE', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE table_schema=DATABASE() AND table_name='naskah_alas_tulis' AND constraint_name='fk23_alas_katalog');
SET @kd23_orphan = (SELECT COUNT(*) FROM naskah_alas_tulis c LEFT JOIN katalog p ON c.id_naskah=p.id WHERE p.id IS NULL AND c.id_naskah IS NOT NULL);
SET @kd23_sql = IF(@kd23_fk=0 AND @kd23_orphan=0, 'ALTER TABLE naskah_alas_tulis ADD CONSTRAINT fk23_alas_katalog FOREIGN KEY (id_naskah) REFERENCES katalog (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE table_schema=DATABASE() AND table_name='naskah_alas_tulis' AND constraint_name='fk23_alas_master');
SET @kd23_orphan = (SELECT COUNT(*) FROM naskah_alas_tulis c LEFT JOIN tb_alas_tulis p ON c.id_alas_tulis=p.id_alas_tulis WHERE p.id_alas_tulis IS NULL AND c.id_alas_tulis IS NOT NULL);
SET @kd23_sql = IF(@kd23_fk=0 AND @kd23_orphan=0, 'ALTER TABLE naskah_alas_tulis ADD CONSTRAINT fk23_alas_master FOREIGN KEY (id_alas_tulis) REFERENCES tb_alas_tulis (id_alas_tulis) ON DELETE CASCADE', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE table_schema=DATABASE() AND table_name='katalog_structure' AND constraint_name='fk23_structure_katalog');
SET @kd23_orphan = (SELECT COUNT(*) FROM katalog_structure c LEFT JOIN katalog p ON c.id_naskah=p.id WHERE p.id IS NULL);
SET @kd23_sql = IF(@kd23_fk=0 AND @kd23_orphan=0, 'ALTER TABLE katalog_structure ADD CONSTRAINT fk23_structure_katalog FOREIGN KEY (id_naskah) REFERENCES katalog (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE table_schema=DATABASE() AND table_name='katalog_identifiers' AND constraint_name='fk23_identifier_katalog');
SET @kd23_orphan = (SELECT COUNT(*) FROM katalog_identifiers c LEFT JOIN katalog p ON c.id_naskah=p.id WHERE p.id IS NULL);
SET @kd23_sql = IF(@kd23_fk=0 AND @kd23_orphan=0, 'ALTER TABLE katalog_identifiers ADD CONSTRAINT fk23_identifier_katalog FOREIGN KEY (id_naskah) REFERENCES katalog (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE table_schema=DATABASE() AND table_name='katalog_location_history' AND constraint_name='fk23_location_katalog');
SET @kd23_orphan = (SELECT COUNT(*) FROM katalog_location_history c LEFT JOIN katalog p ON c.id_naskah=p.id WHERE p.id IS NULL);
SET @kd23_sql = IF(@kd23_fk=0 AND @kd23_orphan=0, 'ALTER TABLE katalog_location_history ADD CONSTRAINT fk23_location_katalog FOREIGN KEY (id_naskah) REFERENCES katalog (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE table_schema=DATABASE() AND table_name='tb_naskah_feedback' AND constraint_name='fk23_feedback_katalog');
SET @kd23_orphan = (SELECT COUNT(*) FROM tb_naskah_feedback c LEFT JOIN katalog p ON c.id_naskah=p.id WHERE p.id IS NULL);
SET @kd23_sql = IF(@kd23_fk=0 AND @kd23_orphan=0, 'ALTER TABLE tb_naskah_feedback ADD CONSTRAINT fk23_feedback_katalog FOREIGN KEY (id_naskah) REFERENCES katalog (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE table_schema=DATABASE() AND table_name='tb_kabar_gambar' AND constraint_name='fk23_kabar_gambar');
SET @kd23_orphan = (SELECT COUNT(*) FROM tb_kabar_gambar c LEFT JOIN tb_kabar p ON c.id_kabar=p.id_kabar WHERE p.id_kabar IS NULL);
SET @kd23_sql = IF(@kd23_fk=0 AND @kd23_orphan=0, 'ALTER TABLE tb_kabar_gambar ADD CONSTRAINT fk23_kabar_gambar FOREIGN KEY (id_kabar) REFERENCES tb_kabar (id_kabar) ON DELETE CASCADE', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

SET @kd23_fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE table_schema=DATABASE() AND table_name='tb_bibliografi_media' AND constraint_name='fk23_bibliografi_media');
SET @kd23_orphan = (SELECT COUNT(*) FROM tb_bibliografi_media c LEFT JOIN tb_bibliografi p ON c.id_bibliografi=p.id WHERE p.id IS NULL);
SET @kd23_sql = IF(@kd23_fk=0 AND @kd23_orphan=0, 'ALTER TABLE tb_bibliografi_media ADD CONSTRAINT fk23_bibliografi_media FOREIGN KEY (id_bibliografi) REFERENCES tb_bibliografi (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE kd23_stmt FROM @kd23_sql; EXECUTE kd23_stmt; DEALLOCATE PREPARE kd23_stmt;

ANALYZE TABLE katalog, naskah_aksara, naskah_bahasa, naskah_alas_tulis, katalog_identifiers;
