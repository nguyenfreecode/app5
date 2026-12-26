-- bsn001: San pham (module nghiep vu mau de thu Workflow sys006 + Approval sys007)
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
  CONSTRAINT fk_bnode_node FOREIGN KEY (node_id) REFERENCES sys002nodes(id)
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
  CONSTRAINT fk_bprod_node FOREIGN KEY (node_id) REFERENCES sys002nodes(id)
) ENGINE=InnoDB;
