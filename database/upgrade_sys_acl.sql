-- Nang cap CSDL: doi ma module sys004 -> sys_acl va cac bang sys004* -> sys_acl_*.
-- Chay SAU CUNG, sau upgrade_sys_org.sql va upgrade_sys_user.sql (hai file do con dung sys004permissions). Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys004role_permissions') = 1, 'RENAME TABLE sys004role_permissions TO sys_acl_role_permissions', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys004user_roles') = 1, 'RENAME TABLE sys004user_roles TO sys_acl_user_roles', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys004permissions') = 1, 'RENAME TABLE sys004permissions TO sys_acl_permissions', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys004roles') = 1, 'RENAME TABLE sys004roles TO sys_acl_roles', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_acl', code = REPLACE(code, 'sys004.', 'sys_acl.') WHERE module = 'sys004';
UPDATE sys001keys SET key_code = 'module.sys_acl' WHERE key_code = 'module.sys004';
UPDATE sys001translations SET content = REPLACE(content, 'sys004', 'sys_acl') WHERE content LIKE '%sys004%';
UPDATE com001notifications SET ref_type = 'sys_acl_roles' WHERE ref_type = 'sys004roles';
UPDATE com001notifications SET ref_type = 'sys_acl_user_roles' WHERE ref_type = 'sys004user_roles';
UPDATE sys013messages SET ref_type = 'sys_acl_roles' WHERE ref_type = 'sys004roles';
UPDATE sys013messages SET ref_type = 'sys_acl_user_roles' WHERE ref_type = 'sys004user_roles';
UPDATE com003files SET ref_type = 'sys_acl_roles' WHERE ref_type = 'sys004roles';
UPDATE com003files SET ref_type = 'sys_acl_user_roles' WHERE ref_type = 'sys004user_roles';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys004', 'sys_acl') WHERE ref_type LIKE 'sys004%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys004', 'sys_acl') WHERE ref_type LIKE 'sys004%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys004', 'sys_acl') WHERE ref_type LIKE 'sys004%';
UPDATE com001notifications SET source = 'sys_acl' WHERE source = 'sys004';
UPDATE com001notifications SET link = CONCAT('sys_acl/', SUBSTRING(link, 8)) WHERE link LIKE 'sys004/%';
UPDATE sys013messages SET source = 'sys_acl' WHERE source = 'sys004';
UPDATE sys015perf SET module = 'sys_acl' WHERE module = 'sys004';
UPDATE sys015slow SET module = 'sys_acl', path = REPLACE(path, 'sys004/', 'sys_acl/') WHERE module = 'sys004';
UPDATE sys026params SET module = 'sys_acl', param_key = REPLACE(param_key, 'sys004.', 'sys_acl.') WHERE module = 'sys004';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys004.', 'sys_acl.') WHERE param_key LIKE 'sys004.%';

COMMIT;
