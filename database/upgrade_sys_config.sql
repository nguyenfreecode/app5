-- Nang cap CSDL: doi ma module sys026 -> sys_config va cac bang sys026* -> sys_config_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval, upgrade_sys_sequence, upgrade_sys_lang, upgrade_sys_email, upgrade_sys_integration, upgrade_sys_api, upgrade_sys_scheduler, upgrade_sys_monitor, upgrade_sys_log, upgrade_sys_cache, upgrade_sys_backup, upgrade_sys_masterdata, upgrade_sys_maintenance. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys026*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys026params') = 1, 'RENAME TABLE sys026params TO sys_config_params', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys026values') = 1, 'RENAME TABLE sys026values TO sys_config_values', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys026history') = 1, 'RENAME TABLE sys026history TO sys_config_history', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_config', code = REPLACE(code, 'sys026.', 'sys_config.') WHERE module = 'sys026';
UPDATE sys_lang_keys SET key_code = 'module.sys_config' WHERE key_code = 'module.sys026';
UPDATE sys_lang_keys SET key_code = REPLACE(key_code, 'sys026', 'sys_config') WHERE key_code LIKE '%sys026%';
UPDATE sys_lang_keys SET module = 'sys_config' WHERE module = 'sys026';
UPDATE sys_config_params SET label_key = REPLACE(label_key, 'sys026.', 'sys_config.') WHERE label_key LIKE 'sys026.%';
UPDATE sys_cache_namespaces SET code = 'sys_config' WHERE code = 'sys026';
UPDATE sys_cache_stats SET ns = 'sys_config' WHERE ns = 'sys026';
UPDATE sys_lang_translations SET content = REPLACE(content, 'sys026', 'sys_config') WHERE content LIKE '%sys026%';
UPDATE com001notifications SET ref_type = 'sys_config_params' WHERE ref_type = 'sys026params';
UPDATE com001notifications SET ref_type = 'sys_config_values' WHERE ref_type = 'sys026values';
UPDATE com001notifications SET ref_type = 'sys_config_history' WHERE ref_type = 'sys026history';
UPDATE sys_email_messages SET ref_type = 'sys_config_params' WHERE ref_type = 'sys026params';
UPDATE sys_email_messages SET ref_type = 'sys_config_values' WHERE ref_type = 'sys026values';
UPDATE sys_email_messages SET ref_type = 'sys_config_history' WHERE ref_type = 'sys026history';
UPDATE com003files SET ref_type = 'sys_config_params' WHERE ref_type = 'sys026params';
UPDATE com003files SET ref_type = 'sys_config_values' WHERE ref_type = 'sys026values';
UPDATE com003files SET ref_type = 'sys_config_history' WHERE ref_type = 'sys026history';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys026', 'sys_config') WHERE ref_type LIKE 'sys026%';
UPDATE sys_email_messages SET ref_type = REPLACE(ref_type, 'sys026', 'sys_config') WHERE ref_type LIKE 'sys026%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys026', 'sys_config') WHERE ref_type LIKE 'sys026%';
UPDATE com001notifications SET source = 'sys_config' WHERE source = 'sys026';
UPDATE com001notifications SET link = CONCAT('sys_config/', SUBSTRING(link, 8)) WHERE link LIKE 'sys026/%';
UPDATE sys_email_messages SET source = 'sys_config' WHERE source = 'sys026';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'sys026/', 'sys_config/'), body_text = REPLACE(body_text, 'sys026/', 'sys_config/') WHERE body_html LIKE '%sys026/%' OR body_text LIKE '%sys026/%';
UPDATE sys_monitor_perf SET module = 'sys_config' WHERE module = 'sys026';
UPDATE sys_monitor_slow SET module = 'sys_config', path = REPLACE(path, 'sys026/', 'sys_config/') WHERE module = 'sys026';
UPDATE sys_config_params SET module = 'sys_config', param_key = REPLACE(param_key, 'sys026.', 'sys_config.') WHERE module = 'sys026';
UPDATE sys_config_history SET param_key = REPLACE(param_key, 'sys026.', 'sys_config.') WHERE param_key LIKE 'sys026.%';

COMMIT;
