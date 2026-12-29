-- Nang cap CSDL: doi ma module sys022 -> sys_scheduler va cac bang sys022* -> sys_scheduler_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval, upgrade_sys_sequence, upgrade_sys_lang, upgrade_sys_email, upgrade_sys_integration, upgrade_sys_api. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys022settings') = 1, 'RENAME TABLE sys022settings TO sys_scheduler_settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys022tasks') = 1, 'RENAME TABLE sys022tasks TO sys_scheduler_tasks', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys022runs') = 1, 'RENAME TABLE sys022runs TO sys_scheduler_runs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_scheduler', code = REPLACE(code, 'sys022.', 'sys_scheduler.') WHERE module = 'sys022';
UPDATE sys_lang_keys SET key_code = 'module.sys_scheduler' WHERE key_code = 'module.sys022';
UPDATE sys_lang_translations SET content = REPLACE(content, 'sys022', 'sys_scheduler') WHERE content LIKE '%sys022%';
UPDATE com001notifications SET ref_type = 'sys_scheduler_settings' WHERE ref_type = 'sys022settings';
UPDATE com001notifications SET ref_type = 'sys_scheduler_tasks' WHERE ref_type = 'sys022tasks';
UPDATE com001notifications SET ref_type = 'sys_scheduler_runs' WHERE ref_type = 'sys022runs';
UPDATE sys_email_messages SET ref_type = 'sys_scheduler_settings' WHERE ref_type = 'sys022settings';
UPDATE sys_email_messages SET ref_type = 'sys_scheduler_tasks' WHERE ref_type = 'sys022tasks';
UPDATE sys_email_messages SET ref_type = 'sys_scheduler_runs' WHERE ref_type = 'sys022runs';
UPDATE com003files SET ref_type = 'sys_scheduler_settings' WHERE ref_type = 'sys022settings';
UPDATE com003files SET ref_type = 'sys_scheduler_tasks' WHERE ref_type = 'sys022tasks';
UPDATE com003files SET ref_type = 'sys_scheduler_runs' WHERE ref_type = 'sys022runs';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys022', 'sys_scheduler') WHERE ref_type LIKE 'sys022%';
UPDATE sys_email_messages SET ref_type = REPLACE(ref_type, 'sys022', 'sys_scheduler') WHERE ref_type LIKE 'sys022%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys022', 'sys_scheduler') WHERE ref_type LIKE 'sys022%';
UPDATE com001notifications SET source = 'sys_scheduler' WHERE source = 'sys022';
UPDATE com001notifications SET link = CONCAT('sys_scheduler/', SUBSTRING(link, 8)) WHERE link LIKE 'sys022/%';
UPDATE sys_email_messages SET source = 'sys_scheduler' WHERE source = 'sys022';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'sys022/', 'sys_scheduler/'), body_text = REPLACE(body_text, 'sys022/', 'sys_scheduler/') WHERE body_html LIKE '%sys022/%' OR body_text LIKE '%sys022/%';
UPDATE sys015perf SET module = 'sys_scheduler' WHERE module = 'sys022';
UPDATE sys015slow SET module = 'sys_scheduler', path = REPLACE(path, 'sys022/', 'sys_scheduler/') WHERE module = 'sys022';
UPDATE sys026params SET module = 'sys_scheduler', param_key = REPLACE(param_key, 'sys022.', 'sys_scheduler.') WHERE module = 'sys022';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys022.', 'sys_scheduler.') WHERE param_key LIKE 'sys022.%';

COMMIT;
