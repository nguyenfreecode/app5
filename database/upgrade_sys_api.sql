-- Nang cap CSDL: doi ma module sys021 -> sys_api va cac bang sys021* -> sys_api_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval, upgrade_sys_sequence, upgrade_sys_lang, upgrade_sys_email, upgrade_sys_integration. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys021settings') = 1, 'RENAME TABLE sys021settings TO sys_api_settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys021tokens') = 1, 'RENAME TABLE sys021tokens TO sys_api_tokens', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys021apis') = 1, 'RENAME TABLE sys021apis TO sys_api_apis', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys021keys') = 1, 'RENAME TABLE sys021keys TO sys_api_keys', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys021logs') = 1, 'RENAME TABLE sys021logs TO sys_api_logs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_api', code = REPLACE(code, 'sys021.', 'sys_api.') WHERE module = 'sys021';
UPDATE sys_lang_keys SET key_code = 'module.sys_api' WHERE key_code = 'module.sys021';
UPDATE sys_lang_translations SET content = REPLACE(content, 'sys021', 'sys_api') WHERE content LIKE '%sys021%';
UPDATE com001notifications SET ref_type = 'sys_api_settings' WHERE ref_type = 'sys021settings';
UPDATE com001notifications SET ref_type = 'sys_api_tokens' WHERE ref_type = 'sys021tokens';
UPDATE com001notifications SET ref_type = 'sys_api_apis' WHERE ref_type = 'sys021apis';
UPDATE com001notifications SET ref_type = 'sys_api_keys' WHERE ref_type = 'sys021keys';
UPDATE com001notifications SET ref_type = 'sys_api_logs' WHERE ref_type = 'sys021logs';
UPDATE sys_email_messages SET ref_type = 'sys_api_settings' WHERE ref_type = 'sys021settings';
UPDATE sys_email_messages SET ref_type = 'sys_api_tokens' WHERE ref_type = 'sys021tokens';
UPDATE sys_email_messages SET ref_type = 'sys_api_apis' WHERE ref_type = 'sys021apis';
UPDATE sys_email_messages SET ref_type = 'sys_api_keys' WHERE ref_type = 'sys021keys';
UPDATE sys_email_messages SET ref_type = 'sys_api_logs' WHERE ref_type = 'sys021logs';
UPDATE com003files SET ref_type = 'sys_api_settings' WHERE ref_type = 'sys021settings';
UPDATE com003files SET ref_type = 'sys_api_tokens' WHERE ref_type = 'sys021tokens';
UPDATE com003files SET ref_type = 'sys_api_apis' WHERE ref_type = 'sys021apis';
UPDATE com003files SET ref_type = 'sys_api_keys' WHERE ref_type = 'sys021keys';
UPDATE com003files SET ref_type = 'sys_api_logs' WHERE ref_type = 'sys021logs';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys021', 'sys_api') WHERE ref_type LIKE 'sys021%';
UPDATE sys_email_messages SET ref_type = REPLACE(ref_type, 'sys021', 'sys_api') WHERE ref_type LIKE 'sys021%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys021', 'sys_api') WHERE ref_type LIKE 'sys021%';
UPDATE com001notifications SET source = 'sys_api' WHERE source = 'sys021';
UPDATE com001notifications SET link = CONCAT('sys_api/', SUBSTRING(link, 8)) WHERE link LIKE 'sys021/%';
UPDATE sys_email_messages SET source = 'sys_api' WHERE source = 'sys021';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'sys021/', 'sys_api/'), body_text = REPLACE(body_text, 'sys021/', 'sys_api/') WHERE body_html LIKE '%sys021/%' OR body_text LIKE '%sys021/%';
UPDATE sys015perf SET module = 'sys_api' WHERE module = 'sys021';
UPDATE sys015slow SET module = 'sys_api', path = REPLACE(path, 'sys021/', 'sys_api/') WHERE module = 'sys021';
UPDATE sys026params SET module = 'sys_api', param_key = REPLACE(param_key, 'sys021.', 'sys_api.') WHERE module = 'sys021';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys021.', 'sys_api.') WHERE param_key LIKE 'sys021.%';

COMMIT;
