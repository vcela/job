-- Account security: two-factor authentication (TOTP), recovery codes, Google sign-in.
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS totp_secret VARCHAR(255) NULL AFTER password_hash,
  ADD COLUMN IF NOT EXISTS totp_enabled_at DATETIME NULL AFTER totp_secret,
  ADD COLUMN IF NOT EXISTS totp_last_step BIGINT UNSIGNED NULL AFTER totp_enabled_at,
  ADD COLUMN IF NOT EXISTS google_sub VARCHAR(64) NULL AFTER totp_last_step,
  ADD COLUMN IF NOT EXISTS password_set TINYINT(1) NOT NULL DEFAULT 1 AFTER google_sub;

CREATE UNIQUE INDEX IF NOT EXISTS uq_users_google ON users (google_sub);

CREATE TABLE IF NOT EXISTS user_recovery_codes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  code_hash CHAR(64) NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_recovery_user (user_id),
  CONSTRAINT fk_recovery_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;
