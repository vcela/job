-- Job offers fetched from external sources (APIs and public ATS feeds).
CREATE TABLE IF NOT EXISTS feed_jobs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  source VARCHAR(30) NOT NULL,
  ext_id VARCHAR(120) NOT NULL,
  hash CHAR(40) NOT NULL,
  title VARCHAR(255) NOT NULL,
  company VARCHAR(160) NULL,
  location VARCHAR(160) NULL,
  country CHAR(2) NULL,
  remote TINYINT(1) NOT NULL DEFAULT 0,
  salary_min INT UNSIGNED NULL,
  salary_max INT UNSIGNED NULL,
  currency CHAR(3) NULL,
  url VARCHAR(700) NOT NULL,
  snippet TEXT NULL,
  posted_at DATETIME NULL,
  first_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_feed (source, ext_id),
  KEY idx_feed_hash (hash),
  KEY idx_feed_seen (last_seen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- Cached search runs so the same query does not hit the APIs again for a few hours.
CREATE TABLE IF NOT EXISTS feed_queries (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  qhash CHAR(40) NOT NULL UNIQUE,
  fetched_at DATETIME NOT NULL,
  errors TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS feed_query_jobs (
  query_id INT UNSIGNED NOT NULL,
  job_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (query_id, job_id),
  CONSTRAINT fk_fqj_q FOREIGN KEY (query_id) REFERENCES feed_queries(id) ON DELETE CASCADE,
  CONSTRAINT fk_fqj_j FOREIGN KEY (job_id) REFERENCES feed_jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS saved_searches (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  q VARCHAR(120) NOT NULL,
  country CHAR(2) NULL,
  location VARCHAR(120) NULL,
  remote TINYINT(1) NOT NULL DEFAULT 0,
  notify TINYINT(1) NOT NULL DEFAULT 1,
  last_checked DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ss_user (user_id),
  CONSTRAINT fk_ss_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS saved_search_seen (
  search_id INT UNSIGNED NOT NULL,
  hash CHAR(40) NOT NULL,
  PRIMARY KEY (search_id, hash),
  CONSTRAINT fk_sss FOREIGN KEY (search_id) REFERENCES saved_searches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- Watched companies: public ATS feed detected from the careers URL.
ALTER TABLE companies
  ADD COLUMN IF NOT EXISTS ats VARCHAR(20) NULL AFTER careers_url,
  ADD COLUMN IF NOT EXISTS ats_slug VARCHAR(120) NULL AFTER ats,
  ADD COLUMN IF NOT EXISTS ats_checked DATETIME NULL AFTER ats_slug,
  ADD COLUMN IF NOT EXISTS ats_error VARCHAR(255) NULL AFTER ats_checked;

CREATE TABLE IF NOT EXISTS company_postings (
  company_id INT UNSIGNED NOT NULL,
  ext_id VARCHAR(120) NOT NULL,
  title VARCHAR(255) NOT NULL,
  location VARCHAR(160) NULL,
  url VARCHAR(700) NOT NULL,
  first_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (company_id, ext_id),
  CONSTRAINT fk_cp_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type VARCHAR(30) NOT NULL,
  title VARCHAR(200) NOT NULL,
  body VARCHAR(500) NULL,
  url VARCHAR(300) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME NULL,
  pushed_at DATETIME NULL,
  emailed_at DATETIME NULL,
  KEY idx_n_user (user_id, created_at),
  KEY idx_n_push (pushed_at),
  CONSTRAINT fk_n_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS notification_prefs (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  push TINYINT(1) NOT NULL DEFAULT 1,
  digest ENUM('off','daily','weekly') NOT NULL DEFAULT 'weekly',
  quiet_from TINYINT UNSIGNED NOT NULL DEFAULT 21,
  quiet_to TINYINT UNSIGNED NOT NULL DEFAULT 8,
  last_digest DATETIME NULL,
  CONSTRAINT fk_np_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS push_subscriptions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  endpoint VARCHAR(700) NOT NULL,
  p256dh VARCHAR(200) NOT NULL,
  auth VARCHAR(60) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_ok DATETIME NULL,
  UNIQUE KEY uq_push_endpoint (endpoint(255)),
  KEY idx_push_user (user_id),
  CONSTRAINT fk_push_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- Tracker reminders are sent once per item and step.
ALTER TABLE tracker_items
  ADD COLUMN IF NOT EXISTS reminded_at DATETIME NULL;

INSERT IGNORE INTO app_settings (`key`, `value`) VALUES
  ('feeds.enabled', 'ba,arbeitnow,remotive,adzuna,jooble'),
  ('cron.last_run', '');
