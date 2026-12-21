-- sys020 Integration
CREATE TABLE IF NOT EXISTS sys020settings (setting_key VARCHAR(60) NOT NULL PRIMARY KEY, setting_value VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys020connections (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL, name VARCHAR(100) NOT NULL,
  base_url VARCHAR(300) NOT NULL,
  auth_type ENUM('none','basic','bearer','apikey') NOT NULL DEFAULT 'none',
  auth_user VARCHAR(100) NULL, secret_enc TEXT NULL, api_key_header VARCHAR(60) NULL,
  headers TEXT NULL,
  timeout_s SMALLINT UNSIGNED NOT NULL DEFAULT 20,
  verify_ssl TINYINT(1) NOT NULL DEFAULT 1,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  note VARCHAR(300) NULL,
  last_test_at DATETIME NULL, last_test_ok TINYINT(1) NULL, last_test_msg VARCHAR(300) NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys020jobs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL, name VARCHAR(100) NOT NULL,
  connection_id INT UNSIGNED NOT NULL,
  direction ENUM('push','pull') NOT NULL DEFAULT 'push',
  dataset VARCHAR(40) NULL,
  http_method ENUM('POST','PUT','GET') NOT NULL DEFAULT 'POST',
  path VARCHAR(300) NULL,
  batch_size SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  mapping TEXT NULL,
  id_field VARCHAR(60) NULL,
  run_as INT UNSIGNED NULL,
  interval_minutes INT UNSIGNED NOT NULL DEFAULT 0,
  max_retries TINYINT UNSIGNED NOT NULL DEFAULT 3,
  retry_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  next_run_at DATETIME NULL, last_run_at DATETIME NULL, last_status VARCHAR(10) NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_code (code), KEY idx_conn (connection_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys020runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  job_id INT UNSIGNED NOT NULL, parent_id BIGINT UNSIGNED NULL,
  status ENUM('running','ok','error','retry','failed') NOT NULL DEFAULT 'running',
  trigger_type ENUM('schedule','manual','retry') NOT NULL DEFAULT 'manual',
  attempt TINYINT UNSIGNED NOT NULL DEFAULT 1,
  records INT UNSIGNED NOT NULL DEFAULT 0, http_code SMALLINT UNSIGNED NULL, duration_ms INT UNSIGNED NOT NULL DEFAULT 0,
  error VARCHAR(500) NULL, next_retry_at DATETIME NULL, user_id INT UNSIGNED NULL,
  started_at DATETIME NOT NULL, finished_at DATETIME NULL,
  KEY idx_job (job_id, id), KEY idx_status (status, next_retry_at), KEY idx_started (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys020inbox (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  job_id INT UNSIGNED NOT NULL, run_id BIGINT UNSIGNED NULL,
  ext_id VARCHAR(100) NOT NULL, payload MEDIUMTEXT NOT NULL,
  status ENUM('new','processed','ignored') NOT NULL DEFAULT 'new',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  UNIQUE KEY uq_ext (job_id, ext_id), KEY idx_status (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- sys021 API
CREATE TABLE IF NOT EXISTS sys021settings (setting_key VARCHAR(60) NOT NULL PRIMARY KEY, setting_value VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys021apis (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL, version VARCHAR(10) NOT NULL DEFAULT 'v1', name VARCHAR(100) NOT NULL,
  dataset VARCHAR(40) NOT NULL, allowed_fields VARCHAR(500) NULL,
  status ENUM('active','deprecated','disabled') NOT NULL DEFAULT 'active',
  max_page_size SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  description VARCHAR(300) NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_api (code, version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys021keys (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL, key_prefix CHAR(8) NOT NULL, key_hash CHAR(64) NOT NULL,
  user_id INT UNSIGNED NOT NULL, api_ids VARCHAR(300) NULL,
  rate_per_min INT UNSIGNED NOT NULL DEFAULT 60, quota_per_day INT UNSIGNED NOT NULL DEFAULT 10000,
  ip_allow VARCHAR(300) NULL, expires_at DATETIME NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1, last_used_at DATETIME NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_hash (key_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys021tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  key_id INT UNSIGNED NOT NULL, token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL, revoked_at DATETIME NULL,
  UNIQUE KEY uq_hash (token_hash), KEY idx_key (key_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys021logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  key_id INT UNSIGNED NULL, api_id INT UNSIGNED NULL,
  method VARCHAR(8) NOT NULL, path VARCHAR(200) NOT NULL, status SMALLINT UNSIGNED NOT NULL,
  ms INT UNSIGNED NOT NULL DEFAULT 0, bytes INT UNSIGNED NOT NULL DEFAULT 0, ip VARCHAR(45) NULL, error VARCHAR(200) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_key (key_id, created_at), KEY idx_api (api_id, created_at), KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- sys022 Scheduler
CREATE TABLE IF NOT EXISTS sys022settings (setting_key VARCHAR(60) NOT NULL PRIMARY KEY, setting_value VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys022tasks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL, name VARCHAR(100) NOT NULL, handler VARCHAR(60) NOT NULL, params VARCHAR(500) NULL,
  schedule_type ENUM('manual','interval','daily','weekly','monthly','once') NOT NULL DEFAULT 'interval',
  interval_minutes INT UNSIGNED NOT NULL DEFAULT 60,
  run_time CHAR(5) NULL, weekday TINYINT UNSIGNED NULL, monthday TINYINT UNSIGNED NULL, run_at DATETIME NULL,
  max_retries TINYINT UNSIGNED NOT NULL DEFAULT 0, retry_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  next_run_at DATETIME NULL, last_run_at DATETIME NULL, last_status VARCHAR(10) NULL, running_since DATETIME NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_code (code), KEY idx_next (enabled, next_run_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys022runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  task_id INT UNSIGNED NOT NULL, parent_id BIGINT UNSIGNED NULL,
  status ENUM('running','ok','error','retry','failed') NOT NULL DEFAULT 'running',
  trigger_type ENUM('schedule','manual','retry') NOT NULL DEFAULT 'schedule',
  attempt TINYINT UNSIGNED NOT NULL DEFAULT 1,
  output VARCHAR(1000) NULL, error VARCHAR(500) NULL, duration_ms INT UNSIGNED NOT NULL DEFAULT 0,
  next_retry_at DATETIME NULL, user_id INT UNSIGNED NULL,
  started_at DATETIME NOT NULL, finished_at DATETIME NULL,
  KEY idx_task (task_id, id), KEY idx_status (status, next_retry_at), KEY idx_started (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- sys023 Custom fields
CREATE TABLE IF NOT EXISTS sys023fields (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entity VARCHAR(40) NOT NULL, code VARCHAR(40) NOT NULL, label VARCHAR(100) NOT NULL,
  field_type ENUM('text','textarea','number','date','select','checkbox','email','phone') NOT NULL DEFAULT 'text',
  is_required TINYINT(1) NOT NULL DEFAULT 0, default_value VARCHAR(300) NULL, options TEXT NULL,
  show_if VARCHAR(300) NULL, help_text VARCHAR(200) NULL, sort_order SMALLINT NOT NULL DEFAULT 0,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_field (entity, code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys023values (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  field_id INT UNSIGNED NOT NULL, record_id BIGINT UNSIGNED NOT NULL, field_value TEXT NULL,
  updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_val (field_id, record_id), KEY idx_rec (record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- sys024 Security
CREATE TABLE IF NOT EXISTS sys024settings (setting_key VARCHAR(60) NOT NULL PRIMARY KEY, setting_value VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys024iprules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  rule_type ENUM('allow','deny') NOT NULL DEFAULT 'deny', cidr VARCHAR(50) NOT NULL, note VARCHAR(200) NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys024events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(30) NOT NULL, severity ENUM('info','warning','critical') NOT NULL DEFAULT 'warning',
  user_id INT UNSIGNED NULL, username VARCHAR(190) NULL, ip VARCHAR(45) NULL, detail VARCHAR(500) NULL,
  dedupe_key VARCHAR(100) NULL,
  status ENUM('open','ack','closed') NOT NULL DEFAULT 'open',
  handled_by INT UNSIGNED NULL, handled_at DATETIME NULL, created_at DATETIME NOT NULL,
  KEY idx_status (status, id), KEY idx_dedupe (dedupe_key, created_at), KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys024pwhistory (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, pw_hash VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, KEY idx_user (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- sys025 Maintenance
CREATE TABLE IF NOT EXISTS sys025settings (setting_key VARCHAR(60) NOT NULL PRIMARY KEY, setting_value VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys025windows (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL, message VARCHAR(500) NULL,
  kind ENUM('maintenance','upgrade','other') NOT NULL DEFAULT 'maintenance',
  mode ENUM('notice','block') NOT NULL DEFAULT 'block',
  starts_at DATETIME NOT NULL, ends_at DATETIME NOT NULL,
  status ENUM('scheduled','active','done','cancelled') NOT NULL DEFAULT 'scheduled',
  notified TINYINT(1) NOT NULL DEFAULT 0, version VARCHAR(30) NULL, check_result VARCHAR(500) NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  KEY idx_status (status, starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys025logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  window_id INT UNSIGNED NULL, log_type ENUM('maintenance','upgrade','cleanup','check') NOT NULL DEFAULT 'maintenance',
  title VARCHAR(150) NOT NULL, version VARCHAR(30) NULL,
  result ENUM('ok','warning','error') NOT NULL DEFAULT 'ok', details VARCHAR(1000) NULL,
  user_id INT UNSIGNED NULL, created_at DATETIME NOT NULL, KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
