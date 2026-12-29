-- Nang cap CSDL: doi ma module sys017 -> sys_cache va cac bang sys017* -> sys_cache_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval, upgrade_sys_sequence, upgrade_sys_lang, upgrade_sys_email, upgrade_sys_integration, upgrade_sys_api, upgrade_sys_scheduler, upgrade_sys_monitor, upgrade_sys_log. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys017*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys017settings') = 1, 'RENAME TABLE sys017settings TO sys_cache_settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys017namespaces') = 1, 'RENAME TABLE sys017namespaces TO sys_cache_namespaces', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys017stats') = 1, 'RENAME TABLE sys017stats TO sys_cache_stats', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys017rules') = 1, 'RENAME TABLE sys017rules TO sys_cache_rules', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys017logs') = 1, 'RENAME TABLE sys017logs TO sys_cache_logs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_cache', code = REPLACE(code, 'sys017.', 'sys_cache.') WHERE module = 'sys017';
UPDATE sys_lang_keys SET key_code = 'module.sys_cache' WHERE key_code = 'module.sys017';
UPDATE sys_lang_translations SET content = REPLACE(content, 'sys017', 'sys_cache') WHERE content LIKE '%sys017%';
UPDATE com001notifications SET ref_type = 'sys_cache_settings' WHERE ref_type = 'sys017settings';
UPDATE com001notifications SET ref_type = 'sys_cache_namespaces' WHERE ref_type = 'sys017namespaces';
UPDATE com001notifications SET ref_type = 'sys_cache_stats' WHERE ref_type = 'sys017stats';
UPDATE com001notifications SET ref_type = 'sys_cache_rules' WHERE ref_type = 'sys017rules';
UPDATE com001notifications SET ref_type = 'sys_cache_logs' WHERE ref_type = 'sys017logs';
UPDATE sys_email_messages SET ref_type = 'sys_cache_settings' WHERE ref_type = 'sys017settings';
UPDATE sys_email_messages SET ref_type = 'sys_cache_namespaces' WHERE ref_type = 'sys017namespaces';
UPDATE sys_email_messages SET ref_type = 'sys_cache_stats' WHERE ref_type = 'sys017stats';
UPDATE sys_email_messages SET ref_type = 'sys_cache_rules' WHERE ref_type = 'sys017rules';
UPDATE sys_email_messages SET ref_type = 'sys_cache_logs' WHERE ref_type = 'sys017logs';
UPDATE com003files SET ref_type = 'sys_cache_settings' WHERE ref_type = 'sys017settings';
UPDATE com003files SET ref_type = 'sys_cache_namespaces' WHERE ref_type = 'sys017namespaces';
UPDATE com003files SET ref_type = 'sys_cache_stats' WHERE ref_type = 'sys017stats';
UPDATE com003files SET ref_type = 'sys_cache_rules' WHERE ref_type = 'sys017rules';
UPDATE com003files SET ref_type = 'sys_cache_logs' WHERE ref_type = 'sys017logs';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys017', 'sys_cache') WHERE ref_type LIKE 'sys017%';
UPDATE sys_email_messages SET ref_type = REPLACE(ref_type, 'sys017', 'sys_cache') WHERE ref_type LIKE 'sys017%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys017', 'sys_cache') WHERE ref_type LIKE 'sys017%';
UPDATE com001notifications SET source = 'sys_cache' WHERE source = 'sys017';
UPDATE com001notifications SET link = CONCAT('sys_cache/', SUBSTRING(link, 8)) WHERE link LIKE 'sys017/%';
UPDATE sys_email_messages SET source = 'sys_cache' WHERE source = 'sys017';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'sys017/', 'sys_cache/'), body_text = REPLACE(body_text, 'sys017/', 'sys_cache/') WHERE body_html LIKE '%sys017/%' OR body_text LIKE '%sys017/%';
UPDATE sys_monitor_perf SET module = 'sys_cache' WHERE module = 'sys017';
UPDATE sys_monitor_slow SET module = 'sys_cache', path = REPLACE(path, 'sys017/', 'sys_cache/') WHERE module = 'sys017';
UPDATE sys026params SET module = 'sys_cache', param_key = REPLACE(param_key, 'sys017.', 'sys_cache.') WHERE module = 'sys017';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys017.', 'sys_cache.') WHERE param_key LIKE 'sys017.%';

COMMIT;
