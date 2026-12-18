-- F4: questionnaires, career goal with roadmap, own-project ideas, personal AI radar.
CREATE TABLE IF NOT EXISTS quiz_results (
  user_id INT UNSIGNED NOT NULL,
  quiz VARCHAR(20) NOT NULL,
  answers JSON NOT NULL,
  result JSON NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, quiz),
  CONSTRAINT fk_quiz_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS goals (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  band VARCHAR(10) NOT NULL,
  slug VARCHAR(60) NULL,
  title VARCHAR(200) NOT NULL,
  why VARCHAR(500) NULL,
  target_date DATE NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_goal_user (user_id, active),
  CONSTRAINT fk_goal_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS roadmap_steps (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  goal_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  type VARCHAR(12) NOT NULL DEFAULT 'learn',
  due DATE NULL,
  done_at DATETIME NULL,
  tracker_id INT UNSIGNED NULL,
  link VARCHAR(300) NULL,
  sort SMALLINT NOT NULL DEFAULT 0,
  reminded_at DATETIME NULL,
  KEY idx_step_goal (goal_id, sort),
  KEY idx_step_due (due, done_at),
  CONSTRAINT fk_step_goal FOREIGN KEY (goal_id) REFERENCES goals(id) ON DELETE CASCADE,
  CONSTRAINT fk_step_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS own_ideas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  ideas JSON NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ideas_user (user_id, created_at),
  CONSTRAINT fk_ideas_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

ALTER TABLE profiles
  ADD COLUMN IF NOT EXISTS radar_slug VARCHAR(60) NULL AFTER currency;

INSERT IGNORE INTO app_settings (`key`, `value`) VALUES ('ai.ideas_daily_limit', '3');
