-- Nang cap CSDL: doi ma module sys005 -> sys_log va cac bang sys005* -> sys_log_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval, upgrade_sys_sequence, upgrade_sys_lang, upgrade_sys_email, upgrade_sys_integration, upgrade_sys_api, upgrade_sys_scheduler, upgrade_sys_monitor. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys005operation_logs') = 1, 'RENAME TABLE sys005operation_logs TO sys_log_operation_logs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys005data_logs') = 1, 'RENAME TABLE sys005data_logs TO sys_log_data_logs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_log', code = REPLACE(code, 'sys005.', 'sys_log.') WHERE module = 'sys005';
UPDATE sys_lang_keys SET key_code = 'module.sys_log' WHERE key_code = 'module.sys005';
UPDATE sys_lang_translations SET content = REPLACE(content, 'sys005', 'sys_log') WHERE content LIKE '%sys005%';
UPDATE com001notifications SET ref_type = 'sys_log_operation_logs' WHERE ref_type = 'sys005operation_logs';
UPDATE com001notifications SET ref_type = 'sys_log_data_logs' WHERE ref_type = 'sys005data_logs';
UPDATE sys_email_messages SET ref_type = 'sys_log_operation_logs' WHERE ref_type = 'sys005operation_logs';
UPDATE sys_email_messages SET ref_type = 'sys_log_data_logs' WHERE ref_type = 'sys005data_logs';
UPDATE com003files SET ref_type = 'sys_log_operation_logs' WHERE ref_type = 'sys005operation_logs';
UPDATE com003files SET ref_type = 'sys_log_data_logs' WHERE ref_type = 'sys005data_logs';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys005', 'sys_log') WHERE ref_type LIKE 'sys005%';
UPDATE sys_email_messages SET ref_type = REPLACE(ref_type, 'sys005', 'sys_log') WHERE ref_type LIKE 'sys005%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys005', 'sys_log') WHERE ref_type LIKE 'sys005%';
UPDATE com001notifications SET source = 'sys_log' WHERE source = 'sys005';
UPDATE com001notifications SET link = CONCAT('sys_log/', SUBSTRING(link, 8)) WHERE link LIKE 'sys005/%';
UPDATE sys_email_messages SET source = 'sys_log' WHERE source = 'sys005';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'sys005/', 'sys_log/'), body_text = REPLACE(body_text, 'sys005/', 'sys_log/') WHERE body_html LIKE '%sys005/%' OR body_text LIKE '%sys005/%';
UPDATE sys_monitor_perf SET module = 'sys_log' WHERE module = 'sys005';
UPDATE sys_monitor_slow SET module = 'sys_log', path = REPLACE(path, 'sys005/', 'sys_log/') WHERE module = 'sys005';
UPDATE sys026params SET module = 'sys_log', param_key = REPLACE(param_key, 'sys005.', 'sys_log.') WHERE module = 'sys005';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys005.', 'sys_log.') WHERE param_key LIKE 'sys005.%';

COMMIT;
