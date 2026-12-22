-- Shareable result cards (anonymous test results have no user).

CREATE TABLE IF NOT EXISTS shares (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  token CHAR(16) NOT NULL,
  user_id INT UNSIGNED NULL,
  kind VARCHAR(20) NOT NULL,
  payload JSON NOT NULL,
  views INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_share_token (token),
  KEY idx_share_user (user_id),
  CONSTRAINT fk_share_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;
