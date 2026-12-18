-- =====================================================================
-- sys010 File + sys011 Document + sys012 Import/Export (MariaDB 10.11)
-- Dung chung cho schema.sql (cai moi) va upgrade_sys010_sys012.sql (nang cap)
-- =====================================================================

-- ---------------------------------------------------------------------
-- sys010 - File Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys010types (          -- loai tap tin: dinh dang + dung luong toi da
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

CREATE TABLE IF NOT EXISTS sys010files (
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
  CONSTRAINT fk_f_type FOREIGN KEY (type_id) REFERENCES sys010types(id),
  CONSTRAINT fk_f_node FOREIGN KEY (node_id) REFERENCES sys002nodes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys010acl (            -- chia se tap tin cho nguoi dung / vai tro / don vi
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  file_id BIGINT UNSIGNED NOT NULL,
  subject_type ENUM('user','role','node') NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  level ENUM('view','download','manage') NOT NULL DEFAULT 'download',
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_facl (file_id, subject_type, subject_id),
  CONSTRAINT fk_facl_file FOREIGN KEY (file_id) REFERENCES sys010files(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys010access_logs (    -- nhat ky truy cap tap tin (khong sua/xoa)
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  file_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  action ENUM('upload','view','download','delete','restore','share') NOT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_fal_file (file_id, created_at),
  CONSTRAINT fk_fal_file FOREIGN KEY (file_id) REFERENCES sys010files(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys011 - Document Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys011categories (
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
  CONSTRAINT fk_dc_parent FOREIGN KEY (parent_id) REFERENCES sys011categories(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys011documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  doc_no VARCHAR(80) NULL,                        -- ma tai lieu (cap tu dong boi sys009 neu co quy tac sys011.documents)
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
  CONSTRAINT fk_doc_cat FOREIGN KEY (category_id) REFERENCES sys011categories(id),
  CONSTRAINT fk_doc_node FOREIGN KEY (node_id) REFERENCES sys002nodes(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys011versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id BIGINT UNSIGNED NOT NULL,
  version_no INT UNSIGNED NOT NULL,
  title VARCHAR(250) NOT NULL,                    -- tieu de tai thoi diem phien ban
  body MEDIUMTEXT NULL,                           -- noi dung van ban (tai lieu soan truc tiep)
  file_id BIGINT UNSIGNED NULL,                   -- tep dinh kem phien ban (sys010)
  change_note VARCHAR(500) NULL,
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_ver (document_id, version_no),
  CONSTRAINT fk_ver_doc FOREIGN KEY (document_id) REFERENCES sys011documents(id),
  CONSTRAINT fk_ver_file FOREIGN KEY (file_id) REFERENCES sys010files(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys011acl (            -- chia se: quyen rieng tren tung tai lieu
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id BIGINT UNSIGNED NOT NULL,
  subject_type ENUM('user','role','node') NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  can_edit TINYINT(1) NOT NULL DEFAULT 0,
  can_share TINYINT(1) NOT NULL DEFAULT 0,
  can_approve TINYINT(1) NOT NULL DEFAULT 0,      -- xem luon duoc phep
  created_at DATETIME NOT NULL, created_by INT UNSIGNED NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_dacl (document_id, subject_type, subject_id),
  CONSTRAINT fk_dacl_doc FOREIGN KEY (document_id) REFERENCES sys011documents(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys011history (        -- lich su chinh sua / thao tac (khong sua/xoa)
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id BIGINT UNSIGNED NOT NULL,
  version_id BIGINT UNSIGNED NULL,
  action VARCHAR(30) NOT NULL,                    -- create|edit|version|restore_version|submit|approve|reject|reopen|archive|share|unshare|download
  user_id INT UNSIGNED NULL,
  comment VARCHAR(500) NULL,
  changes TEXT NULL,                              -- JSON {truong:[cu,moi]}
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY ix_dh_doc (document_id, id),
  CONSTRAINT fk_dh_doc FOREIGN KEY (document_id) REFERENCES sys011documents(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- sys012 - Import / Export Management
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sys012jobs (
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
  CONSTRAINT fk_job_src FOREIGN KEY (source_file_id) REFERENCES sys010files(id),
  CONSTRAINT fk_job_res FOREIGN KEY (result_file_id) REFERENCES sys010files(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sys012job_rows (       -- ket qua tung dong (loi + mau dong hop le)
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id BIGINT UNSIGNED NOT NULL,
  row_no INT UNSIGNED NOT NULL,
  status ENUM('ok','error','skipped') NOT NULL,
  action ENUM('insert','update','none') NOT NULL DEFAULT 'none',
  message VARCHAR(500) NULL,
  data TEXT NULL,
  PRIMARY KEY (id), KEY ix_jr_job (job_id, status, row_no),
  CONSTRAINT fk_jr_job FOREIGN KEY (job_id) REFERENCES sys012jobs(id)
) ENGINE=InnoDB;
