-- Nang cap CSDL: doi ma module sys003 -> sys_user va cac bang sys003* -> sys_user_*.
-- Chay SAU CUNG, sau moi file upgrade_* cua module (cac file cu con tro toi sys003*). Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys003users') = 1, 'RENAME TABLE sys003users TO sys_user_users', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys003user_nodes') = 1, 'RENAME TABLE sys003user_nodes TO sys_user_nodes', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys003sessions') = 1, 'RENAME TABLE sys003sessions TO sys_user_sessions', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys003login_history') = 1, 'RENAME TABLE sys003login_history TO sys_user_login_history', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys003password_resets') = 1, 'RENAME TABLE sys003password_resets TO sys_user_password_resets', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys003settings') = 1, 'RENAME TABLE sys003settings TO sys_user_settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys003recovery_codes') = 1, 'RENAME TABLE sys003recovery_codes TO sys_user_recovery_codes', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys004permissions SET module = 'sys_user', code = REPLACE(code, 'sys003.', 'sys_user.') WHERE module = 'sys003';
UPDATE sys001keys SET key_code = 'module.sys_user' WHERE key_code = 'module.sys003';
UPDATE sys001translations SET content = REPLACE(content, 'sys003', 'sys_user') WHERE content LIKE '%sys003%';
UPDATE com001notifications SET ref_type = 'sys_user_users' WHERE ref_type = 'sys003users';
UPDATE com001notifications SET ref_type = 'sys_user_nodes' WHERE ref_type = 'sys003user_nodes';
UPDATE com001notifications SET ref_type = 'sys_user_sessions' WHERE ref_type = 'sys003sessions';
UPDATE com001notifications SET ref_type = 'sys_user_settings' WHERE ref_type = 'sys003settings';
UPDATE sys013messages SET ref_type = 'sys_user_users' WHERE ref_type = 'sys003users';
UPDATE sys013messages SET ref_type = 'sys_user_nodes' WHERE ref_type = 'sys003user_nodes';
UPDATE sys013messages SET ref_type = 'sys_user_sessions' WHERE ref_type = 'sys003sessions';
UPDATE sys013messages SET ref_type = 'sys_user_settings' WHERE ref_type = 'sys003settings';
UPDATE com003files SET ref_type = 'sys_user_users' WHERE ref_type = 'sys003users';
UPDATE com003files SET ref_type = 'sys_user_nodes' WHERE ref_type = 'sys003user_nodes';
UPDATE com003files SET ref_type = 'sys_user_sessions' WHERE ref_type = 'sys003sessions';
UPDATE com003files SET ref_type = 'sys_user_settings' WHERE ref_type = 'sys003settings';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys003', 'sys_user') WHERE ref_type LIKE 'sys003%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys003', 'sys_user') WHERE ref_type LIKE 'sys003%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys003', 'sys_user') WHERE ref_type LIKE 'sys003%';
UPDATE com001notifications SET source = 'sys_user' WHERE source = 'sys003';
UPDATE com001notifications SET link = CONCAT('sys_user/', SUBSTRING(link, 8)) WHERE link LIKE 'sys003/%';
UPDATE sys013messages SET source = 'sys_user' WHERE source = 'sys003';
UPDATE sys015perf SET module = 'sys_user' WHERE module = 'sys003';
UPDATE sys015slow SET module = 'sys_user', path = REPLACE(path, 'sys003/', 'sys_user/') WHERE module = 'sys003';
UPDATE sys026params SET module = 'sys_user', param_key = REPLACE(param_key, 'sys003.', 'sys_user.') WHERE module = 'sys003';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys003.', 'sys_user.') WHERE param_key LIKE 'sys003.%';

COMMIT;
