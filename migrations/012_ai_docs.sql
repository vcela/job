-- AI tailored CVs and cover letters. Unlike other AI calls the result is kept, so the user can return to it.
CREATE TABLE IF NOT EXISTS ai_documents (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  kind ENUM('cv_tailor','cover_letter') NOT NULL,
  job_id INT UNSIGNED NULL,
  title VARCHAR(220) NOT NULL,
  input JSON NOT NULL,
  output JSON NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_aidoc_user (user_id, created_at),
  KEY idx_aidoc_job (job_id),
  CONSTRAINT fk_aidoc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_aidoc_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

INSERT IGNORE INTO app_settings (`key`, `value`) VALUES
  ('ai.tailor_daily_limit', '10'),
  ('ai.letter_daily_limit', '10');
