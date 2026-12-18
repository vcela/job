-- AI usage log: one row per OpenAI call (no prompts or answers are stored).
CREATE TABLE IF NOT EXISTS ai_usage (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  feature VARCHAR(40) NOT NULL,
  model VARCHAR(60) NOT NULL,
  input_tokens INT UNSIGNED NOT NULL DEFAULT 0,
  output_tokens INT UNSIGNED NOT NULL DEFAULT 0,
  cost_usd DECIMAL(10,6) NOT NULL DEFAULT 0,
  status ENUM('ok','error') NOT NULL DEFAULT 'ok',
  error VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ai_created (created_at),
  KEY idx_ai_user (user_id, created_at),
  CONSTRAINT fk_ai_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

INSERT IGNORE INTO app_settings (`key`, `value`) VALUES
  ('ai.enabled', '1'),
  ('ai.model', 'gpt-6-luna'),
  ('ai.price_in', '0.10'),
  ('ai.price_out', '0.50'),
  ('ai.monthly_budget', '5'),
  ('ai.cv_daily_limit', '3');
