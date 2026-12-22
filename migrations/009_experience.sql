-- Work experience and education as part of the profile (used by the CV generator and the public profile).

CREATE TABLE IF NOT EXISTS user_experience (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  company VARCHAR(120) NULL,
  period VARCHAR(40) NULL,
  description VARCHAR(600) NULL,
  sort SMALLINT NOT NULL DEFAULT 0,
  KEY idx_exp_user (user_id, sort),
  CONSTRAINT fk_exp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

CREATE TABLE IF NOT EXISTS user_education (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  school VARCHAR(160) NOT NULL,
  field VARCHAR(160) NULL,
  period VARCHAR(40) NULL,
  sort SMALLINT NOT NULL DEFAULT 0,
  KEY idx_edu_user (user_id, sort),
  CONSTRAINT fk_edu_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;
