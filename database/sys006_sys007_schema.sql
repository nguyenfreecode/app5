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
