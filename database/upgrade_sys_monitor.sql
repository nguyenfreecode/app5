-- Nang cap CSDL: doi ma module sys015 -> sys_monitor va cac bang sys015* -> sys_monitor_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval, upgrade_sys_sequence, upgrade_sys_lang, upgrade_sys_email, upgrade_sys_integration, upgrade_sys_api, upgrade_sys_scheduler. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys015settings') = 1, 'RENAME TABLE sys015settings TO sys_monitor_settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys015metrics') = 1, 'RENAME TABLE sys015metrics TO sys_monitor_metrics', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys015perf') = 1, 'RENAME TABLE sys015perf TO sys_monitor_perf', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys015slow') = 1, 'RENAME TABLE sys015slow TO sys_monitor_slow', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys015checks') = 1, 'RENAME TABLE sys015checks TO sys_monitor_checks', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys015incidents') = 1, 'RENAME TABLE sys015incidents TO sys_monitor_incidents', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_monitor', code = REPLACE(code, 'sys015.', 'sys_monitor.') WHERE module = 'sys015';
UPDATE sys_lang_keys SET key_code = 'module.sys_monitor' WHERE key_code = 'module.sys015';
UPDATE sys_lang_translations SET content = REPLACE(content, 'sys015', 'sys_monitor') WHERE content LIKE '%sys015%';
UPDATE com001notifications SET ref_type = 'sys_monitor_settings' WHERE ref_type = 'sys015settings';
UPDATE com001notifications SET ref_type = 'sys_monitor_metrics' WHERE ref_type = 'sys015metrics';
UPDATE com001notifications SET ref_type = 'sys_monitor_perf' WHERE ref_type = 'sys015perf';
UPDATE com001notifications SET ref_type = 'sys_monitor_slow' WHERE ref_type = 'sys015slow';
UPDATE com001notifications SET ref_type = 'sys_monitor_checks' WHERE ref_type = 'sys015checks';
UPDATE com001notifications SET ref_type = 'sys_monitor_incidents' WHERE ref_type = 'sys015incidents';
UPDATE sys_email_messages SET ref_type = 'sys_monitor_settings' WHERE ref_type = 'sys015settings';
UPDATE sys_email_messages SET ref_type = 'sys_monitor_metrics' WHERE ref_type = 'sys015metrics';
UPDATE sys_email_messages SET ref_type = 'sys_monitor_perf' WHERE ref_type = 'sys015perf';
UPDATE sys_email_messages SET ref_type = 'sys_monitor_slow' WHERE ref_type = 'sys015slow';
UPDATE sys_email_messages SET ref_type = 'sys_monitor_checks' WHERE ref_type = 'sys015checks';
UPDATE sys_email_messages SET ref_type = 'sys_monitor_incidents' WHERE ref_type = 'sys015incidents';
UPDATE com003files SET ref_type = 'sys_monitor_settings' WHERE ref_type = 'sys015settings';
UPDATE com003files SET ref_type = 'sys_monitor_metrics' WHERE ref_type = 'sys015metrics';
UPDATE com003files SET ref_type = 'sys_monitor_perf' WHERE ref_type = 'sys015perf';
UPDATE com003files SET ref_type = 'sys_monitor_slow' WHERE ref_type = 'sys015slow';
UPDATE com003files SET ref_type = 'sys_monitor_checks' WHERE ref_type = 'sys015checks';
UPDATE com003files SET ref_type = 'sys_monitor_incidents' WHERE ref_type = 'sys015incidents';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys015', 'sys_monitor') WHERE ref_type LIKE 'sys015%';
UPDATE sys_email_messages SET ref_type = REPLACE(ref_type, 'sys015', 'sys_monitor') WHERE ref_type LIKE 'sys015%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys015', 'sys_monitor') WHERE ref_type LIKE 'sys015%';
UPDATE com001notifications SET source = 'sys_monitor' WHERE source = 'sys015';
UPDATE com001notifications SET link = CONCAT('sys_monitor/', SUBSTRING(link, 8)) WHERE link LIKE 'sys015/%';
UPDATE sys_email_messages SET source = 'sys_monitor' WHERE source = 'sys015';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'sys015/', 'sys_monitor/'), body_text = REPLACE(body_text, 'sys015/', 'sys_monitor/') WHERE body_html LIKE '%sys015/%' OR body_text LIKE '%sys015/%';
UPDATE sys_monitor_perf SET module = 'sys_monitor' WHERE module = 'sys015';
UPDATE sys_monitor_slow SET module = 'sys_monitor', path = REPLACE(path, 'sys015/', 'sys_monitor/') WHERE module = 'sys015';
UPDATE sys026params SET module = 'sys_monitor', param_key = REPLACE(param_key, 'sys015.', 'sys_monitor.') WHERE module = 'sys015';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys015.', 'sys_monitor.') WHERE param_key LIKE 'sys015.%';

COMMIT;
