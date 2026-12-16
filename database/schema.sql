-- =====================================================================
-- app5 ERP - sys001..sys005 schema (MariaDB 10.11)
-- Chay:  mysql -u root < database/schema.sql   (se tao CSDL app5)
-- Quy uoc: moi bang nghiep vu co cot audit + xoa mem (deleted_at)
-- =====================================================================
CREATE DATABASE IF NOT EXISTS app5 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE app5;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- sys001 - Language Management
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS sys001translations, sys001keys, sys001languages;

CREATE TABLE sys001languages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(10) NOT NULL,                 -- vi, en, zh-TW
  name VARCHAR(100) NOT NULL,
  native_name VARCHAR(100) NOT NULL,
  locale VARCHAR(20) NOT NULL DEFAULT '',
  date_format VARCHAR(30) NOT NULL DEFAULT 'd/m/Y',
  datetime_format VARCHAR(30) NOT NULL DEFAULT 'd/m/Y H:i',
  decimal_sep VARCHAR(2) NOT NULL DEFAULT ',',
  thousand_sep VARCHAR(2) NOT NULL DEFAULT '.',
  currency_code VARCHAR(5) NOT NULL DEFAULT 'VND',
  currency_symbol VARCHAR(10) NOT NULL DEFAULT '₫',
  currency_position ENUM('before','after') NOT NULL DEFAULT 'after',
  currency_decimals TINYINT UNSIGNED NOT NULL DEFAULT 0,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_lang_code (code)
) ENGINE=InnoDB;

CREATE TABLE sys001keys (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  key_code VARCHAR(150) NOT NULL,
  module VARCHAR(30) NOT NULL DEFAULT 'common',
  description VARCHAR(255) NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_key_code (key_code), KEY ix_key_module (module)
) ENGINE=InnoDB;

CREATE TABLE sys001translations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  key_id INT UNSIGNED NOT NULL,
  language_id INT UNSIGNED NOT NULL,
  content TEXT NOT NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_trans (key_id, language_id),
  CONSTRAINT fk_trans_key FOREIGN KEY (key_id) REFERENCES sys001keys(id),
  CONSTRAINT fk_trans_lang FOREIGN KEY (language_id) REFERENCES sys001languages(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys002 - Organization Structure (1 bang: company > branch > department > group)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS sys002nodes;
CREATE TABLE sys002nodes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  parent_id INT UNSIGNED NULL,
  node_type ENUM('company','branch','department','group') NOT NULL,
  code VARCHAR(50) NOT NULL,
  name VARCHAR(200) NOT NULL,
  path VARCHAR(500) NOT NULL DEFAULT '/',     -- /1/3/7/  (de lay toan bo con chau bang LIKE)
  level TINYINT UNSIGNED NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  note VARCHAR(500) NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_node_code (code),
  KEY ix_node_parent (parent_id), KEY ix_node_path (path(191)),
  CONSTRAINT fk_node_parent FOREIGN KEY (parent_id) REFERENCES sys002nodes(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys003 - User Management
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS sys003settings, sys003password_resets, sys003login_history, sys003sessions, sys003user_nodes, sys003users;

CREATE TABLE sys003users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(60) NOT NULL,
  employee_code VARCHAR(50) NULL,
  email VARCHAR(190) NULL,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NULL,
  language_id INT UNSIGNED NULL,
  status ENUM('active','locked') NOT NULL DEFAULT 'active',
  allow_internet TINYINT(1) NOT NULL DEFAULT 0,   -- 0: chi truy cap tu mang noi bo (LAN)
  failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL, last_login_ip VARCHAR(45) NULL,
  password_changed_at DATETIME NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_user_username (username),
  UNIQUE KEY uq_user_empcode (employee_code), UNIQUE KEY uq_user_email (email),
  CONSTRAINT fk_user_lang FOREIGN KEY (language_id) REFERENCES sys001languages(id)
) ENGINE=InnoDB;

CREATE TABLE sys003user_nodes (
  user_id INT UNSIGNED NOT NULL,
  node_id INT UNSIGNED NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, node_id),
  CONSTRAINT fk_un_user FOREIGN KEY (user_id) REFERENCES sys003users(id),
  CONSTRAINT fk_un_node FOREIGN KEY (node_id) REFERENCES sys002nodes(id)
) ENGINE=InnoDB;

CREATE TABLE sys003sessions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  session_token CHAR(64) NOT NULL,
  ip VARCHAR(45) NULL, user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL, last_activity DATETIME NOT NULL,
  expires_at DATETIME NOT NULL, revoked_at DATETIME NULL, revoked_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_sess_token (session_token), KEY ix_sess_user (user_id),
  CONSTRAINT fk_sess_user FOREIGN KEY (user_id) REFERENCES sys003users(id)
) ENGINE=InnoDB;

CREATE TABLE sys003login_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  username VARCHAR(190) NOT NULL,
  ip VARCHAR(45) NULL, user_agent VARCHAR(255) NULL,
  success TINYINT(1) NOT NULL, reason VARCHAR(100) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_lh_user (user_id), KEY ix_lh_time (created_at)
) ENGINE=InnoDB;

CREATE TABLE sys003password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL, used_at DATETIME NULL,
  ip VARCHAR(45) NULL, created_at DATETIME NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_reset_token (token_hash)
) ENGINE=InnoDB;

CREATE TABLE sys003settings (
  setting_key VARCHAR(80) NOT NULL,
  setting_value VARCHAR(500) NOT NULL DEFAULT '',
  description VARCHAR(255) NULL,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys004 - Access Control / RBAC
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS sys004user_roles, sys004role_permissions, sys004permissions, sys004roles;

CREATE TABLE sys004roles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(50) NOT NULL,
  name VARCHAR(150) NOT NULL,
  description VARCHAR(500) NULL,
  parent_id INT UNSIGNED NULL,               -- ke thua quyen cua vai tro cha
  is_super TINYINT(1) NOT NULL DEFAULT 0,    -- toan quyen, khong gioi han pham vi
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_role_code (code),
  CONSTRAINT fk_role_parent FOREIGN KEY (parent_id) REFERENCES sys004roles(id)
) ENGINE=InnoDB;

CREATE TABLE sys004permissions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  module VARCHAR(30) NOT NULL,
  function_code VARCHAR(60) NOT NULL,
  action ENUM('view','add','edit','delete','approve') NOT NULL,
  code VARCHAR(120) NOT NULL,                -- module.function.action
  name VARCHAR(200) NOT NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_perm_code (code), KEY ix_perm_mod (module, function_code)
) ENGINE=InnoDB;

CREATE TABLE sys004role_permissions (
  role_id INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES sys004roles(id),
  CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES sys004permissions(id)
) ENGINE=InnoDB;

CREATE TABLE sys004user_roles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  node_id INT UNSIGNED NULL,                 -- NULL = toan he thong; khac NULL = pham vi node
  include_children TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_ur_user (user_id), KEY ix_ur_role (role_id),
  CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES sys003users(id),
  CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES sys004roles(id),
  CONSTRAINT fk_ur_node FOREIGN KEY (node_id) REFERENCES sys002nodes(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys005 - Log Management (chi INSERT; trigger chan UPDATE/DELETE)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS sys005data_logs, sys005operation_logs;

CREATE TABLE sys005operation_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  username VARCHAR(190) NULL,
  module VARCHAR(30) NULL,
  controller VARCHAR(60) NULL,
  action VARCHAR(60) NULL,
  operation_type ENUM('login','logout','login_failed','view','create','update','delete','restore','approve','lock','unlock','reset_password','other') NOT NULL DEFAULT 'other',
  description VARCHAR(500) NULL,
  url VARCHAR(500) NULL,
  ip VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_ol_user (user_id), KEY ix_ol_time (created_at), KEY ix_ol_type (operation_type), KEY ix_ol_mod (module)
) ENGINE=InnoDB;

CREATE TABLE sys005data_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  operation_log_id BIGINT UNSIGNED NULL,
  table_name VARCHAR(80) NOT NULL,
  record_id VARCHAR(40) NOT NULL,
  action ENUM('insert','update','delete','restore') NOT NULL,
  old_data LONGTEXT NULL,                    -- JSON
  new_data LONGTEXT NULL,                    -- JSON
  changed_fields VARCHAR(500) NULL,
  user_id INT UNSIGNED NULL,
  username VARCHAR(190) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_dl_table (table_name, record_id), KEY ix_dl_user (user_id), KEY ix_dl_time (created_at)
) ENGINE=InnoDB;

DROP TRIGGER IF EXISTS trg_sys005ol_no_update;
CREATE TRIGGER trg_sys005ol_no_update BEFORE UPDATE ON sys005operation_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'sys005: log la bat bien, khong duoc sua';
DROP TRIGGER IF EXISTS trg_sys005ol_no_delete;
CREATE TRIGGER trg_sys005ol_no_delete BEFORE DELETE ON sys005operation_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'sys005: log la bat bien, khong duoc xoa';
DROP TRIGGER IF EXISTS trg_sys005dl_no_update;
CREATE TRIGGER trg_sys005dl_no_update BEFORE UPDATE ON sys005data_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'sys005: log la bat bien, khong duoc sua';
DROP TRIGGER IF EXISTS trg_sys005dl_no_delete;
CREATE TRIGGER trg_sys005dl_no_delete BEFORE DELETE ON sys005data_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'sys005: log la bat bien, khong duoc xoa';

SET FOREIGN_KEY_CHECKS = 1;
