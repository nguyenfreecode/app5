-- Nang cap CSDL app5 co san: them module mau bsn001 (San pham) de thu Workflow + Approval. Chay 1 lan, an toan khi chay lai.
USE app5;
SET NAMES utf8mb4;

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


-- Khoa & ban dich moi
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'action.submit', 'action', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'action.submit');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Gửi duyệt', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'action.submit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Submit', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'action.submit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '送出', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'action.submit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.approval_cfg', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.approval_cfg');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Yêu cầu duyệt', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.approval_cfg' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Approval requirement', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.approval_cfg' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '簽核要求', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.approval_cfg' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.category', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.category');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Nhóm hàng', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.category' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Category', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.category' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '分類', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.category' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.cfg_from', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.cfg_from');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, '(cấu hình tại {node})', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.cfg_from' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, '(set at {node})', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.cfg_from' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '（設定於 {node}）', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.cfg_from' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.default_cfg', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.default_cfg');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Mặc định toàn hệ thống', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.default_cfg' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'System-wide defaults', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.default_cfg' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '系統預設', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.default_cfg' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.default_require', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.default_require');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Đơn vị chưa cấu hình riêng: sản phẩm có cần duyệt không?', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.default_require' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Units without own setting: do products need approval?', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.default_require' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '未個別設定的單位：產品是否需簽核？', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.default_require' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.effective', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.effective');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Hiệu lực', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.effective' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Effective', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.effective' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '生效', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.effective' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.err.locked', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.err.locked');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Sản phẩm ở trạng thái hiện tại không thực hiện được thao tác này.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.err.locked' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'This action is not possible in the product''s current status.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.err.locked' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '目前狀態無法執行此操作。', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.err.locked' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.from_default', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.from_default');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, '(mặc định)', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.from_default' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, '(default)', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.from_default' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '（預設）', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.from_default' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.from_parent', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.from_parent');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, '(từ đơn vị cha)', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.from_parent' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, '(from parent unit)', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.from_parent' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '（來自上層單位）', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.from_parent' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.inherit', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.inherit');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Kế thừa', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.inherit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Inherit', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.inherit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '繼承', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.inherit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.last_submit', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.last_submit');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Lần gửi gần nhất', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.last_submit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Last submission', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.last_submit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '最近送出', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.last_submit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.mode.approval', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.mode.approval');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Phê duyệt (sys007)', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.mode.approval' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Approval (sys007)', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.mode.approval' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '簽核 (sys007)', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.mode.approval' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.mode.none', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.mode.none');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Không cần duyệt', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.mode.none' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'No approval', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.mode.none' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '免簽核', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.mode.none' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.mode.workflow', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.mode.workflow');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Quy trình (sys006)', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.mode.workflow' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Workflow (sys006)', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.mode.workflow' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '流程 (sys006)', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.mode.workflow' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.need', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.need');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Cần duyệt', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.need' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Approval required', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.need' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '需簽核', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.need' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.no', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.no');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Không', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.no' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'No', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.no' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '否', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.no' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.no_need', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.no_need');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Không cần duyệt', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.no_need' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'No approval needed', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.no_need' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '免簽核', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.no_need' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.node_cfg', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.node_cfg');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Cấu hình từng đơn vị', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.node_cfg' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Per-unit settings', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.node_cfg' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '各單位設定', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.node_cfg' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.node_cfg_hint', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.node_cfg_hint');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, '"Kế thừa" = lấy theo đơn vị cha gần nhất đã cấu hình.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.node_cfg_hint' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, '"Inherit" = taken from the nearest configured parent unit.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.node_cfg_hint' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '「繼承」＝沿用最近已設定的上層單位。', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.node_cfg_hint' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.price', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.price');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Giá', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.price' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Price', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.price' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '價格', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.price' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.process', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.process');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Cách xử lý', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.process' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Process', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.process' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '處理方式', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.process' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.recall', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.recall');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Thu hồi', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.recall' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Recall', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.recall' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '撤回', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.recall' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.recalled', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.recalled');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Đã thu hồi.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.recalled' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Recalled.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.recalled' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '已撤回。', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.recalled' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.resubmit', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.resubmit');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Gửi lại sau khi sửa', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.resubmit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Resubmit', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.resubmit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '修改後重送', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.resubmit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.resubmitted', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.resubmitted');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Đã gửi lại để duyệt.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.resubmitted' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Resubmitted for approval.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.resubmitted' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '已重新送審。', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.resubmitted' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.setting', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.setting');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Cấu hình', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.setting' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Setting', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.setting' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '設定', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.setting' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.st.approved', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.st.approved');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Đã duyệt', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.approved' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Approved', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.approved' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '已核准', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.approved' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.st.cancelled', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.st.cancelled');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Đã thu hồi', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.cancelled' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Recalled', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.cancelled' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '已撤回', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.cancelled' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.st.draft', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.st.draft');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Nháp', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.draft' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Draft', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.draft' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '草稿', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.draft' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.st.pending', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.st.pending');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Đang chờ duyệt', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.pending' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Pending approval', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.pending' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '待核准', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.pending' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.st.rejected', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.st.rejected');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Bị từ chối', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.rejected' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Rejected', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.rejected' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '已駁回', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.rejected' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.st.revision', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.st.revision');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Cần chỉnh sửa', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.revision' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Needs revision', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.revision' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '需修改', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.st.revision' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.submit', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.submit');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Gửi duyệt', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.submit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Submit', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.submit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '送出', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.submit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.submitted.approval', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.submitted.approval');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Đã gửi yêu cầu phê duyệt.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.submitted.approval' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Approval request submitted.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.submitted.approval' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '已送出簽核申請。', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.submitted.approval' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.submitted.none', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.submitted.none');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Đơn vị này không yêu cầu duyệt: sản phẩm đã được duyệt tự động.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.submitted.none' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'This unit does not require approval: the product was approved automatically.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.submitted.none' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '此單位免簽核：產品已自動核准。', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.submitted.none' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.submitted.workflow', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.submitted.workflow');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Đã khởi chạy quy trình duyệt.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.submitted.workflow' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Approval workflow started.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.submitted.workflow' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '已啟動簽核流程。', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.submitted.workflow' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.unit', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.unit');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Đơn vị tính', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.unit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Unit', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.unit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '單位', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.unit' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.use_workflow', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.use_workflow');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Dùng quy trình (sys006) nếu có quy trình đang hoạt động', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.use_workflow' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Use workflow (sys006) if an active workflow exists', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.use_workflow' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '有啟用流程時使用流程 (sys006)', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.use_workflow' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.use_workflow_hint', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.use_workflow_hint');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Tắt hoặc không có quy trình: dùng phê duyệt trực tiếp (sys007).', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.use_workflow_hint' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Off or no workflow: direct approval (sys007) is used.', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.use_workflow_hint' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '關閉或無流程：使用直接簽核 (sys007)。', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.use_workflow_hint' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'bp.yes', 'bp', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'bp.yes');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Có', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.yes' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Yes', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.yes' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '是', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'bp.yes' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'menu.bsn_nodecfg', 'menu', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'menu.bsn_nodecfg');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Cấu hình duyệt theo đơn vị', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'menu.bsn_nodecfg' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Approval by unit', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'menu.bsn_nodecfg' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '各單位簽核設定', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'menu.bsn_nodecfg' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'menu.bsn_products', 'menu', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'menu.bsn_products');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Sản phẩm', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'menu.bsn_products' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Products', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'menu.bsn_products' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '產品', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'menu.bsn_products' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'module.bsn001', 'module', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'module.bsn001');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Sản phẩm', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'module.bsn001' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Products', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'module.bsn001' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '產品', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'module.bsn001' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);

-- Quyen moi (cung co the dung nut "Dong bo quyen")
INSERT INTO sys004permissions (module, function_code, action, code, name, created_at, created_by) SELECT 'bsn001', 'products', 'view', 'bsn001.products.view', 'Sản phẩm - Xem', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys004permissions WHERE code = 'bsn001.products.view');
INSERT INTO sys004permissions (module, function_code, action, code, name, created_at, created_by) SELECT 'bsn001', 'products', 'add', 'bsn001.products.add', 'Sản phẩm - Thêm', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys004permissions WHERE code = 'bsn001.products.add');
INSERT INTO sys004permissions (module, function_code, action, code, name, created_at, created_by) SELECT 'bsn001', 'products', 'edit', 'bsn001.products.edit', 'Sản phẩm - Sửa', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys004permissions WHERE code = 'bsn001.products.edit');
INSERT INTO sys004permissions (module, function_code, action, code, name, created_at, created_by) SELECT 'bsn001', 'products', 'delete', 'bsn001.products.delete', 'Sản phẩm - Xóa', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys004permissions WHERE code = 'bsn001.products.delete');
INSERT INTO sys004permissions (module, function_code, action, code, name, created_at, created_by) SELECT 'bsn001', 'nodecfg', 'view', 'bsn001.nodecfg.view', 'Cấu hình duyệt theo đơn vị - Xem', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys004permissions WHERE code = 'bsn001.nodecfg.view');
INSERT INTO sys004permissions (module, function_code, action, code, name, created_at, created_by) SELECT 'bsn001', 'nodecfg', 'edit', 'bsn001.nodecfg.edit', 'Cấu hình duyệt theo đơn vị - Sửa', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys004permissions WHERE code = 'bsn001.nodecfg.edit');

-- Gan quyen cho vai tro
INSERT IGNORE INTO sys004role_permissions (role_id, permission_id) SELECT r.id, p.id FROM sys004roles r, sys004permissions p WHERE r.code = 'COMPANY_ADMIN' AND p.code = 'bsn001.products.view';
INSERT IGNORE INTO sys004role_permissions (role_id, permission_id) SELECT r.id, p.id FROM sys004roles r, sys004permissions p WHERE r.code = 'COMPANY_ADMIN' AND p.code = 'bsn001.products.add';
INSERT IGNORE INTO sys004role_permissions (role_id, permission_id) SELECT r.id, p.id FROM sys004roles r, sys004permissions p WHERE r.code = 'COMPANY_ADMIN' AND p.code = 'bsn001.products.edit';
INSERT IGNORE INTO sys004role_permissions (role_id, permission_id) SELECT r.id, p.id FROM sys004roles r, sys004permissions p WHERE r.code = 'COMPANY_ADMIN' AND p.code = 'bsn001.products.delete';
INSERT IGNORE INTO sys004role_permissions (role_id, permission_id) SELECT r.id, p.id FROM sys004roles r, sys004permissions p WHERE r.code = 'COMPANY_ADMIN' AND p.code = 'bsn001.nodecfg.view';
INSERT IGNORE INTO sys004role_permissions (role_id, permission_id) SELECT r.id, p.id FROM sys004roles r, sys004permissions p WHERE r.code = 'COMPANY_ADMIN' AND p.code = 'bsn001.nodecfg.edit';
INSERT IGNORE INTO sys004role_permissions (role_id, permission_id) SELECT r.id, p.id FROM sys004roles r, sys004permissions p WHERE r.code = 'STAFF' AND p.code = 'bsn001.products.view';
INSERT IGNORE INTO sys004role_permissions (role_id, permission_id) SELECT r.id, p.id FROM sys004roles r, sys004permissions p WHERE r.code = 'STAFF' AND p.code = 'bsn001.products.add';
INSERT IGNORE INTO sys004role_permissions (role_id, permission_id) SELECT r.id, p.id FROM sys004roles r, sys004permissions p WHERE r.code = 'STAFF' AND p.code = 'bsn001.products.edit';
INSERT IGNORE INTO sys004role_permissions (role_id, permission_id) SELECT r.id, p.id FROM sys004roles r, sys004permissions p WHERE r.code = 'MANAGER' AND p.code = 'bsn001.products.view';
INSERT IGNORE INTO sys004role_permissions (role_id, permission_id) SELECT r.id, p.id FROM sys004roles r, sys004permissions p WHERE r.code = 'MANAGER' AND p.code = 'bsn001.nodecfg.view';
INSERT IGNORE INTO sys004role_permissions (role_id, permission_id) SELECT r.id, p.id FROM sys004roles r, sys004permissions p WHERE r.code = 'AUDITOR' AND p.code = 'bsn001.products.view';

-- DU LIEU MAU (tuy chon - xoa phan nay neu khong can)
INSERT IGNORE INTO bsn001settings (setting_key, setting_value) VALUES
  ('default_require_approval', '1'),
  ('use_workflow', '1');

INSERT IGNORE INTO sys007policies (id, code, name, doc_type, node_id, description, allow_self_approve, status, created_at, created_by) VALUES
  (1, 'DEMO_EXPENSE', 'Phê duyệt chi phí', 'demo.expense', NULL, 'Cấp 1: Quản lý; cấp 2: Quản trị công ty khi từ 10.000.000', 0, 'active', '2026-12-15 08:00:00', 1),
  (2, 'DEMO_L1', 'Duyệt một cấp (Quản lý)', 'demo.purchase', NULL, 'Một cấp duyệt bởi vai trò Quản lý', 0, 'active', '2026-12-15 08:00:00', 1);

INSERT IGNORE INTO sys007policies (id, code, name, doc_type, node_id, description, allow_self_approve, status, created_at, created_by) VALUES
  (3, 'BSN001_PRODUCT', 'Duyệt sản phẩm', 'bsn001.products', NULL, 'Cấp 1: Quản lý; cấp 2: Quản trị công ty khi giá từ 10.000.000', 0, 'active', '2026-12-15 08:00:00', 1);

INSERT IGNORE INTO sys007policy_levels (id, policy_id, level_no, name, approver_type, approver_id, mode, amount_min, created_at, created_by) VALUES
  (1, 1, 1, 'Quản lý duyệt', 'role', 4, 'any', NULL, '2026-12-15 08:00:00', 1),
  (2, 1, 2, 'Quản trị công ty duyệt', 'role', 2, 'any', 10000000, '2026-12-15 08:00:00', 1),
  (3, 2, 1, 'Quản lý duyệt', 'role', 4, 'any', NULL, '2026-12-15 08:00:00', 1);

INSERT IGNORE INTO sys007policy_levels (id, policy_id, level_no, name, approver_type, approver_id, mode, amount_min, created_at, created_by) VALUES
  (4, 3, 1, 'Quản lý duyệt', 'role', 4, 'any', NULL, '2026-12-15 08:00:00', 1),
  (5, 3, 2, 'Quản trị công ty duyệt', 'role', 2, 'any', 10000000, '2026-12-15 08:00:00', 1);

INSERT IGNORE INTO sys006workflows (id, code, name, doc_type, node_id, description, version, status, created_at, created_by) VALUES
  (1, 'WF_PURCHASE', 'Quy trình mua hàng', 'demo.purchase', NULL, 'Duyệt -> (từ 10 triệu: kiểm tra ngân sách và pháp lý song song) -> thực hiện', 1, 'active', '2026-12-15 08:00:00', 1);

INSERT IGNORE INTO sys006workflows (id, code, name, doc_type, node_id, description, version, status, created_at, created_by) VALUES
  (2, 'WF_BSN001_PRODUCT', 'Quy trình duyệt sản phẩm', 'bsn001.products', NULL, 'Duyệt (chính sách BSN001_PRODUCT) -> kiểm tra dữ liệu chuẩn -> kết thúc', 1, 'active', '2026-12-15 08:00:00', 1);

INSERT IGNORE INTO sys006steps (id, workflow_id, code, name, step_type, sort_order, assignee_type, assignee_id, policy_id, created_at, created_by) VALUES
  (1, 1, 'START', 'Bắt đầu', 'start', 1, 'none', NULL, NULL, '2026-12-15 08:00:00', 1),
  (2, 1, 'APPROVE', 'Quản lý duyệt', 'approval', 2, 'none', NULL, 2, '2026-12-15 08:00:00', 1),
  (3, 1, 'COND', 'Kiểm tra số tiền', 'condition', 3, 'none', NULL, NULL, '2026-12-15 08:00:00', 1),
  (4, 1, 'SPLIT', 'Kiểm tra song song', 'parallel_split', 4, 'none', NULL, NULL, '2026-12-15 08:00:00', 1),
  (5, 1, 'BUDGET', 'Kiểm tra ngân sách', 'task', 5, 'role', 2, NULL, '2026-12-15 08:00:00', 1),
  (6, 1, 'LEGAL', 'Kiểm tra pháp lý', 'task', 6, 'role', 4, NULL, '2026-12-15 08:00:00', 1),
  (7, 1, 'JOIN', 'Hợp nhất', 'parallel_join', 7, 'none', NULL, NULL, '2026-12-15 08:00:00', 1),
  (8, 1, 'EXEC', 'Thực hiện mua hàng', 'task', 8, 'requester', NULL, NULL, '2026-12-15 08:00:00', 1),
  (9, 1, 'END', 'Kết thúc', 'end', 9, 'none', NULL, NULL, '2026-12-15 08:00:00', 1);

INSERT IGNORE INTO sys006steps (id, workflow_id, code, name, step_type, sort_order, assignee_type, assignee_id, policy_id, created_at, created_by) VALUES
  (10, 2, 'START', 'Bắt đầu', 'start', 1, 'none', NULL, NULL, '2026-12-15 08:00:00', 1),
  (11, 2, 'APPROVE', 'Duyệt sản phẩm', 'approval', 2, 'none', NULL, 3, '2026-12-15 08:00:00', 1),
  (12, 2, 'CHECK', 'Kiểm tra dữ liệu chuẩn', 'task', 3, 'role', 2, NULL, '2026-12-15 08:00:00', 1),
  (13, 2, 'END', 'Kết thúc', 'end', 4, 'none', NULL, NULL, '2026-12-15 08:00:00', 1);

INSERT IGNORE INTO sys006transitions (id, workflow_id, from_step_id, to_step_id, action, label, condition_field, condition_op, condition_value, is_default, sort_order, created_at, created_by) VALUES
  (1, 1, 1, 2, 'next', NULL, NULL, NULL, NULL, 0, 1, '2026-12-15 08:00:00', 1),
  (2, 1, 2, 3, 'approve', NULL, NULL, NULL, NULL, 0, 2, '2026-12-15 08:00:00', 1),
  (3, 1, 3, 4, 'next', 'Từ 10 triệu', 'amount', '>=', '10000000', 0, 3, '2026-12-15 08:00:00', 1),
  (4, 1, 3, 8, 'next', 'Dưới 10 triệu', NULL, NULL, NULL, 1, 4, '2026-12-15 08:00:00', 1),
  (5, 1, 4, 5, 'next', NULL, NULL, NULL, NULL, 0, 5, '2026-12-15 08:00:00', 1),
  (6, 1, 4, 6, 'next', NULL, NULL, NULL, NULL, 0, 6, '2026-12-15 08:00:00', 1),
  (7, 1, 5, 7, 'next', NULL, NULL, NULL, NULL, 0, 7, '2026-12-15 08:00:00', 1),
  (8, 1, 6, 7, 'next', NULL, NULL, NULL, NULL, 0, 8, '2026-12-15 08:00:00', 1),
  (9, 1, 7, 8, 'next', NULL, NULL, NULL, NULL, 0, 9, '2026-12-15 08:00:00', 1),
  (10, 1, 8, 9, 'next', NULL, NULL, NULL, NULL, 0, 10, '2026-12-15 08:00:00', 1);

INSERT IGNORE INTO sys006transitions (id, workflow_id, from_step_id, to_step_id, action, label, condition_field, condition_op, condition_value, is_default, sort_order, created_at, created_by) VALUES
  (11, 2, 10, 11, 'next', NULL, NULL, NULL, NULL, 0, 11, '2026-12-15 08:00:00', 1),
  (12, 2, 11, 12, 'approve', NULL, NULL, NULL, NULL, 0, 12, '2026-12-15 08:00:00', 1),
  (13, 2, 12, 13, 'next', NULL, NULL, NULL, NULL, 0, 13, '2026-12-15 08:00:00', 1);

INSERT IGNORE INTO bsn001node_settings (node_id, require_approval) VALUES
  (5, 0);

INSERT IGNORE INTO bsn001products (code, name, category, unit, price, node_id, description, status, approval_mode, submitted_at, finished_at, created_at, created_by) VALUES
  ('SP-001', 'Bàn làm việc 1m6', 'Nội thất', 'cái', 2500000, 2, 'Sản phẩm mẫu (nháp, chưa gửi duyệt)', 'draft', NULL, NULL, NULL, '2026-12-15 08:00:00', 1),
  ('SP-002', 'Máy chủ rack 2U', 'Thiết bị CNTT', 'bộ', 45000000, 5, 'Đơn vị CNTT cấu hình không cần duyệt: gửi là duyệt luôn', 'approved', 'none', '2026-12-20 09:00:00', '2026-12-20 09:00:00', '2026-12-15 08:00:00', 1);

