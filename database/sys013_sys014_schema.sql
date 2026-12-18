-- =====================================================================
-- sys013 Email + sys014 Backup & Recovery (MariaDB 10.11)
-- Dung chung cho schema.sql (cai moi) va upgrade_sys013_sys014.sql (nang cap)
-- =====================================================================

-- ---------------------------------------------------------------------
-- sys013 - Email Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys013accounts (       -- tai khoan gui mail (SMTP hoac chi ghi nhat ky)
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

CREATE TABLE IF NOT EXISTS sys013templates (      -- mau email theo nghiep vu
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

CREATE TABLE IF NOT EXISTS sys013template_langs ( -- noi dung mau theo ngon ngu (vi/en/zh-TW)
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  template_id INT UNSIGNED NOT NULL,
  lang_code VARCHAR(10) NOT NULL,
  subject VARCHAR(300) NOT NULL,
  body_html MEDIUMTEXT NOT NULL,
  body_text MEDIUMTEXT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_mtl (template_id, lang_code),
  CONSTRAINT fk_mtl_tpl FOREIGN KEY (template_id) REFERENCES sys013templates(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys013batches (        -- dot gui hang loat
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
  CONSTRAINT fk_mb_tpl FOREIGN KEY (template_id) REFERENCES sys013templates(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys013messages (       -- hang doi + lich su gui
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
  CONSTRAINT fk_msg_batch FOREIGN KEY (batch_id) REFERENCES sys013batches(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys013attempts (       -- tung lan thu gui
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  message_id INT UNSIGNED NOT NULL,
  attempt_no TINYINT UNSIGNED NOT NULL,
  account_id INT UNSIGNED NULL,
  ok TINYINT(1) NOT NULL DEFAULT 0,
  response VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_att_msg (message_id),
  CONSTRAINT fk_att_msg FOREIGN KEY (message_id) REFERENCES sys013messages(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys013settings (       -- cau hinh chung cua email
  setting_key VARCHAR(60) NOT NULL,
  setting_value VARCHAR(500) NOT NULL,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys014 - Backup & Recovery
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys014schedules (      -- lich sao luu tu dong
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

CREATE TABLE IF NOT EXISTS sys014backups (        -- ban sao luu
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

CREATE TABLE IF NOT EXISTS sys014restores (       -- lich su phuc hoi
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
