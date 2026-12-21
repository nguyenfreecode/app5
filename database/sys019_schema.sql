-- sys019 AI
CREATE TABLE IF NOT EXISTS sys019settings (
  setting_key VARCHAR(50) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys019models (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(100) NOT NULL,
  provider ENUM('builtin','openai','ollama','anthropic','gemini') NOT NULL DEFAULT 'builtin',
  endpoint VARCHAR(300) NULL,
  model_name VARCHAR(100) NULL,
  api_key_enc TEXT NULL,
  timeout_s SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  max_tokens INT UNSIGNED NOT NULL DEFAULT 1024,
  temperature DECIMAL(3,2) NOT NULL DEFAULT 0.20,
  price_in DECIMAL(12,4) NOT NULL DEFAULT 0,
  price_out DECIMAL(12,4) NOT NULL DEFAULT 0,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  note VARCHAR(300) NULL,
  last_test_at DATETIME NULL,
  last_test_ok TINYINT(1) NULL,
  last_test_msg VARCHAR(300) NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys019model_roles (
  model_id INT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (model_id, role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys019quotas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  role_id INT UNSIGNED NULL,
  max_requests_day INT UNSIGNED NOT NULL DEFAULT 0,
  max_tokens_month BIGINT UNSIGNED NOT NULL DEFAULT 0,
  max_cost_month DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  KEY idx_role (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys019usage (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  model_id INT UNSIGNED NULL,
  feature VARCHAR(20) NOT NULL,
  status ENUM('ok','error','blocked') NOT NULL DEFAULT 'ok',
  tokens_in INT UNSIGNED NOT NULL DEFAULT 0,
  tokens_out INT UNSIGNED NOT NULL DEFAULT 0,
  cost DECIMAL(14,6) NOT NULL DEFAULT 0,
  duration_ms INT UNSIGNED NOT NULL DEFAULT 0,
  preview VARCHAR(300) NULL,
  error VARCHAR(300) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_user (user_id, created_at), KEY idx_created (created_at), KEY idx_model (model_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys019conversations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  model_id INT UNSIGNED NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  KEY idx_user (user_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys019messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL,
  role ENUM('user','assistant') NOT NULL,
  content MEDIUMTEXT NOT NULL,
  extra MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_conv (conversation_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys019schemas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(100) NOT NULL,
  keywords VARCHAR(500) NULL,
  fields MEDIUMTEXT NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys019docs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  source VARCHAR(20) NOT NULL DEFAULT 'upload',
  file_id BIGINT UNSIGNED NULL,
  schema_code VARCHAR(40) NULL,
  confidence DECIMAL(5,2) NOT NULL DEFAULT 0,
  model_id INT UNSIGNED NULL,
  engine VARCHAR(20) NOT NULL DEFAULT 'builtin',
  text_content MEDIUMTEXT NULL,
  result MEDIUMTEXT NULL,
  status ENUM('done','reviewed','error') NOT NULL DEFAULT 'done',
  error VARCHAR(300) NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  KEY idx_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
