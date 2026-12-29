-- Nang cap CSDL: doi ma module sys024 -> sys_security va cac bang sys024* -> sys_security_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys024settings') = 1, 'RENAME TABLE sys024settings TO sys_security_settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys024iprules') = 1, 'RENAME TABLE sys024iprules TO sys_security_ip_rules', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys024events') = 1, 'RENAME TABLE sys024events TO sys_security_events', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys024pwhistory') = 1, 'RENAME TABLE sys024pwhistory TO sys_security_password_history', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_security', code = REPLACE(code, 'sys024.', 'sys_security.') WHERE module = 'sys024';
UPDATE sys001keys SET key_code = 'module.sys_security' WHERE key_code = 'module.sys024';
UPDATE sys001translations SET content = REPLACE(content, 'sys024', 'sys_security') WHERE content LIKE '%sys024%';
UPDATE com001notifications SET ref_type = 'sys_security_events' WHERE ref_type = 'sys024events';
UPDATE com001notifications SET ref_type = 'sys_security_ip_rules' WHERE ref_type = 'sys024iprules';
UPDATE sys013messages SET ref_type = 'sys_security_events' WHERE ref_type = 'sys024events';
UPDATE sys013messages SET ref_type = 'sys_security_ip_rules' WHERE ref_type = 'sys024iprules';
UPDATE com003files SET ref_type = 'sys_security_events' WHERE ref_type = 'sys024events';
UPDATE com003files SET ref_type = 'sys_security_ip_rules' WHERE ref_type = 'sys024iprules';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys024', 'sys_security') WHERE ref_type LIKE 'sys024%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys024', 'sys_security') WHERE ref_type LIKE 'sys024%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys024', 'sys_security') WHERE ref_type LIKE 'sys024%';
UPDATE com001notifications SET source = 'sys_security' WHERE source = 'sys024';
UPDATE com001notifications SET link = CONCAT('sys_security/', SUBSTRING(link, 8)) WHERE link LIKE 'sys024/%';
UPDATE sys013messages SET source = 'sys_security' WHERE source = 'sys024';
UPDATE sys015perf SET module = 'sys_security' WHERE module = 'sys024';
UPDATE sys015slow SET module = 'sys_security', path = REPLACE(path, 'sys024/', 'sys_security/') WHERE module = 'sys024';
UPDATE sys026params SET module = 'sys_security', param_key = REPLACE(param_key, 'sys024.', 'sys_security.') WHERE module = 'sys024';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys024.', 'sys_security.') WHERE param_key LIKE 'sys024.%';

COMMIT;
