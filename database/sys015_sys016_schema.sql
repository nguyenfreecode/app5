-- sys015 Giam sat he thong + sys016 Tim kiem (MariaDB 10.11)
-- Dung chung cho schema.sql (cai moi) va upgrade_sys015_sys016.sql (nang cap)

CREATE TABLE IF NOT EXISTS sys015settings (
  setting_key   VARCHAR(60) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(500) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys015metrics (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  sampled_at  DATETIME NOT NULL,
  cpu_pct     DECIMAL(5,1) NULL,
  load1       DECIMAL(7,2) NULL,
  mem_total   BIGINT UNSIGNED NULL,
  mem_used    BIGINT UNSIGNED NULL,
  disk_total  BIGINT UNSIGNED NULL,
  disk_free   BIGINT UNSIGNED NULL,
  db_ms       DECIMAL(9,2) NULL,
  db_threads  INT NULL,
  db_max_conn INT NULL,
  db_size     BIGINT UNSIGNED NULL,
  php_mem     BIGINT UNSIGNED NULL,
  req_count   INT NOT NULL DEFAULT 0,
  avg_ms      DECIMAL(9,1) NULL,
  err_count   INT NOT NULL DEFAULT 0,
  KEY idx_sampled (sampled_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys015perf (
  bucket     DATETIME NOT NULL,
  module     VARCHAR(20) NOT NULL,
  requests   INT NOT NULL DEFAULT 0,
  total_ms   BIGINT NOT NULL DEFAULT 0,
  max_ms     INT NOT NULL DEFAULT 0,
  errors     INT NOT NULL DEFAULT 0,
  total_mem  BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (bucket, module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys015slow (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  occurred_at DATETIME NOT NULL,
  module      VARCHAR(20) NULL,
  method      VARCHAR(8) NULL,
  path        VARCHAR(255) NULL,
  status_code SMALLINT NULL,
  duration_ms INT NOT NULL,
  mem_bytes   BIGINT UNSIGNED NULL,
  user_id     BIGINT UNSIGNED NULL,
  KEY idx_at (occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys015checks (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code            VARCHAR(40) NOT NULL,
  category        VARCHAR(20) NOT NULL,
  unit            VARCHAR(10) NULL,
  warn_value      DECIMAL(12,2) NOT NULL DEFAULT 0,
  crit_value      DECIMAL(12,2) NOT NULL DEFAULT 0,
  enabled         TINYINT(1) NOT NULL DEFAULT 1,
  last_level      ENUM('ok','warning','critical','unknown') NOT NULL DEFAULT 'unknown',
  last_val      DECIMAL(14,2) NULL,
  last_message    VARCHAR(300) NULL,
  last_checked_at DATETIME NULL,
  breach_count    INT NOT NULL DEFAULT 0,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys015incidents (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  check_code   VARCHAR(40) NOT NULL,
  severity     ENUM('warning','critical') NOT NULL,
  status       ENUM('open','acknowledged','resolved') NOT NULL DEFAULT 'open',
  message      VARCHAR(300) NULL,
  value        DECIMAL(14,2) NULL,
  peak_value   DECIMAL(14,2) NULL,
  opened_at    DATETIME NOT NULL,
  last_seen_at DATETIME NOT NULL,
  resolved_at  DATETIME NULL,
  auto_resolved TINYINT(1) NOT NULL DEFAULT 0,
  acked_by     BIGINT UNSIGNED NULL,
  acked_at     DATETIME NULL,
  note         VARCHAR(500) NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  KEY idx_check (check_code, status),
  KEY idx_opened (opened_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys016settings (
  setting_key   VARCHAR(60) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(500) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys016sources (
  entity          VARCHAR(30) NOT NULL PRIMARY KEY,
  enabled         TINYINT(1) NOT NULL DEFAULT 1,
  doc_count       INT UNSIGNED NOT NULL DEFAULT 0,
  last_indexed_at DATETIME NULL,
  last_full_at    DATETIME NULL,
  last_ms         INT NULL,
  last_error      VARCHAR(300) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys016index (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entity      VARCHAR(30) NOT NULL,
  ref_id      BIGINT UNSIGNED NOT NULL,
  code        VARCHAR(120) NULL,
  title       VARCHAR(300) NOT NULL,
  body        MEDIUMTEXT NULL,
  code_f      VARCHAR(120) NULL,
  title_f     VARCHAR(300) NULL,
  body_f      MEDIUMTEXT NULL,
  node_id     BIGINT UNSIGNED NULL,
  src_updated_at DATETIME NULL,
  indexed_at  DATETIME NOT NULL,
  UNIQUE KEY uq_ref (entity, ref_id),
  KEY idx_code (code_f),
  KEY idx_node (node_id),
  KEY idx_upd (src_updated_at),
  FULLTEXT KEY ft_all (code_f, title_f, body_f)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys016saved (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id      BIGINT UNSIGNED NOT NULL,
  name         VARCHAR(150) NOT NULL,
  query_string VARCHAR(1000) NOT NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys016logs (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id      BIGINT UNSIGNED NULL,
  keyword      VARCHAR(200) NOT NULL,
  mode         VARCHAR(12) NOT NULL,
  entities     VARCHAR(300) NULL,
  result_count INT NOT NULL DEFAULT 0,
  duration_ms  INT NOT NULL DEFAULT 0,
  created_at   DATETIME NOT NULL,
  KEY idx_at (created_at),
  KEY idx_kw (keyword)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
