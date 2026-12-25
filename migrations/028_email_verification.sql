-- NULL registered_public_at preserves access for existing and staff-created accounts.
SELECT CONCAT_WS(', ',
    IF(COUNT(IF(column_name='registered_public_at',1,NULL)),NULL,'ADD registered_public_at DATETIME NULL'),
    IF(COUNT(IF(column_name='email_verified_at',1,NULL)),NULL,'ADD email_verified_at DATETIME NULL'),
    IF(COUNT(IF(column_name='approved_at',1,NULL)),NULL,'ADD approved_at DATETIME NULL'),
    IF(COUNT(IF(column_name='approved_by',1,NULL)),NULL,'ADD approved_by BIGINT UNSIGNED NULL'),
    IF(COUNT(IF(column_name='review_note',1,NULL)),NULL,'ADD review_note VARCHAR(500) NULL')
) INTO @kd28_cols FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='users';
SET @kd28_sql = IF(@kd28_cols='', 'SELECT 1', CONCAT('ALTER TABLE users ', @kd28_cols));
PREPARE kd28 FROM @kd28_sql;
EXECUTE kd28;
DEALLOCATE PREPARE kd28;

CREATE TABLE IF NOT EXISTS kandaga_registration_settings (
  id TINYINT UNSIGNED PRIMARY KEY,
  automatic TINYINT(1) NOT NULL DEFAULT 0,
  site_url VARCHAR(500) NOT NULL,
  notify_email VARCHAR(254) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS kandaga_email_verifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  email_hash BINARY(32) NOT NULL,
  token_hash BINARY(32) NULL,
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  delivery VARCHAR(12) NOT NULL DEFAULT 'pending',
  UNIQUE KEY uq_verification_token (token_hash),
  KEY ix_verification_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
