-- M14b: optional public profile /u/{nick} with portfolio, contact form and reports. No IP addresses are stored.
ALTER TABLE profiles
  ADD COLUMN IF NOT EXISTS avatar VARCHAR(80) NULL;

CREATE TABLE IF NOT EXISTS public_profiles (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  nick VARCHAR(30) NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  indexable TINYINT(1) NOT NULL DEFAULT 0,
  display_name VARCHAR(80) NULL,
  intro VARCHAR(600) NULL,
  dream VARCHAR(1000) NULL,
  help_with VARCHAR(600) NULL,
  open_to SET('collab','gig','volunteer','mentoring','freelance','job') NULL,
  sections SET('ikigai','work','dream','portfolio','skills') NULL,
  hidden_by_admin TINYINT(1) NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_public_nick (nick),
  KEY idx_public_on (enabled, hidden_by_admin),
  CONSTRAINT fk_public_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS portfolio_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  kind ENUM('photo','video','link','project') NOT NULL,
  title VARCHAR(120) NOT NULL,
  note VARCHAR(500) NULL,
  level ENUM('pro','learning') NOT NULL DEFAULT 'pro',
  image VARCHAR(80) NULL,
  url VARCHAR(500) NULL,
  sort SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_portfolio_user (user_id, sort),
  CONSTRAINT fk_portfolio_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS profile_messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  from_name VARCHAR(80) NOT NULL,
  from_email VARCHAR(190) NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pmsg_user (user_id, created_at),
  CONSTRAINT fk_pmsg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS profile_reports (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  reason VARCHAR(1000) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  KEY idx_preport_open (resolved_at, created_at),
  CONSTRAINT fk_preport_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;
