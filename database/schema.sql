-- =====================================================================
-- app5 ERP - sys001..sys007 schema (MariaDB 10.11)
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

DROP TABLE IF EXISTS sys007history, sys007request_levels, sys007requests, sys007policy_levels, sys007policies,
  sys006history, sys006arrivals, sys006tasks, sys006instances, sys006transitions, sys006steps, sys006workflows;

-- =====================================================================
-- sys006 Workflow Management + sys007 Approval Management (MariaDB 10.11)
-- Dung chung cho: schema.sql (cai moi) va upgrade_sys006_sys007.sql (nang cap CSDL dang chay)
-- =====================================================================

-- ---------------------------------------------------------------------
-- sys006 - Workflow Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys006workflows (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(50) NOT NULL,
  name VARCHAR(200) NOT NULL,
  doc_type VARCHAR(60) NOT NULL,              -- loai chung tu ma quy trinh ap dung, vd bsn001.products
  node_id INT UNSIGNED NULL,                  -- pham vi ap dung (cong ty/chi nhanh/...); NULL = toan he thong
  description VARCHAR(500) NULL,
  version INT UNSIGNED NOT NULL DEFAULT 1,
  status ENUM('draft','active','inactive') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_wf_code (code), KEY ix_wf_doc (doc_type, status),
  CONSTRAINT fk_wf_node FOREIGN KEY (node_id) REFERENCES sys002nodes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys006steps (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  workflow_id INT UNSIGNED NOT NULL,
  code VARCHAR(50) NOT NULL,
  name VARCHAR(200) NOT NULL,
  step_type ENUM('start','task','approval','condition','parallel_split','parallel_join','end') NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  assignee_type ENUM('none','requester','user','role','node') NOT NULL DEFAULT 'none',
  assignee_id INT UNSIGNED NULL,
  policy_id INT UNSIGNED NULL,                -- buoc approval: chinh sach sys007 (NULL = tim theo doc_type)
  description VARCHAR(500) NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_step_wf (workflow_id),
  CONSTRAINT fk_step_wf FOREIGN KEY (workflow_id) REFERENCES sys006workflows(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys006transitions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  workflow_id INT UNSIGNED NOT NULL,
  from_step_id INT UNSIGNED NOT NULL,
  to_step_id INT UNSIGNED NOT NULL,
  action VARCHAR(20) NOT NULL DEFAULT 'next', -- next | approve | reject | revise (ket qua cua buoc nguon)
  label VARCHAR(100) NULL,
  condition_field VARCHAR(60) NULL,           -- khoa trong payload (vd amount); NULL = khong dieu kien
  condition_op VARCHAR(10) NULL,              -- = != > >= < <= in contains
  condition_value VARCHAR(200) NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,   -- nhanh mac dinh khi khong dieu kien nao khop
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_tr_from (from_step_id), KEY ix_tr_wf (workflow_id),
  CONSTRAINT fk_tr_wf FOREIGN KEY (workflow_id) REFERENCES sys006workflows(id),
  CONSTRAINT fk_tr_from FOREIGN KEY (from_step_id) REFERENCES sys006steps(id),
  CONSTRAINT fk_tr_to FOREIGN KEY (to_step_id) REFERENCES sys006steps(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys006instances (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workflow_id INT UNSIGNED NOT NULL,
  doc_type VARCHAR(60) NOT NULL,
  doc_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  title VARCHAR(250) NOT NULL,
  payload TEXT NULL,                          -- JSON du lieu chung tu dung cho dieu kien re nhanh
  node_id INT UNSIGNED NULL,
  status ENUM('running','completed','rejected','cancelled','revision','failed') NOT NULL DEFAULT 'running',
  reached_end TINYINT(1) NOT NULL DEFAULT 0,
  last_error VARCHAR(255) NULL,
  finished_at DATETIME NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_inst_doc (doc_type, doc_id), KEY ix_inst_status (status), KEY ix_inst_node (node_id),
  CONSTRAINT fk_inst_wf FOREIGN KEY (workflow_id) REFERENCES sys006workflows(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys006tasks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  instance_id BIGINT UNSIGNED NOT NULL,
  step_id INT UNSIGNED NOT NULL,
  kind ENUM('task','approval') NOT NULL DEFAULT 'task',
  assignee_type ENUM('none','requester','user','role','node') NOT NULL DEFAULT 'none',
  assignee_id INT UNSIGNED NULL,
  status ENUM('pending','done','cancelled') NOT NULL DEFAULT 'pending',
  result VARCHAR(20) NULL,
  comment VARCHAR(500) NULL,
  approval_request_id BIGINT UNSIGNED NULL,
  acted_by INT UNSIGNED NULL, acted_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_task_inst (instance_id, status), KEY ix_task_status (status),
  CONSTRAINT fk_task_inst FOREIGN KEY (instance_id) REFERENCES sys006instances(id),
  CONSTRAINT fk_task_step FOREIGN KEY (step_id) REFERENCES sys006steps(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys006arrivals (
  instance_id BIGINT UNSIGNED NOT NULL,
  step_id INT UNSIGNED NOT NULL,              -- buoc parallel_join dang cho
  from_step_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (instance_id, step_id, from_step_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys006history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  instance_id BIGINT UNSIGNED NOT NULL,
  step_id INT UNSIGNED NULL,
  event VARCHAR(30) NOT NULL,
  message VARCHAR(500) NULL,
  user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_wh_inst (instance_id),
  CONSTRAINT fk_wh_inst FOREIGN KEY (instance_id) REFERENCES sys006instances(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys007 - Approval Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys007policies (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(50) NOT NULL,
  name VARCHAR(200) NOT NULL,
  doc_type VARCHAR(60) NOT NULL,
  node_id INT UNSIGNED NULL,                  -- pham vi ap dung; NULL = toan he thong
  description VARCHAR(500) NULL,
  allow_self_approve TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_pol_code (code), KEY ix_pol_doc (doc_type, status),
  CONSTRAINT fk_pol_node FOREIGN KEY (node_id) REFERENCES sys002nodes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys007policy_levels (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  policy_id INT UNSIGNED NOT NULL,
  level_no INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  approver_type ENUM('user','role','node') NOT NULL,
  approver_id INT UNSIGNED NOT NULL,
  mode ENUM('any','all') NOT NULL DEFAULT 'any',   -- any: 1 nguoi duyet la du; all: tat ca ung vien
  amount_min DECIMAL(18,2) NULL,                   -- chi ap dung cap nay khi so tien >= amount_min
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_pl_pol (policy_id),
  CONSTRAINT fk_pl_pol FOREIGN KEY (policy_id) REFERENCES sys007policies(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys007requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  doc_type VARCHAR(60) NOT NULL,
  doc_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  title VARCHAR(250) NOT NULL,
  amount DECIMAL(18,2) NOT NULL DEFAULT 0,
  note TEXT NULL,
  node_id INT UNSIGNED NULL,
  policy_id INT UNSIGNED NULL,
  requester_id INT UNSIGNED NOT NULL,
  status ENUM('pending','approved','rejected','revision','cancelled') NOT NULL DEFAULT 'pending',
  round INT UNSIGNED NOT NULL DEFAULT 1,           -- tang moi lan gui lai sau khi bi yeu cau chinh sua
  current_level INT UNSIGNED NULL,
  workflow_instance_id BIGINT UNSIGNED NULL,
  workflow_task_id BIGINT UNSIGNED NULL,
  finished_at DATETIME NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_rq_doc (doc_type, doc_id), KEY ix_rq_status (status), KEY ix_rq_node (node_id), KEY ix_rq_req (requester_id),
  CONSTRAINT fk_rq_user FOREIGN KEY (requester_id) REFERENCES sys003users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys007request_levels (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id BIGINT UNSIGNED NOT NULL,
  round INT UNSIGNED NOT NULL,
  level_no INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  approver_type ENUM('user','role','node') NOT NULL,
  approver_id INT UNSIGNED NOT NULL,
  mode ENUM('any','all') NOT NULL DEFAULT 'any',
  required_count INT UNSIGNED NOT NULL DEFAULT 1,
  status ENUM('waiting','pending','approved','rejected','revision','cancelled') NOT NULL DEFAULT 'waiting',
  completed_at DATETIME NULL,
  PRIMARY KEY (id), KEY ix_rl_req (request_id, round, level_no), KEY ix_rl_status (status),
  CONSTRAINT fk_rl_req FOREIGN KEY (request_id) REFERENCES sys007requests(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys007history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id BIGINT UNSIGNED NOT NULL,
  round INT UNSIGNED NOT NULL DEFAULT 1,
  level_id BIGINT UNSIGNED NULL,
  level_no INT UNSIGNED NULL,
  action ENUM('submit','resubmit','approve','reject','revise','cancel','auto_approve') NOT NULL,
  user_id INT UNSIGNED NULL,
  comment VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_ah_req (request_id, round),
  CONSTRAINT fk_ah_req FOREIGN KEY (request_id) REFERENCES sys007requests(id)
) ENGINE=InnoDB;

DROP TABLE IF EXISTS sys009issued, sys009counters, sys009rules, sys008recipients, sys008notifications;

-- =====================================================================
-- sys008 Notification + sys009 Numbering (MariaDB 10.11)
-- Dung chung cho: schema.sql (cai moi) va upgrade_sys008_sys009.sql (nang cap CSDL dang chay)
-- =====================================================================

-- ---------------------------------------------------------------------
-- sys008 - Notification
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys008notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category ENUM('business','task','approval','result','system') NOT NULL DEFAULT 'system',
  level ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  title VARCHAR(200) NOT NULL,
  body TEXT NULL,
  msg_key VARCHAR(80) NULL,                    -- thong bao he thong: khoa dich (<key>.title / <key>.body) + tham so, hien theo ngon ngu nguoi doc
  msg_params TEXT NULL,
  link VARCHAR(300) NULL,                      -- duong dan noi bo (vd sys007/requests/view/5)
  source VARCHAR(60) NULL,                     -- module/nguon phat sinh (sys006, sys007, bsn001...)
  ref_type VARCHAR(60) NULL,
  ref_id BIGINT UNSIGNED NULL,
  audience_type ENUM('system','user','role','node','all') NOT NULL DEFAULT 'system',  -- doi tuong nhan khi gui thu cong
  audience_id INT UNSIGNED NULL,
  recipient_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,   -- created_by NULL = he thong tu gui
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_nt_cat (category), KEY ix_nt_ref (ref_type, ref_id), KEY ix_nt_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys008recipients (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  notification_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  read_at DATETIME NULL,                       -- NULL = chua doc
  hidden_at DATETIME NULL,                     -- nguoi nhan an khoi hop thu (lich su van giu)
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_rc (notification_id, user_id), KEY ix_rc_user (user_id, read_at, hidden_at),
  CONSTRAINT fk_rc_nt FOREIGN KEY (notification_id) REFERENCES sys008notifications(id),
  CONSTRAINT fk_rc_user FOREIGN KEY (user_id) REFERENCES sys003users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys009 - Numbering
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys009rules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(50) NOT NULL,
  name VARCHAR(200) NOT NULL,
  doc_type VARCHAR(60) NOT NULL,               -- loai chung tu/du lieu ma quy tac ap dung
  node_id INT UNSIGNED NULL,                   -- pham vi: cong ty/don vi (gom don vi con); NULL = toan he thong
  prefix VARCHAR(40) NOT NULL DEFAULT '',      -- ho tro {NODE} = ma don vi cua chung tu
  suffix VARCHAR(40) NOT NULL DEFAULT '',
  date_format VARCHAR(20) NOT NULL DEFAULT '', -- ghep tu YYYY YY MM DD (vd YYYYMM); rong = khong co ngay
  separator_char VARCHAR(3) NOT NULL DEFAULT '',
  seq_length TINYINT UNSIGNED NOT NULL DEFAULT 5,
  start_no BIGINT UNSIGNED NOT NULL DEFAULT 1,
  step_no INT UNSIGNED NOT NULL DEFAULT 1,
  reset_period ENUM('none','year','month','day') NOT NULL DEFAULT 'none',  -- bo dem ve start_no khi sang ky moi
  description VARCHAR(500) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_nr_code (code), KEY ix_nr_doc (doc_type, status),
  CONSTRAINT fk_nr_node FOREIGN KEY (node_id) REFERENCES sys002nodes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys009counters (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  rule_id INT UNSIGNED NOT NULL,
  period_key VARCHAR(10) NOT NULL DEFAULT '',  -- '' | 2026 | 202612 | 20261216 tuy theo reset_period
  last_no BIGINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at DATETIME NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_cn (rule_id, period_key),
  CONSTRAINT fk_cn_rule FOREIGN KEY (rule_id) REFERENCES sys009rules(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys009issued (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  rule_id INT UNSIGNED NOT NULL,
  code VARCHAR(120) NOT NULL,
  seq_no BIGINT UNSIGNED NOT NULL,
  period_key VARCHAR(10) NOT NULL DEFAULT '',
  node_id INT UNSIGNED NULL,
  doc_type VARCHAR(60) NOT NULL,
  doc_id BIGINT UNSIGNED NULL,
  note VARCHAR(250) NULL,
  issued_by INT UNSIGNED NULL,
  issued_at DATETIME NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_is_code (rule_id, code), KEY ix_is_doc (doc_type, doc_id), KEY ix_is_time (issued_at),
  CONSTRAINT fk_is_rule FOREIGN KEY (rule_id) REFERENCES sys009rules(id)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
