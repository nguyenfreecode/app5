-- Nang cap CSDL: doi ma module com003 -> com_file va cac bang com003* -> com_file_*.
-- Chay SAU CUNG, sau tat ca cac file upgrade_sys*.sql va upgrade_com_notification.sql. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Cac file nang cap cu con dung bang com003files: khong chay lai sau file nay.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (com003*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com003types') = 1, 'RENAME TABLE com003types TO com_file_types', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com003files') = 1, 'RENAME TABLE com003files TO com_file_files', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com003acl') = 1, 'RENAME TABLE com003acl TO com_file_acl', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com003access_logs') = 1, 'RENAME TABLE com003access_logs TO com_file_access_logs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'com_file', code = REPLACE(code, 'com003.', 'com_file.') WHERE module = 'com003';
UPDATE sys_lang_keys SET key_code = REPLACE(key_code, 'com003', 'com_file') WHERE key_code LIKE '%com003%';
UPDATE sys_lang_keys SET module = 'com_file' WHERE module = 'com003';
UPDATE sys_lang_translations SET content = REPLACE(content, 'com003', 'com_file') WHERE content LIKE '%com003%';
UPDATE com_notification_notifications SET ref_type = 'com_file_types' WHERE ref_type = 'com003types';
UPDATE com_notification_notifications SET ref_type = 'com_file_files' WHERE ref_type = 'com003files';
UPDATE com_notification_notifications SET ref_type = 'com_file_acl' WHERE ref_type = 'com003acl';
UPDATE com_notification_notifications SET ref_type = 'com_file_access_logs' WHERE ref_type = 'com003access_logs';
UPDATE sys_email_messages SET ref_type = 'com_file_types' WHERE ref_type = 'com003types';
UPDATE sys_email_messages SET ref_type = 'com_file_files' WHERE ref_type = 'com003files';
UPDATE sys_email_messages SET ref_type = 'com_file_acl' WHERE ref_type = 'com003acl';
UPDATE sys_email_messages SET ref_type = 'com_file_access_logs' WHERE ref_type = 'com003access_logs';
UPDATE com_file_files SET ref_type = 'com_file_types' WHERE ref_type = 'com003types';
UPDATE com_file_files SET ref_type = 'com_file_files' WHERE ref_type = 'com003files';
UPDATE com_file_files SET ref_type = 'com_file_acl' WHERE ref_type = 'com003acl';
UPDATE com_file_files SET ref_type = 'com_file_access_logs' WHERE ref_type = 'com003access_logs';
UPDATE com_notification_notifications SET source = 'com_file' WHERE source = 'com003';
UPDATE sys_email_messages SET source = 'com_file' WHERE source = 'com003';
UPDATE com_notification_notifications SET link = CONCAT('com_file/', SUBSTRING(link, 8)) WHERE link LIKE 'com003/%';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'com003/', 'com_file/'), body_text = REPLACE(body_text, 'com003/', 'com_file/') WHERE body_html LIKE '%com003/%' OR body_text LIKE '%com003/%';
UPDATE sys_monitor_perf SET module = 'com_file' WHERE module = 'com003';
UPDATE sys_monitor_slow SET module = 'com_file', path = REPLACE(path, 'com003/', 'com_file/') WHERE module = 'com003';
UPDATE sys_config_params SET module = 'com_file', param_key = REPLACE(param_key, 'com003.', 'com_file.') WHERE module = 'com003';
UPDATE sys_config_history SET param_key = REPLACE(param_key, 'com003.', 'com_file.') WHERE param_key LIKE 'com003.%';

COMMIT;
