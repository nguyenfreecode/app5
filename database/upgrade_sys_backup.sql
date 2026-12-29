-- Nang cap CSDL: doi ma module sys014 -> sys_backup va cac bang sys014* -> sys_backup_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval, upgrade_sys_sequence, upgrade_sys_lang, upgrade_sys_email, upgrade_sys_integration, upgrade_sys_api, upgrade_sys_scheduler, upgrade_sys_monitor, upgrade_sys_log, upgrade_sys_cache. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys014*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys014schedules') = 1, 'RENAME TABLE sys014schedules TO sys_backup_schedules', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys014backups') = 1, 'RENAME TABLE sys014backups TO sys_backup_backups', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys014restores') = 1, 'RENAME TABLE sys014restores TO sys_backup_restores', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_backup', code = REPLACE(code, 'sys014.', 'sys_backup.') WHERE module = 'sys014';
UPDATE sys_lang_keys SET key_code = 'module.sys_backup' WHERE key_code = 'module.sys014';
UPDATE sys_lang_translations SET content = REPLACE(content, 'sys014', 'sys_backup') WHERE content LIKE '%sys014%';
UPDATE com001notifications SET ref_type = 'sys_backup_schedules' WHERE ref_type = 'sys014schedules';
UPDATE com001notifications SET ref_type = 'sys_backup_backups' WHERE ref_type = 'sys014backups';
UPDATE com001notifications SET ref_type = 'sys_backup_restores' WHERE ref_type = 'sys014restores';
UPDATE sys_email_messages SET ref_type = 'sys_backup_schedules' WHERE ref_type = 'sys014schedules';
UPDATE sys_email_messages SET ref_type = 'sys_backup_backups' WHERE ref_type = 'sys014backups';
UPDATE sys_email_messages SET ref_type = 'sys_backup_restores' WHERE ref_type = 'sys014restores';
UPDATE com003files SET ref_type = 'sys_backup_schedules' WHERE ref_type = 'sys014schedules';
UPDATE com003files SET ref_type = 'sys_backup_backups' WHERE ref_type = 'sys014backups';
UPDATE com003files SET ref_type = 'sys_backup_restores' WHERE ref_type = 'sys014restores';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys014', 'sys_backup') WHERE ref_type LIKE 'sys014%';
UPDATE sys_email_messages SET ref_type = REPLACE(ref_type, 'sys014', 'sys_backup') WHERE ref_type LIKE 'sys014%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys014', 'sys_backup') WHERE ref_type LIKE 'sys014%';
UPDATE com001notifications SET source = 'sys_backup' WHERE source = 'sys014';
UPDATE com001notifications SET link = CONCAT('sys_backup/', SUBSTRING(link, 8)) WHERE link LIKE 'sys014/%';
UPDATE sys_email_messages SET source = 'sys_backup' WHERE source = 'sys014';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'sys014/', 'sys_backup/'), body_text = REPLACE(body_text, 'sys014/', 'sys_backup/') WHERE body_html LIKE '%sys014/%' OR body_text LIKE '%sys014/%';
UPDATE sys_monitor_perf SET module = 'sys_backup' WHERE module = 'sys014';
UPDATE sys_monitor_slow SET module = 'sys_backup', path = REPLACE(path, 'sys014/', 'sys_backup/') WHERE module = 'sys014';
UPDATE sys026params SET module = 'sys_backup', param_key = REPLACE(param_key, 'sys014.', 'sys_backup.') WHERE module = 'sys014';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys014.', 'sys_backup.') WHERE param_key LIKE 'sys014.%';

COMMIT;
