-- Them ban dich 'menu.app_groups'. Chay lai nhieu lan an toan. SAU KHI CHAY: xoa storage/cache/lang_*.php
USE app5;
SET NAMES utf8mb4;

-- Tieu de menu nhom ung dung tren header
INSERT INTO sys001keys (key_code, module, created_at, created_by) SELECT 'menu.app_groups', 'menu', NOW(), 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys001keys WHERE key_code = 'menu.app_groups');
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 1, 'Nhóm ứng dụng', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'menu.app_groups' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 1);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 2, 'Application groups', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'menu.app_groups' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 2);
INSERT INTO sys001translations (key_id, language_id, content, created_at, created_by) SELECT k.id, 3, '應用程式群組', NOW(), 1 FROM sys001keys k WHERE k.key_code = 'menu.app_groups' AND NOT EXISTS (SELECT 1 FROM sys001translations x WHERE x.key_id = k.id AND x.language_id = 3);
