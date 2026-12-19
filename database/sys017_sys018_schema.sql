-- sys017 Cache / sys018 Report
CREATE TABLE IF NOT EXISTS sys017settings (
  setting_key VARCHAR(50) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys017namespaces (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(100) NULL,
  builtin TINYINT(1) NOT NULL DEFAULT 0,
  ttl_seconds INT UNSIGNED NOT NULL DEFAULT 300,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  max_entries INT UNSIGNED NOT NULL DEFAULT 0,
  note VARCHAR(300) NULL,
  last_flushed_at DATETIME NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys017stats (
  bucket DATETIME NOT NULL,
  ns VARCHAR(40) NOT NULL,
  hits BIGINT UNSIGNED NOT NULL DEFAULT 0,
  misses BIGINT UNSIGNED NOT NULL DEFAULT 0,
  writes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  forgets BIGINT UNSIGNED NOT NULL DEFAULT 0,
  saved_ms BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (bucket, ns)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys017rules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  namespace_code VARCHAR(40) NOT NULL DEFAULT '*',
  action ENUM('clear','sweep','warm') NOT NULL DEFAULT 'sweep',
  every_minutes INT UNSIGNED NOT NULL DEFAULT 60,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  last_run_at DATETIME NULL,
  last_result VARCHAR(200) NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  KEY idx_due (enabled, last_run_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys017logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  action VARCHAR(20) NOT NULL,
  ns VARCHAR(40) NULL,
  entries INT UNSIGNED NOT NULL DEFAULT 0,
  bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  trigger_type VARCHAR(10) NOT NULL DEFAULT 'manual',
  user_id BIGINT UNSIGNED NULL,
  detail VARCHAR(300) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_created (created_at), KEY idx_ns (ns)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys018settings (
  setting_key VARCHAR(50) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys018templates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(60) NULL,
  description VARCHAR(500) NULL,
  dataset VARCHAR(40) NOT NULL,
  definition MEDIUMTEXT NOT NULL,
  visibility ENUM('private','roles','all') NOT NULL DEFAULT 'private',
  cache_ttl INT UNSIGNED NOT NULL DEFAULT 0,
  owner_id BIGINT UNSIGNED NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  run_count INT UNSIGNED NOT NULL DEFAULT 0,
  last_run_at DATETIME NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_code (code), KEY idx_ds (dataset), KEY idx_owner (owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys018access (
  template_id INT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (template_id, role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys018runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  template_id INT UNSIGNED NOT NULL,
  template_name VARCHAR(150) NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  params TEXT NULL,
  format VARCHAR(10) NOT NULL DEFAULT 'view',
  row_count INT UNSIGNED NOT NULL DEFAULT 0,
  duration_ms INT UNSIGNED NOT NULL DEFAULT 0,
  from_cache TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('ok','error') NOT NULL DEFAULT 'ok',
  error VARCHAR(300) NULL,
  created_at DATETIME NOT NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  KEY idx_tpl (template_id), KEY idx_user (user_id, created_at), KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
