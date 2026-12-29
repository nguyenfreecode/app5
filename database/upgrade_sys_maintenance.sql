-- Nang cap CSDL: doi ma module sys025 -> sys_maintenance va cac bang sys025* -> sys_maintenance_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval, upgrade_sys_sequence, upgrade_sys_lang, upgrade_sys_email, upgrade_sys_integration, upgrade_sys_api, upgrade_sys_scheduler, upgrade_sys_monitor, upgrade_sys_log, upgrade_sys_cache, upgrade_sys_backup, upgrade_sys_masterdata. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys025*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys025settings') = 1, 'RENAME TABLE sys025settings TO sys_maintenance_settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys025windows') = 1, 'RENAME TABLE sys025windows TO sys_maintenance_windows', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys025logs') = 1, 'RENAME TABLE sys025logs TO sys_maintenance_logs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_maintenance', code = REPLACE(code, 'sys025.', 'sys_maintenance.') WHERE module = 'sys025';
UPDATE sys_lang_keys SET key_code = 'module.sys_maintenance' WHERE key_code = 'module.sys025';
UPDATE sys_lang_translations SET content = REPLACE(content, 'sys025', 'sys_maintenance') WHERE content LIKE '%sys025%';
UPDATE com001notifications SET ref_type = 'sys_maintenance_settings' WHERE ref_type = 'sys025settings';
UPDATE com001notifications SET ref_type = 'sys_maintenance_windows' WHERE ref_type = 'sys025windows';
UPDATE com001notifications SET ref_type = 'sys_maintenance_logs' WHERE ref_type = 'sys025logs';
UPDATE sys_email_messages SET ref_type = 'sys_maintenance_settings' WHERE ref_type = 'sys025settings';
UPDATE sys_email_messages SET ref_type = 'sys_maintenance_windows' WHERE ref_type = 'sys025windows';
UPDATE sys_email_messages SET ref_type = 'sys_maintenance_logs' WHERE ref_type = 'sys025logs';
UPDATE com003files SET ref_type = 'sys_maintenance_settings' WHERE ref_type = 'sys025settings';
UPDATE com003files SET ref_type = 'sys_maintenance_windows' WHERE ref_type = 'sys025windows';
UPDATE com003files SET ref_type = 'sys_maintenance_logs' WHERE ref_type = 'sys025logs';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys025', 'sys_maintenance') WHERE ref_type LIKE 'sys025%';
UPDATE sys_email_messages SET ref_type = REPLACE(ref_type, 'sys025', 'sys_maintenance') WHERE ref_type LIKE 'sys025%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys025', 'sys_maintenance') WHERE ref_type LIKE 'sys025%';
UPDATE com001notifications SET source = 'sys_maintenance' WHERE source = 'sys025';
UPDATE com001notifications SET link = CONCAT('sys_maintenance/', SUBSTRING(link, 8)) WHERE link LIKE 'sys025/%';
UPDATE sys_email_messages SET source = 'sys_maintenance' WHERE source = 'sys025';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'sys025/', 'sys_maintenance/'), body_text = REPLACE(body_text, 'sys025/', 'sys_maintenance/') WHERE body_html LIKE '%sys025/%' OR body_text LIKE '%sys025/%';
UPDATE sys_monitor_perf SET module = 'sys_maintenance' WHERE module = 'sys025';
UPDATE sys_monitor_slow SET module = 'sys_maintenance', path = REPLACE(path, 'sys025/', 'sys_maintenance/') WHERE module = 'sys025';
UPDATE sys026params SET module = 'sys_maintenance', param_key = REPLACE(param_key, 'sys025.', 'sys_maintenance.') WHERE module = 'sys025';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys025.', 'sys_maintenance.') WHERE param_key LIKE 'sys025.%';

COMMIT;
