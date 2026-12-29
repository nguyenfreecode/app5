-- =====================================================================
-- app5 ERP - sys_lang..sys_approval schema (MariaDB 10.11)
-- Chay:  mysql -u root < database/schema.sql   (se tao CSDL app5)
-- Quy uoc: moi bang nghiep vu co cot audit + xoa mem (deleted_at)
-- =====================================================================
CREATE DATABASE IF NOT EXISTS app5 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE app5;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- sys_lang - Language Management
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS sys_lang_translations, sys_lang_keys, sys_lang_languages;

CREATE TABLE sys_lang_languages (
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

CREATE TABLE sys_lang_keys (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  key_code VARCHAR(150) NOT NULL,
  module VARCHAR(30) NOT NULL DEFAULT 'common',
  description VARCHAR(255) NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_key_code (key_code), KEY ix_key_module (module)
) ENGINE=InnoDB;

CREATE TABLE sys_lang_translations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  key_id INT UNSIGNED NOT NULL,
  language_id INT UNSIGNED NOT NULL,
  content TEXT NOT NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_trans (key_id, language_id),
  CONSTRAINT fk_trans_key FOREIGN KEY (key_id) REFERENCES sys_lang_keys(id),
  CONSTRAINT fk_trans_lang FOREIGN KEY (language_id) REFERENCES sys_lang_languages(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys_org - Organization Structure (1 bang: company > branch > department > group)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS sys_org_nodes;
CREATE TABLE sys_org_nodes (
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
  CONSTRAINT fk_node_parent FOREIGN KEY (parent_id) REFERENCES sys_org_nodes(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys_user - User Management
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS sys_user_recovery_codes, sys_user_settings, sys_user_password_resets, sys_user_login_history, sys_user_sessions, sys_user_nodes, sys_user_users;

CREATE TABLE sys_user_users (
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
  totp_secret_enc VARCHAR(255) NULL,
  totp_enabled_at DATETIME NULL,
  totp_last_step BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_user_username (username),
  UNIQUE KEY uq_user_empcode (employee_code), UNIQUE KEY uq_user_email (email),
  CONSTRAINT fk_user_lang FOREIGN KEY (language_id) REFERENCES sys_lang_languages(id)
) ENGINE=InnoDB;

CREATE TABLE sys_user_nodes (
  user_id INT UNSIGNED NOT NULL,
  node_id INT UNSIGNED NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, node_id),
  CONSTRAINT fk_un_user FOREIGN KEY (user_id) REFERENCES sys_user_users(id),
  CONSTRAINT fk_un_node FOREIGN KEY (node_id) REFERENCES sys_org_nodes(id)
) ENGINE=InnoDB;

CREATE TABLE sys_user_sessions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  session_token CHAR(64) NOT NULL,
  ip VARCHAR(45) NULL, user_agent VARCHAR(255) NULL,
  created_at DATETIME NOT NULL, last_activity DATETIME NOT NULL,
  expires_at DATETIME NOT NULL, revoked_at DATETIME NULL, revoked_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_sess_token (session_token), KEY ix_sess_user (user_id),
  CONSTRAINT fk_sess_user FOREIGN KEY (user_id) REFERENCES sys_user_users(id)
) ENGINE=InnoDB;

CREATE TABLE sys_user_login_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  username VARCHAR(190) NOT NULL,
  ip VARCHAR(45) NULL, user_agent VARCHAR(255) NULL,
  success TINYINT(1) NOT NULL, reason VARCHAR(100) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_lh_user (user_id), KEY ix_lh_time (created_at)
) ENGINE=InnoDB;

CREATE TABLE sys_user_recovery_codes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  code_hash CHAR(64) NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_rc_user (user_id, code_hash),
  CONSTRAINT fk_recovery_user FOREIGN KEY (user_id) REFERENCES sys_user_users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE sys_user_password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL, used_at DATETIME NULL,
  ip VARCHAR(45) NULL, created_at DATETIME NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_reset_token (token_hash)
) ENGINE=InnoDB;

CREATE TABLE sys_user_settings (
  setting_key VARCHAR(80) NOT NULL,
  setting_value VARCHAR(500) NOT NULL DEFAULT '',
  description VARCHAR(255) NULL,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys_acl - Access Control / RBAC
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS sys_acl_user_roles, sys_acl_role_permissions, sys_acl_permissions, sys_acl_roles;

CREATE TABLE sys_acl_roles (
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
  CONSTRAINT fk_role_parent FOREIGN KEY (parent_id) REFERENCES sys_acl_roles(id)
) ENGINE=InnoDB;

CREATE TABLE sys_acl_permissions (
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

CREATE TABLE sys_acl_role_permissions (
  role_id INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES sys_acl_roles(id),
  CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES sys_acl_permissions(id)
) ENGINE=InnoDB;

CREATE TABLE sys_acl_user_roles (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  node_id INT UNSIGNED NULL,                 -- NULL = toan he thong; khac NULL = pham vi node
  include_children TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_ur_user (user_id), KEY ix_ur_role (role_id),
  CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES sys_user_users(id),
  CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES sys_acl_roles(id),
  CONSTRAINT fk_ur_node FOREIGN KEY (node_id) REFERENCES sys_org_nodes(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys_log - Log Management (chi INSERT; trigger chan UPDATE/DELETE)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS sys_log_data_logs, sys_log_operation_logs;

CREATE TABLE sys_log_operation_logs (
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

CREATE TABLE sys_log_data_logs (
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

DROP TRIGGER IF EXISTS trg_sys_log_operation_no_update;
CREATE TRIGGER trg_sys_log_operation_no_update BEFORE UPDATE ON sys_log_operation_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'sys_log: log la bat bien, khong duoc sua';
DROP TRIGGER IF EXISTS trg_sys_log_operation_no_delete;
CREATE TRIGGER trg_sys_log_operation_no_delete BEFORE DELETE ON sys_log_operation_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'sys_log: log la bat bien, khong duoc xoa';
DROP TRIGGER IF EXISTS trg_sys_log_data_no_update;
CREATE TRIGGER trg_sys_log_data_no_update BEFORE UPDATE ON sys_log_data_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'sys_log: log la bat bien, khong duoc sua';
DROP TRIGGER IF EXISTS trg_sys_log_data_no_delete;
CREATE TRIGGER trg_sys_log_data_no_delete BEFORE DELETE ON sys_log_data_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'sys_log: log la bat bien, khong duoc xoa';

DROP TABLE IF EXISTS sys_approval_history, sys_approval_request_levels, sys_approval_requests, sys_approval_policy_levels, sys_approval_policies,
  sys_workflow_history, sys_workflow_arrivals, sys_workflow_tasks, sys_workflow_instances, sys_workflow_transitions, sys_workflow_steps, sys_workflow_workflows;

-- =====================================================================
-- sys_workflow Workflow Management + sys_approval Approval Management (MariaDB 10.11)
-- Dung chung cho: schema.sql (cai moi) va upgrade_sys006_sys007.sql (nang cap CSDL dang chay)
-- =====================================================================

-- ---------------------------------------------------------------------
-- sys_workflow - Workflow Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys_workflow_workflows (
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
  CONSTRAINT fk_wf_node FOREIGN KEY (node_id) REFERENCES sys_org_nodes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_workflow_steps (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  workflow_id INT UNSIGNED NOT NULL,
  code VARCHAR(50) NOT NULL,
  name VARCHAR(200) NOT NULL,
  step_type ENUM('start','task','approval','condition','parallel_split','parallel_join','end') NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  assignee_type ENUM('none','requester','user','role','node') NOT NULL DEFAULT 'none',
  assignee_id INT UNSIGNED NULL,
  policy_id INT UNSIGNED NULL,                -- buoc approval: chinh sach sys_approval (NULL = tim theo doc_type)
  description VARCHAR(500) NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_step_wf (workflow_id),
  CONSTRAINT fk_step_wf FOREIGN KEY (workflow_id) REFERENCES sys_workflow_workflows(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_workflow_transitions (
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
  CONSTRAINT fk_tr_wf FOREIGN KEY (workflow_id) REFERENCES sys_workflow_workflows(id),
  CONSTRAINT fk_tr_from FOREIGN KEY (from_step_id) REFERENCES sys_workflow_steps(id),
  CONSTRAINT fk_tr_to FOREIGN KEY (to_step_id) REFERENCES sys_workflow_steps(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_workflow_instances (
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
  CONSTRAINT fk_inst_wf FOREIGN KEY (workflow_id) REFERENCES sys_workflow_workflows(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_workflow_tasks (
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
  CONSTRAINT fk_task_inst FOREIGN KEY (instance_id) REFERENCES sys_workflow_instances(id),
  CONSTRAINT fk_task_step FOREIGN KEY (step_id) REFERENCES sys_workflow_steps(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_workflow_arrivals (
  instance_id BIGINT UNSIGNED NOT NULL,
  step_id INT UNSIGNED NOT NULL,              -- buoc parallel_join dang cho
  from_step_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (instance_id, step_id, from_step_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_workflow_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  instance_id BIGINT UNSIGNED NOT NULL,
  step_id INT UNSIGNED NULL,
  event VARCHAR(30) NOT NULL,
  message VARCHAR(500) NULL,
  user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_wh_inst (instance_id),
  CONSTRAINT fk_wh_inst FOREIGN KEY (instance_id) REFERENCES sys_workflow_instances(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys_approval - Approval Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys_approval_policies (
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
  CONSTRAINT fk_pol_node FOREIGN KEY (node_id) REFERENCES sys_org_nodes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_approval_policy_levels (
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
  CONSTRAINT fk_pl_pol FOREIGN KEY (policy_id) REFERENCES sys_approval_policies(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_approval_requests (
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
  CONSTRAINT fk_rq_user FOREIGN KEY (requester_id) REFERENCES sys_user_users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_approval_request_levels (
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
  CONSTRAINT fk_rl_req FOREIGN KEY (request_id) REFERENCES sys_approval_requests(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_approval_history (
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
  CONSTRAINT fk_ah_req FOREIGN KEY (request_id) REFERENCES sys_approval_requests(id)
) ENGINE=InnoDB;

DROP TABLE IF EXISTS sys_sequence_issued, sys_sequence_counters, sys_sequence_rules, com_notification_recipients, com_notification_notifications;

-- =====================================================================
-- com_notification Notification + sys_sequence Numbering (MariaDB 10.11)
-- Dung chung cho: schema.sql (cai moi) va upgrade_sys008_sys009.sql (nang cap CSDL dang chay)
-- =====================================================================

-- ---------------------------------------------------------------------
-- com_notification - Notification
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS com_notification_notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category ENUM('business','task','approval','result','system') NOT NULL DEFAULT 'system',
  level ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
  title VARCHAR(200) NOT NULL,
  body TEXT NULL,
  msg_key VARCHAR(80) NULL,                    -- thong bao he thong: khoa dich (<key>.title / <key>.body) + tham so, hien theo ngon ngu nguoi doc
  msg_params TEXT NULL,
  link VARCHAR(300) NULL,                      -- duong dan noi bo (vd sys_approval/requests/view/5)
  source VARCHAR(60) NULL,                     -- module/nguon phat sinh (sys_workflow, sys_approval, bsn001...)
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

CREATE TABLE IF NOT EXISTS com_notification_recipients (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  notification_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  read_at DATETIME NULL,                       -- NULL = chua doc
  hidden_at DATETIME NULL,                     -- nguoi nhan an khoi hop thu (lich su van giu)
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_rc (notification_id, user_id), KEY ix_rc_user (user_id, read_at, hidden_at),
  CONSTRAINT fk_rc_nt FOREIGN KEY (notification_id) REFERENCES com_notification_notifications(id),
  CONSTRAINT fk_rc_user FOREIGN KEY (user_id) REFERENCES sys_user_users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys_sequence - Numbering
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys_sequence_rules (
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
  CONSTRAINT fk_nr_node FOREIGN KEY (node_id) REFERENCES sys_org_nodes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_sequence_counters (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  rule_id INT UNSIGNED NOT NULL,
  period_key VARCHAR(10) NOT NULL DEFAULT '',  -- '' | 2026 | 202612 | 20261216 tuy theo reset_period
  last_no BIGINT UNSIGNED NOT NULL DEFAULT 0,
  updated_at DATETIME NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_cn (rule_id, period_key),
  CONSTRAINT fk_cn_rule FOREIGN KEY (rule_id) REFERENCES sys_sequence_rules(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_sequence_issued (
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
  CONSTRAINT fk_is_rule FOREIGN KEY (rule_id) REFERENCES sys_sequence_rules(id)
) ENGINE=InnoDB;

DROP TABLE IF EXISTS bsn001products, bsn001node_settings, bsn001settings;
DROP TABLE IF EXISTS sys_maintenance_logs, sys_maintenance_windows, sys_maintenance_settings, sys_security_password_history, sys_security_events, sys_security_ip_rules, sys_security_settings, com_customfield_values, com_customfield_fields, sys_scheduler_runs, sys_scheduler_tasks, sys_scheduler_settings, sys_api_logs, sys_api_tokens, sys_api_keys, sys_api_apis, sys_api_settings, sys_integration_inbox, sys_integration_runs, sys_integration_jobs, sys_integration_connections, sys_integration_settings;
DROP TABLE IF EXISTS com_ai_docs, com_ai_schemas, com_ai_messages, com_ai_conversations, com_ai_usage, com_ai_quotas, com_ai_model_roles, com_ai_models, com_ai_settings;
DROP TABLE IF EXISTS com_report_runs, com_report_access, com_report_templates, com_report_settings, sys_cache_logs, sys_cache_rules, sys_cache_stats, sys_cache_namespaces, sys_cache_settings;
DROP TABLE IF EXISTS com_search_logs, com_search_saved, com_search_index, com_search_sources, com_search_settings, sys_monitor_incidents, sys_monitor_checks, sys_monitor_slow, sys_monitor_perf, sys_monitor_metrics, sys_monitor_settings;
DROP TABLE IF EXISTS sys_backup_restores, sys_backup_backups, sys_backup_schedules, sys_email_settings, sys_email_attempts, sys_email_messages, sys_email_batches, sys_email_template_langs, sys_email_templates, sys_email_accounts;
DROP TABLE IF EXISTS com_importexport_job_rows, com_importexport_jobs, com_document_history, com_document_acl, com_document_versions, com_document_documents, com_document_categories, com_file_access_logs, com_file_acl, com_file_files, com_file_types;

-- =====================================================================
-- com_file File + com_document Document + com_importexport Import/Export (MariaDB 10.11)
-- Dung chung cho schema.sql (cai moi) va upgrade_sys010_sys012.sql (nang cap)
-- =====================================================================

-- ---------------------------------------------------------------------
-- com_file - File Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS com_file_types (          -- loai tap tin: dinh dang + dung luong toi da
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(100) NOT NULL,
  extensions VARCHAR(255) NOT NULL,               -- danh sach duoi file, cach nhau dau phay: jpg,png
  max_size_kb INT UNSIGNED NOT NULL DEFAULT 10240,
  description VARCHAR(300) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_ft_code (code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS com_file_files (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  type_id INT UNSIGNED NULL,
  original_name VARCHAR(255) NOT NULL,
  ext VARCHAR(20) NOT NULL DEFAULT '',
  mime VARCHAR(120) NOT NULL DEFAULT 'application/octet-stream',
  size BIGINT UNSIGNED NOT NULL DEFAULT 0,
  sha256 CHAR(64) NOT NULL,
  stored_path VARCHAR(120) NOT NULL,              -- tuong doi so voi storage/files, ten ngau nhien, khong co duoi
  title VARCHAR(200) NULL,
  description VARCHAR(500) NULL,
  node_id INT UNSIGNED NULL,                      -- cong ty/don vi so huu (pham vi)
  owner_id INT UNSIGNED NULL,
  visibility ENUM('private','node','all') NOT NULL DEFAULT 'private',
  ref_type VARCHAR(60) NULL,                      -- tap tin dinh kem cua mot ban ghi nghiep vu
  ref_id BIGINT UNSIGNED NULL,
  download_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_f_ref (ref_type, ref_id), KEY ix_f_owner (owner_id), KEY ix_f_node (node_id), KEY ix_f_hash (sha256),
  CONSTRAINT fk_f_type FOREIGN KEY (type_id) REFERENCES com_file_types(id),
  CONSTRAINT fk_f_node FOREIGN KEY (node_id) REFERENCES sys_org_nodes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS com_file_acl (            -- chia se tap tin cho nguoi dung / vai tro / don vi
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  file_id BIGINT UNSIGNED NOT NULL,
  subject_type ENUM('user','role','node') NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  level ENUM('view','download','manage') NOT NULL DEFAULT 'download',
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_facl (file_id, subject_type, subject_id),
  CONSTRAINT fk_facl_file FOREIGN KEY (file_id) REFERENCES com_file_files(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS com_file_access_logs (    -- nhat ky truy cap tap tin (khong sua/xoa)
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  file_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  action ENUM('upload','view','download','delete','restore','share') NOT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_fal_file (file_id, created_at),
  CONSTRAINT fk_fal_file FOREIGN KEY (file_id) REFERENCES com_file_files(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- com_document - Document Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS com_document_categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  parent_id INT UNSIGNED NULL,
  code VARCHAR(50) NOT NULL,
  name VARCHAR(200) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  description VARCHAR(500) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_dc_code (code), KEY ix_dc_parent (parent_id),
  CONSTRAINT fk_dc_parent FOREIGN KEY (parent_id) REFERENCES com_document_categories(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS com_document_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  doc_no VARCHAR(80) NULL,                        -- ma tai lieu (cap tu dong boi sys_sequence neu co quy tac com_document.documents)
  title VARCHAR(250) NOT NULL,
  category_id INT UNSIGNED NULL,
  node_id INT UNSIGNED NOT NULL,                  -- cong ty/don vi so huu
  description TEXT NULL,
  tags VARCHAR(255) NULL,
  confidentiality ENUM('public','internal','confidential') NOT NULL DEFAULT 'internal',
  status ENUM('draft','in_review','approved','archived') NOT NULL DEFAULT 'draft',
  current_version_id BIGINT UNSIGNED NULL,
  version_count INT UNSIGNED NOT NULL DEFAULT 0,
  owner_id INT UNSIGNED NULL,
  effective_date DATE NULL, expiry_date DATE NULL,
  submitted_at DATETIME NULL, reviewed_by INT UNSIGNED NULL, reviewed_at DATETIME NULL, review_comment VARCHAR(500) NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_doc_no (doc_no), KEY ix_doc_cat (category_id), KEY ix_doc_node (node_id), KEY ix_doc_status (status),
  FULLTEXT KEY ft_doc (title, description, tags),
  CONSTRAINT fk_doc_cat FOREIGN KEY (category_id) REFERENCES com_document_categories(id),
  CONSTRAINT fk_doc_node FOREIGN KEY (node_id) REFERENCES sys_org_nodes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS com_document_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id BIGINT UNSIGNED NOT NULL,
  version_no INT UNSIGNED NOT NULL,
  title VARCHAR(250) NOT NULL,                    -- tieu de tai thoi diem phien ban
  body MEDIUMTEXT NULL,                           -- noi dung van ban (tai lieu soan truc tiep)
  file_id BIGINT UNSIGNED NULL,                   -- tep dinh kem phien ban (com_file)
  change_note VARCHAR(500) NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_ver (document_id, version_no),
  CONSTRAINT fk_ver_doc FOREIGN KEY (document_id) REFERENCES com_document_documents(id),
  CONSTRAINT fk_ver_file FOREIGN KEY (file_id) REFERENCES com_file_files(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS com_document_acl (            -- chia se: quyen rieng tren tung tai lieu
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id BIGINT UNSIGNED NOT NULL,
  subject_type ENUM('user','role','node') NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  can_edit TINYINT(1) NOT NULL DEFAULT 0,
  can_share TINYINT(1) NOT NULL DEFAULT 0,
  can_approve TINYINT(1) NOT NULL DEFAULT 0,      -- xem luon duoc phep
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_dacl (document_id, subject_type, subject_id),
  CONSTRAINT fk_dacl_doc FOREIGN KEY (document_id) REFERENCES com_document_documents(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS com_document_history (        -- lich su chinh sua / thao tac (khong sua/xoa)
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id BIGINT UNSIGNED NOT NULL,
  version_id BIGINT UNSIGNED NULL,
  action VARCHAR(30) NOT NULL,                    -- create|edit|version|restore_version|submit|approve|reject|reopen|archive|share|unshare|download
  user_id INT UNSIGNED NULL,
  comment VARCHAR(500) NULL,
  changes TEXT NULL,                              -- JSON {truong:[cu,moi]}
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_dh_doc (document_id, id),
  CONSTRAINT fk_dh_doc FOREIGN KEY (document_id) REFERENCES com_document_documents(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- com_importexport - Import / Export Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS com_importexport_jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kind ENUM('import','export') NOT NULL,
  entity VARCHAR(60) NOT NULL,                    -- khoa trong app/config/entities.php
  format VARCHAR(10) NOT NULL,                    -- csv | xlsx | json | tsv | pdf
  mode ENUM('insert','update','upsert') NULL,
  on_error ENUM('skip','abort') NOT NULL DEFAULT 'abort',
  status ENUM('uploaded','validated','running','completed','failed','cancelled') NOT NULL DEFAULT 'uploaded',
  source_file_id BIGINT UNSIGNED NULL,
  result_file_id BIGINT UNSIGNED NULL,
  total_rows INT UNSIGNED NOT NULL DEFAULT 0,
  valid_rows INT UNSIGNED NOT NULL DEFAULT 0,
  error_rows INT UNSIGNED NOT NULL DEFAULT 0,
  inserted_rows INT UNSIGNED NOT NULL DEFAULT 0,
  updated_rows INT UNSIGNED NOT NULL DEFAULT 0,
  skipped_rows INT UNSIGNED NOT NULL DEFAULT 0,
  options TEXT NULL,                              -- JSON: cot xuat, bo loc, ...
  message VARCHAR(500) NULL,
  started_at DATETIME NULL, finished_at DATETIME NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_job_kind (kind, entity, status), KEY ix_job_user (created_by),
  CONSTRAINT fk_job_src FOREIGN KEY (source_file_id) REFERENCES com_file_files(id),
  CONSTRAINT fk_job_res FOREIGN KEY (result_file_id) REFERENCES com_file_files(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS com_importexport_job_rows (       -- ket qua tung dong (loi + mau dong hop le)
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id BIGINT UNSIGNED NOT NULL,
  row_no INT UNSIGNED NOT NULL,
  status ENUM('ok','error','skipped') NOT NULL,
  action ENUM('insert','update','none') NOT NULL DEFAULT 'none',
  message VARCHAR(500) NULL,
  data TEXT NULL,
  PRIMARY KEY (id), KEY ix_jr_job (job_id, status, row_no),
  CONSTRAINT fk_jr_job FOREIGN KEY (job_id) REFERENCES com_importexport_jobs(id)
) ENGINE=InnoDB;

-- =====================================================================
-- sys_email Email + sys_backup Backup & Recovery (MariaDB 10.11)
-- Dung chung cho schema.sql (cai moi) va upgrade_sys013_sys014.sql (nang cap)
-- =====================================================================

-- ---------------------------------------------------------------------
-- sys_email - Email Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys_email_accounts (       -- tai khoan gui mail (SMTP hoac chi ghi nhat ky)
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(100) NOT NULL,
  driver ENUM('smtp','log') NOT NULL DEFAULT 'smtp',   -- log: khong gui that, ghi vao storage/logs/mail.log
  host VARCHAR(190) NULL,
  port SMALLINT UNSIGNED NOT NULL DEFAULT 25,
  encryption ENUM('none','ssl','tls') NOT NULL DEFAULT 'none',   -- ssl: SMTPS (465); tls: STARTTLS (587)
  username VARCHAR(190) NULL,
  password_enc VARCHAR(600) NULL,                  -- mat khau da ma hoa (khong bao gio hien thi lai)
  from_email VARCHAR(190) NOT NULL,
  from_name VARCHAR(150) NULL,
  reply_to VARCHAR(190) NULL,
  timeout_sec TINYINT UNSIGNED NOT NULL DEFAULT 15,
  daily_limit INT UNSIGNED NOT NULL DEFAULT 0,     -- 0 = khong gioi han
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  last_test_at DATETIME NULL, last_test_ok TINYINT(1) NULL, last_test_message VARCHAR(500) NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_mac_code (code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_email_templates (      -- mau email theo nghiep vu
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(60) NOT NULL,
  name VARCHAR(150) NOT NULL,
  event VARCHAR(80) NULL,                          -- khoa thong bao (vd nt.approval_request) tu dong dung mau nay; '*' = mac dinh cho moi thong bao
  description VARCHAR(300) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_mtp_code (code), KEY ix_mtp_event (event, status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_email_template_langs ( -- noi dung mau theo ngon ngu (vi/en/zh-TW)
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  template_id INT UNSIGNED NOT NULL,
  lang_code VARCHAR(10) NOT NULL,
  subject VARCHAR(300) NOT NULL,
  body_html MEDIUMTEXT NOT NULL,
  body_text MEDIUMTEXT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_mtl (template_id, lang_code),
  CONSTRAINT fk_mtl_tpl FOREIGN KEY (template_id) REFERENCES sys_email_templates(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_email_batches (        -- dot gui hang loat
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(200) NOT NULL,
  template_id INT UNSIGNED NOT NULL,
  account_id INT UNSIGNED NULL,
  audience VARCHAR(500) NULL,                      -- mo ta doi tuong nhan
  variables TEXT NULL,                             -- JSON bien dung chung
  total_count INT UNSIGNED NOT NULL DEFAULT 0,
  scheduled_at DATETIME NULL,
  status ENUM('queued','completed','cancelled') NOT NULL DEFAULT 'queued',
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_mb_tpl FOREIGN KEY (template_id) REFERENCES sys_email_templates(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_email_messages (       -- hang doi + lich su gui
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_id INT UNSIGNED NULL,
  template_id INT UNSIGNED NULL,
  account_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,                       -- nguoi nhan neu la tai khoan trong he thong
  to_email VARCHAR(190) NOT NULL,
  to_name VARCHAR(150) NULL,
  cc VARCHAR(500) NULL, bcc VARCHAR(500) NULL,
  subject VARCHAR(300) NOT NULL,
  body_html MEDIUMTEXT NULL,
  body_text MEDIUMTEXT NULL,
  lang_code VARCHAR(10) NULL,
  status ENUM('queued','sending','sent','failed','cancelled') NOT NULL DEFAULT 'queued',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 3,
  next_attempt_at DATETIME NULL,
  sent_at DATETIME NULL,
  last_error VARCHAR(500) NULL,
  source VARCHAR(30) NOT NULL DEFAULT 'manual',    -- system | notification | workflow | approval | manual | bulk | test
  ref_type VARCHAR(60) NULL, ref_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_msg_queue (status, next_attempt_at), KEY ix_msg_batch (batch_id), KEY ix_msg_user (user_id), KEY ix_msg_created (created_at),
  CONSTRAINT fk_msg_batch FOREIGN KEY (batch_id) REFERENCES sys_email_batches(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_email_attempts (       -- tung lan thu gui
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  message_id INT UNSIGNED NOT NULL,
  attempt_no TINYINT UNSIGNED NOT NULL,
  account_id INT UNSIGNED NULL,
  ok TINYINT(1) NOT NULL DEFAULT 0,
  response VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_att_msg (message_id),
  CONSTRAINT fk_att_msg FOREIGN KEY (message_id) REFERENCES sys_email_messages(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_email_settings (       -- cau hinh chung cua email
  setting_key VARCHAR(60) NOT NULL,
  setting_value VARCHAR(500) NOT NULL,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys_backup - Backup & Recovery
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys_backup_schedules (      -- lich sao luu tu dong
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  backup_type ENUM('db','files','full') NOT NULL DEFAULT 'full',
  frequency ENUM('interval','daily','weekly','monthly') NOT NULL DEFAULT 'daily',
  interval_minutes INT UNSIGNED NULL,
  run_time CHAR(5) NOT NULL DEFAULT '02:00',       -- HH:MM
  weekday TINYINT UNSIGNED NULL,                   -- 1=Thu 2 ... 7=Chu nhat
  month_day TINYINT UNSIGNED NULL,
  keep_last SMALLINT UNSIGNED NOT NULL DEFAULT 7,  -- giu N ban gan nhat cua lich nay (0 = khong tu xoa)
  verify_after TINYINT(1) NOT NULL DEFAULT 1,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  last_run_at DATETIME NULL, last_status VARCHAR(20) NULL, last_message VARCHAR(300) NULL,
  next_run_at DATETIME NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_bks_next (enabled, next_run_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_backup_backups (        -- ban sao luu
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  backup_type ENUM('db','files','full') NOT NULL,
  trigger_type ENUM('manual','schedule','pre_restore','uploaded') NOT NULL DEFAULT 'manual',
  schedule_id INT UNSIGNED NULL,
  status ENUM('running','completed','failed') NOT NULL DEFAULT 'running',
  file_name VARCHAR(200) NULL,                     -- trong storage/backups
  size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  sha256 CHAR(64) NULL,
  table_count INT UNSIGNED NULL, row_count BIGINT UNSIGNED NULL, file_count INT UNSIGNED NULL,
  note VARCHAR(300) NULL,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,         -- khong bi tu dong xoa theo so ban giu
  verify_status ENUM('unverified','ok','failed') NOT NULL DEFAULT 'unverified',
  verify_message VARCHAR(500) NULL, verified_at DATETIME NULL, verify_deep TINYINT(1) NOT NULL DEFAULT 0,
  message VARCHAR(500) NULL,
  started_at DATETIME NULL, finished_at DATETIME NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_bk_sched (schedule_id), KEY ix_bk_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys_backup_restores (       -- lich su phuc hoi
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  backup_id INT UNSIGNED NOT NULL,
  scope ENUM('db','files','both') NOT NULL,
  status ENUM('running','completed','failed','rolled_back') NOT NULL DEFAULT 'running',
  safety_backup_id INT UNSIGNED NULL,              -- ban sao luu an toan tao truoc khi phuc hoi
  message VARCHAR(500) NULL,
  started_at DATETIME NULL, finished_at DATETIME NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  PRIMARY KEY (id), KEY ix_rs_backup (backup_id)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- sys_monitor Giam sat he thong + com_search Tim kiem (MariaDB 10.11)
-- Dung chung cho schema.sql (cai moi) va upgrade_sys015_sys016.sql (nang cap)

CREATE TABLE IF NOT EXISTS sys_monitor_settings (
  setting_key   VARCHAR(60) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(500) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys_monitor_metrics (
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

CREATE TABLE IF NOT EXISTS sys_monitor_perf (
  bucket     DATETIME NOT NULL,
  module     VARCHAR(20) NOT NULL,
  requests   INT NOT NULL DEFAULT 0,
  total_ms   BIGINT NOT NULL DEFAULT 0,
  max_ms     INT NOT NULL DEFAULT 0,
  errors     INT NOT NULL DEFAULT 0,
  total_mem  BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (bucket, module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys_monitor_slow (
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

CREATE TABLE IF NOT EXISTS sys_monitor_checks (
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

CREATE TABLE IF NOT EXISTS sys_monitor_incidents (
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

CREATE TABLE IF NOT EXISTS com_search_settings (
  setting_key   VARCHAR(60) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(500) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_search_sources (
  entity          VARCHAR(30) NOT NULL PRIMARY KEY,
  enabled         TINYINT(1) NOT NULL DEFAULT 1,
  doc_count       INT UNSIGNED NOT NULL DEFAULT 0,
  last_indexed_at DATETIME NULL,
  last_full_at    DATETIME NULL,
  last_ms         INT NULL,
  last_error      VARCHAR(300) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_search_index (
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

CREATE TABLE IF NOT EXISTS com_search_saved (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id      BIGINT UNSIGNED NOT NULL,
  name         VARCHAR(150) NOT NULL,
  query_string VARCHAR(1000) NOT NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_search_logs (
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

-- sys_cache Cache / com_report Report
CREATE TABLE IF NOT EXISTS sys_cache_settings (
  setting_key VARCHAR(50) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys_cache_namespaces (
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

CREATE TABLE IF NOT EXISTS sys_cache_stats (
  bucket DATETIME NOT NULL,
  ns VARCHAR(40) NOT NULL,
  hits BIGINT UNSIGNED NOT NULL DEFAULT 0,
  misses BIGINT UNSIGNED NOT NULL DEFAULT 0,
  writes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  forgets BIGINT UNSIGNED NOT NULL DEFAULT 0,
  saved_ms BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (bucket, ns)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys_cache_rules (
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

CREATE TABLE IF NOT EXISTS sys_cache_logs (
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

CREATE TABLE IF NOT EXISTS com_report_settings (
  setting_key VARCHAR(50) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_report_templates (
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

CREATE TABLE IF NOT EXISTS com_report_access (
  template_id INT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (template_id, role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_report_runs (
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

-- com_ai AI
CREATE TABLE IF NOT EXISTS com_ai_settings (
  setting_key VARCHAR(50) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_ai_models (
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

CREATE TABLE IF NOT EXISTS com_ai_model_roles (
  model_id INT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (model_id, role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_ai_quotas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  role_id INT UNSIGNED NULL,
  max_requests_day INT UNSIGNED NOT NULL DEFAULT 0,
  max_tokens_month BIGINT UNSIGNED NOT NULL DEFAULT 0,
  max_cost_month DECIMAL(12,2) NOT NULL DEFAULT 0,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  KEY idx_role (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_ai_usage (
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

CREATE TABLE IF NOT EXISTS com_ai_conversations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  model_id INT UNSIGNED NULL,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL,
  KEY idx_user (user_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_ai_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL,
  role ENUM('user','assistant') NOT NULL,
  content MEDIUMTEXT NOT NULL,
  extra MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_conv (conversation_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_ai_schemas (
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

CREATE TABLE IF NOT EXISTS com_ai_docs (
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

-- sys_integration - sys_maintenance
-- sys_integration Integration
CREATE TABLE IF NOT EXISTS sys_integration_settings (setting_key VARCHAR(60) NOT NULL PRIMARY KEY, setting_value VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys_integration_connections (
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
CREATE TABLE IF NOT EXISTS sys_integration_jobs (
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
CREATE TABLE IF NOT EXISTS sys_integration_runs (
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
CREATE TABLE IF NOT EXISTS sys_integration_inbox (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  job_id INT UNSIGNED NOT NULL, run_id BIGINT UNSIGNED NULL,
  ext_id VARCHAR(100) NOT NULL, payload MEDIUMTEXT NOT NULL,
  status ENUM('new','processed','ignored') NOT NULL DEFAULT 'new',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  UNIQUE KEY uq_ext (job_id, ext_id), KEY idx_status (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- sys_api API
CREATE TABLE IF NOT EXISTS sys_api_settings (setting_key VARCHAR(60) NOT NULL PRIMARY KEY, setting_value VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys_api_apis (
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
CREATE TABLE IF NOT EXISTS sys_api_keys (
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
CREATE TABLE IF NOT EXISTS sys_api_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  key_id INT UNSIGNED NOT NULL, token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL, revoked_at DATETIME NULL,
  UNIQUE KEY uq_hash (token_hash), KEY idx_key (key_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys_api_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  key_id INT UNSIGNED NULL, api_id INT UNSIGNED NULL,
  method VARCHAR(8) NOT NULL, path VARCHAR(200) NOT NULL, status SMALLINT UNSIGNED NOT NULL,
  ms INT UNSIGNED NOT NULL DEFAULT 0, bytes INT UNSIGNED NOT NULL DEFAULT 0, ip VARCHAR(45) NULL, error VARCHAR(200) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_key (key_id, created_at), KEY idx_api (api_id, created_at), KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- sys_scheduler Scheduler
CREATE TABLE IF NOT EXISTS sys_scheduler_settings (setting_key VARCHAR(60) NOT NULL PRIMARY KEY, setting_value VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys_scheduler_tasks (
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
CREATE TABLE IF NOT EXISTS sys_scheduler_runs (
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
-- com_customfield Custom fields
CREATE TABLE IF NOT EXISTS com_customfield_fields (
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
CREATE TABLE IF NOT EXISTS com_customfield_values (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  field_id INT UNSIGNED NOT NULL, record_id BIGINT UNSIGNED NOT NULL, field_value TEXT NULL,
  updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  UNIQUE KEY uq_val (field_id, record_id), KEY idx_rec (record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- sys_security Security
CREATE TABLE IF NOT EXISTS sys_security_settings (setting_key VARCHAR(60) NOT NULL PRIMARY KEY, setting_value VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys_security_ip_rules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  rule_type ENUM('allow','deny') NOT NULL DEFAULT 'deny', cidr VARCHAR(50) NOT NULL, note VARCHAR(200) NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NULL, created_by BIGINT UNSIGNED NULL, updated_at DATETIME NULL, updated_by BIGINT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by BIGINT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys_security_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(30) NOT NULL, severity ENUM('info','warning','critical') NOT NULL DEFAULT 'warning',
  user_id INT UNSIGNED NULL, username VARCHAR(190) NULL, ip VARCHAR(45) NULL, detail VARCHAR(500) NULL,
  dedupe_key VARCHAR(100) NULL,
  status ENUM('open','ack','closed') NOT NULL DEFAULT 'open',
  handled_by INT UNSIGNED NULL, handled_at DATETIME NULL, created_at DATETIME NOT NULL,
  KEY idx_status (status, id), KEY idx_dedupe (dedupe_key, created_at), KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys_security_password_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL, pw_hash VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, KEY idx_user (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- sys_maintenance Maintenance
CREATE TABLE IF NOT EXISTS sys_maintenance_settings (setting_key VARCHAR(60) NOT NULL PRIMARY KEY, setting_value VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS sys_maintenance_windows (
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
CREATE TABLE IF NOT EXISTS sys_maintenance_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  window_id INT UNSIGNED NULL, log_type ENUM('maintenance','upgrade','cleanup','check') NOT NULL DEFAULT 'maintenance',
  title VARCHAR(150) NOT NULL, version VARCHAR(30) NULL,
  result ENUM('ok','warning','error') NOT NULL DEFAULT 'ok', details VARCHAR(1000) NULL,
  user_id INT UNSIGNED NULL, created_at DATETIME NOT NULL, KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- bsn001: San pham (module nghiep vu mau de thu Workflow sys_workflow + Approval sys_approval)
CREATE TABLE IF NOT EXISTS bsn001settings (
  setting_key VARCHAR(60) NOT NULL,
  setting_value VARCHAR(500) NOT NULL DEFAULT '',
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB;

-- Cau hinh phe duyet theo don vi (node): ke thua tu don vi cha gan nhat co cau hinh, neu khong co thi dung mac dinh
CREATE TABLE IF NOT EXISTS bsn001node_settings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  node_id INT UNSIGNED NOT NULL,
  require_approval TINYINT(1) NOT NULL DEFAULT 1,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_bnode (node_id),
  CONSTRAINT fk_bnode_node FOREIGN KEY (node_id) REFERENCES sys_org_nodes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bsn001products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(200) NOT NULL,
  category VARCHAR(100) NULL,
  unit VARCHAR(30) NULL,
  price DECIMAL(18,2) NOT NULL DEFAULT 0,
  node_id INT UNSIGNED NOT NULL,
  description VARCHAR(1000) NULL,
  status ENUM('draft','pending','approved','rejected','revision','cancelled') NOT NULL DEFAULT 'draft',
  approval_mode ENUM('none','approval','workflow') NULL,       -- cach xu ly lan gui gan nhat
  submitted_at DATETIME NULL, finished_at DATETIME NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_bprod_code (code), KEY ix_bprod_node (node_id), KEY ix_bprod_status (status),
  CONSTRAINT fk_bprod_node FOREIGN KEY (node_id) REFERENCES sys_org_nodes(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys_config - System Configuration
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys_config_params (       -- danh muc tham so
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  param_key VARCHAR(80) NOT NULL,
  module VARCHAR(20) NOT NULL DEFAULT 'core',
  name VARCHAR(150) NOT NULL,
  label_key VARCHAR(120) NULL,               -- khoa dich; NULL = dung name
  data_type ENUM('text','int','bool','select') NOT NULL DEFAULT 'text',
  default_value VARCHAR(1000) NULL,          -- NULL = mac dinh cua ma nguon
  options TEXT NULL,                         -- moi dong gia_tri=Nhan
  min_value BIGINT NULL,
  max_value BIGINT NULL,
  allow_system TINYINT(1) NOT NULL DEFAULT 1,
  allow_company TINYINT(1) NOT NULL DEFAULT 0,
  allow_branch TINYINT(1) NOT NULL DEFAULT 0,
  allow_user TINYINT(1) NOT NULL DEFAULT 0,
  user_editable TINYINT(1) NOT NULL DEFAULT 0,
  is_system TINYINT(1) NOT NULL DEFAULT 0,   -- do ma nguon khai bao: khong xoa duoc
  is_bridge TINYINT(1) NOT NULL DEFAULT 0,   -- gia tri nam o bang <module>settings
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_cfg_key (param_key), KEY ix_cfg_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys_config_values (       -- gia tri dat rieng theo pham vi
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  param_id INT UNSIGNED NOT NULL,
  scope_type ENUM('system','company','branch','user') NOT NULL,
  node_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  scope_key VARCHAR(20) NOT NULL,            -- s | n<node_id> | u<user_id>
  value VARCHAR(1000) NOT NULL DEFAULT '',
  is_locked TINYINT(1) NOT NULL DEFAULT 0,   -- cap duoi khong duoc ghi de
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_cfg_scope (param_id, scope_key), KEY ix_cfg_user (user_id), KEY ix_cfg_node (node_id),
  CONSTRAINT fk_cfgv_param FOREIGN KEY (param_id) REFERENCES sys_config_params(id),
  CONSTRAINT fk_cfgv_node FOREIGN KEY (node_id) REFERENCES sys_org_nodes(id),
  CONSTRAINT fk_cfgv_user FOREIGN KEY (user_id) REFERENCES sys_user_users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys_config_history (      -- chi INSERT
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_id CHAR(16) NOT NULL,                -- cac thay doi cua cung mot lan luu
  param_id INT UNSIGNED NOT NULL,
  param_key VARCHAR(80) NOT NULL,
  scope_type ENUM('system','company','branch','user') NOT NULL,
  node_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  old_value VARCHAR(1000) NULL,              -- NULL = dang ke thua
  new_value VARCHAR(1000) NULL,
  old_locked TINYINT(1) NOT NULL DEFAULT 0,
  new_locked TINYINT(1) NOT NULL DEFAULT 0,
  action ENUM('save','self','restore') NOT NULL DEFAULT 'save',
  reason VARCHAR(300) NULL,
  changed_by INT UNSIGNED NULL,
  changed_at DATETIME NOT NULL,
  ip VARCHAR(45) NULL,
  PRIMARY KEY (id), KEY ix_cfgh_param (param_id, id), KEY ix_cfgh_batch (batch_id), KEY ix_cfgh_node (node_id), KEY ix_cfgh_user (user_id),
  CONSTRAINT fk_cfgh_param FOREIGN KEY (param_id) REFERENCES sys_config_params(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- sys_masterdata - Master Data Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys_masterdata_catalogs (     -- loai danh muc
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(150) NOT NULL,
  category ENUM('geo','measure','finance','organization','other') NOT NULL DEFAULT 'other',
  is_tree TINYINT(1) NOT NULL DEFAULT 0,
  code_pattern VARCHAR(150) NULL,              -- bieu thuc chinh quy cho ma muc
  code_prefix VARCHAR(20) NULL,                -- tu sinh ma khi de trong
  code_digits TINYINT UNSIGNED NOT NULL DEFAULT 0,
  name_check ENUM('off','warn','block') NOT NULL DEFAULT 'warn',
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  sort_order INT NOT NULL DEFAULT 0,
  description VARCHAR(500) NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_mdcat_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys_masterdata_attrs (        -- thuoc tinh rieng cua loai danh muc
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  catalog_id INT UNSIGNED NOT NULL,
  code VARCHAR(40) NOT NULL,
  label VARCHAR(100) NOT NULL,
  data_type ENUM('text','number','bool','date') NOT NULL DEFAULT 'text',
  is_required TINYINT(1) NOT NULL DEFAULT 0,
  is_unique TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_mdattr (catalog_id, code),
  CONSTRAINT fk_mdattr_cat FOREIGN KEY (catalog_id) REFERENCES sys_masterdata_catalogs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys_masterdata_items (        -- muc danh muc
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  catalog_id INT UNSIGNED NOT NULL,
  parent_id INT UNSIGNED NULL,
  code VARCHAR(50) NOT NULL,
  name VARCHAR(200) NOT NULL,
  name_norm VARCHAR(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  short_name VARCHAR(50) NULL,
  description VARCHAR(500) NULL,
  attributes TEXT NULL,                        -- JSON {ma_thuoc_tinh: gia_tri}
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  merged_into_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_mditem_code (catalog_id, code), KEY ix_mditem_norm (catalog_id, name_norm), KEY ix_mditem_parent (parent_id),
  CONSTRAINT fk_mditem_cat FOREIGN KEY (catalog_id) REFERENCES sys_masterdata_catalogs(id),
  CONSTRAINT fk_mditem_parent FOREIGN KEY (parent_id) REFERENCES sys_masterdata_items(id),
  CONSTRAINT fk_mditem_merged FOREIGN KEY (merged_into_id) REFERENCES sys_masterdata_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys_masterdata_item_names (   -- ten theo ngon ngu
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  item_id INT UNSIGNED NOT NULL,
  language_id INT UNSIGNED NOT NULL,
  name VARCHAR(200) NOT NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_mdname (item_id, language_id),
  CONSTRAINT fk_mdname_item FOREIGN KEY (item_id) REFERENCES sys_masterdata_items(id),
  CONSTRAINT fk_mdname_lang FOREIGN KEY (language_id) REFERENCES sys_lang_languages(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys_masterdata_reltypes (     -- loai quan he giua hai danh muc
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(150) NOT NULL,
  from_catalog_id INT UNSIGNED NOT NULL,
  to_catalog_id INT UNSIGNED NOT NULL,
  cardinality ENUM('1-1','n-1','1-n','n-n') NOT NULL DEFAULT 'n-1',
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_mdrt_code (code),
  CONSTRAINT fk_mdrt_from FOREIGN KEY (from_catalog_id) REFERENCES sys_masterdata_catalogs(id),
  CONSTRAINT fk_mdrt_to FOREIGN KEY (to_catalog_id) REFERENCES sys_masterdata_catalogs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys_masterdata_relations (    -- cap muc co quan he
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reltype_id INT UNSIGNED NOT NULL,
  from_item_id INT UNSIGNED NOT NULL,
  to_item_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_mdrel (reltype_id, from_item_id, to_item_id), KEY ix_mdrel_from (from_item_id), KEY ix_mdrel_to (to_item_id),
  CONSTRAINT fk_mdrel_type FOREIGN KEY (reltype_id) REFERENCES sys_masterdata_reltypes(id),
  CONSTRAINT fk_mdrel_from FOREIGN KEY (from_item_id) REFERENCES sys_masterdata_items(id),
  CONSTRAINT fk_mdrel_to FOREIGN KEY (to_item_id) REFERENCES sys_masterdata_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sys_masterdata_catalog_roles (  -- vai tro duoc sua muc cua loai (khong khai bao = theo quyen sys_masterdata.items)
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  catalog_id INT UNSIGNED NOT NULL,
  role_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_mdcr (catalog_id, role_id),
  CONSTRAINT fk_mdcr_cat FOREIGN KEY (catalog_id) REFERENCES sys_masterdata_catalogs(id),
  CONSTRAINT fk_mdcr_role FOREIGN KEY (role_id) REFERENCES sys_acl_roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- com_template - Quan ly mau
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS com_template_modules, com_template_shares, com_template_contents, com_template_versions, com_template_templates;

CREATE TABLE IF NOT EXISTS com_template_templates (     -- mau dung chung (bieu mau, in, hop dong, bao cao, email, thong bao, tai lieu, khung)
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(60) NOT NULL,
  name VARCHAR(150) NOT NULL,
  type ENUM('print','contract','report','email','notification','document','form','layout') NOT NULL,
  category VARCHAR(60) NULL,
  description VARCHAR(500) NULL,
  module VARCHAR(20) NULL,                      -- module so huu; NULL = mau chung
  doc_type VARCHAR(80) NULL,                    -- loai chung tu, vd bsn001.products
  layout_id INT UNSIGNED NULL,                  -- khung bo cuc (mau loai layout)
  paper ENUM('A4','A5','A3','Letter') NOT NULL DEFAULT 'A4',
  orientation ENUM('portrait','landscape') NOT NULL DEFAULT 'portrait',
  margin_mm TINYINT UNSIGNED NOT NULL DEFAULT 15,
  node_id INT UNSIGNED NULL,                    -- don vi so huu; NULL = toan he thong
  owner_id INT UNSIGNED NULL,
  visibility ENUM('private','scope','all') NOT NULL DEFAULT 'scope',
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  current_version_id INT UNSIGNED NULL,         -- phien ban dang phat hanh
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_tpl_code (code), KEY ix_tpl_type (type, doc_type), KEY ix_tpl_node (node_id), KEY ix_tpl_module (module),
  CONSTRAINT fk_tpl_layout FOREIGN KEY (layout_id) REFERENCES com_template_templates(id),
  CONSTRAINT fk_tpl_node FOREIGN KEY (node_id) REFERENCES sys_org_nodes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_template_versions (      -- phien ban; chi ban nhap duoc sua
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  template_id INT UNSIGNED NOT NULL,
  version_no INT UNSIGNED NOT NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  change_note VARCHAR(500) NULL,
  variables MEDIUMTEXT NULL,                    -- JSON khai bao bien
  published_at DATETIME NULL, published_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_tplv (template_id, version_no),
  CONSTRAINT fk_tplv_tpl FOREIGN KEY (template_id) REFERENCES com_template_templates(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_template_contents (      -- noi dung theo ngon ngu
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  version_id INT UNSIGNED NOT NULL,
  lang_code VARCHAR(10) NOT NULL,
  subject VARCHAR(300) NULL,
  body MEDIUMTEXT NOT NULL,
  css TEXT NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_tplc (version_id, lang_code),
  CONSTRAINT fk_tplc_ver FOREIGN KEY (version_id) REFERENCES com_template_versions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_template_shares (        -- chia se mau cho nguoi dung / vai tro / don vi
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  template_id INT UNSIGNED NOT NULL,
  subject_type ENUM('user','role','node') NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  can_use TINYINT(1) NOT NULL DEFAULT 1,
  can_edit TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_tpls (template_id, subject_type, subject_id),
  CONSTRAINT fk_tpls_tpl FOREIGN KEY (template_id) REFERENCES com_template_templates(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS com_template_modules (       -- module nghiep vu khac duoc dung mau
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  template_id INT UNSIGNED NOT NULL,
  module VARCHAR(20) NOT NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  updated_at DATETIME NULL, updated_by INT UNSIGNED NULL,
  deleted_at DATETIME NULL, deleted_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_tplm (template_id, module),
  CONSTRAINT fk_tplm_tpl FOREIGN KEY (template_id) REFERENCES com_template_templates(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
