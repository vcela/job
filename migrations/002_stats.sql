-- Visit statistics (cookieless). Visitors are daily-salted hashes, no IP addresses are stored.

CREATE TABLE IF NOT EXISTS stats_pageviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pv_key CHAR(32) NOT NULL,
  ts INT UNSIGNED NOT NULL,
  day DATE NOT NULL,
  visitor CHAR(24) NOT NULL,
  session CHAR(24) NOT NULL,
  is_entry TINYINT(1) NOT NULL,
  path VARCHAR(250) NOT NULL,
  status SMALLINT UNSIGNED NOT NULL,
  source VARCHAR(120) NOT NULL,
  source_type VARCHAR(20) NOT NULL,
  ref VARCHAR(250) NULL,
  campaign VARCHAR(250) NULL,
  device VARCHAR(20) NULL,
  browser VARCHAR(40) NULL,
  os VARCHAR(20) NULL,
  lang CHAR(2) NULL,
  country CHAR(2) NULL,
  engaged_ms INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_pv_key (pv_key),
  KEY idx_pv_day (day),
  KEY idx_pv_session (session),
  KEY idx_pv_visitor (visitor, ts)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS stats_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ts INT UNSIGNED NOT NULL,
  day DATE NOT NULL,
  session CHAR(24) NOT NULL,
  path VARCHAR(250) NOT NULL,
  type VARCHAR(20) NOT NULL,
  label VARCHAR(200) NOT NULL,
  KEY idx_ev_day (day),
  KEY idx_ev_session (session)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS stats_bots (
  day DATE NOT NULL,
  bot VARCHAR(60) NOT NULL,
  kind VARCHAR(10) NOT NULL,
  path VARCHAR(250) NOT NULL,
  hits INT UNSIGNED NOT NULL,
  PRIMARY KEY (day, bot, path)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS stats_refused (
  day DATE NOT NULL,
  reason VARCHAR(20) NOT NULL,
  hits INT UNSIGNED NOT NULL,
  PRIMARY KEY (day, reason)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS stats_daily (
  day DATE NOT NULL PRIMARY KEY,
  visitors INT UNSIGNED NOT NULL,
  visits INT UNSIGNED NOT NULL,
  pageviews INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS stats_meta (
  name VARCHAR(40) NOT NULL PRIMARY KEY,
  value VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;
