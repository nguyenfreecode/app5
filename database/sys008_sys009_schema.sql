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
