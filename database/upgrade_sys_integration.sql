-- Nang cap CSDL: doi ma module sys020 -> sys_integration va cac bang sys020* -> sys_integration_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval, upgrade_sys_sequence, upgrade_sys_lang, upgrade_sys_email. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys020connections') = 1, 'RENAME TABLE sys020connections TO sys_integration_connections', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys020settings') = 1, 'RENAME TABLE sys020settings TO sys_integration_settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys020inbox') = 1, 'RENAME TABLE sys020inbox TO sys_integration_inbox', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys020jobs') = 1, 'RENAME TABLE sys020jobs TO sys_integration_jobs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys020runs') = 1, 'RENAME TABLE sys020runs TO sys_integration_runs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_integration', code = REPLACE(code, 'sys020.', 'sys_integration.') WHERE module = 'sys020';
UPDATE sys_lang_keys SET key_code = 'module.sys_integration' WHERE key_code = 'module.sys020';
UPDATE sys_lang_translations SET content = REPLACE(content, 'sys020', 'sys_integration') WHERE content LIKE '%sys020%';
UPDATE com001notifications SET ref_type = 'sys_integration_connections' WHERE ref_type = 'sys020connections';
UPDATE com001notifications SET ref_type = 'sys_integration_settings' WHERE ref_type = 'sys020settings';
UPDATE com001notifications SET ref_type = 'sys_integration_inbox' WHERE ref_type = 'sys020inbox';
UPDATE com001notifications SET ref_type = 'sys_integration_jobs' WHERE ref_type = 'sys020jobs';
UPDATE com001notifications SET ref_type = 'sys_integration_runs' WHERE ref_type = 'sys020runs';
UPDATE sys_email_messages SET ref_type = 'sys_integration_connections' WHERE ref_type = 'sys020connections';
UPDATE sys_email_messages SET ref_type = 'sys_integration_settings' WHERE ref_type = 'sys020settings';
UPDATE sys_email_messages SET ref_type = 'sys_integration_inbox' WHERE ref_type = 'sys020inbox';
UPDATE sys_email_messages SET ref_type = 'sys_integration_jobs' WHERE ref_type = 'sys020jobs';
UPDATE sys_email_messages SET ref_type = 'sys_integration_runs' WHERE ref_type = 'sys020runs';
UPDATE com003files SET ref_type = 'sys_integration_connections' WHERE ref_type = 'sys020connections';
UPDATE com003files SET ref_type = 'sys_integration_settings' WHERE ref_type = 'sys020settings';
UPDATE com003files SET ref_type = 'sys_integration_inbox' WHERE ref_type = 'sys020inbox';
UPDATE com003files SET ref_type = 'sys_integration_jobs' WHERE ref_type = 'sys020jobs';
UPDATE com003files SET ref_type = 'sys_integration_runs' WHERE ref_type = 'sys020runs';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys020', 'sys_integration') WHERE ref_type LIKE 'sys020%';
UPDATE sys_email_messages SET ref_type = REPLACE(ref_type, 'sys020', 'sys_integration') WHERE ref_type LIKE 'sys020%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys020', 'sys_integration') WHERE ref_type LIKE 'sys020%';
UPDATE com001notifications SET source = 'sys_integration' WHERE source = 'sys020';
UPDATE com001notifications SET link = CONCAT('sys_integration/', SUBSTRING(link, 8)) WHERE link LIKE 'sys020/%';
UPDATE sys_email_messages SET source = 'sys_integration' WHERE source = 'sys020';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'sys020/', 'sys_integration/'), body_text = REPLACE(body_text, 'sys020/', 'sys_integration/') WHERE body_html LIKE '%sys020/%' OR body_text LIKE '%sys020/%';
UPDATE sys015perf SET module = 'sys_integration' WHERE module = 'sys020';
UPDATE sys015slow SET module = 'sys_integration', path = REPLACE(path, 'sys020/', 'sys_integration/') WHERE module = 'sys020';
UPDATE sys026params SET module = 'sys_integration', param_key = REPLACE(param_key, 'sys020.', 'sys_integration.') WHERE module = 'sys020';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys020.', 'sys_integration.') WHERE param_key LIKE 'sys020.%';

COMMIT;
