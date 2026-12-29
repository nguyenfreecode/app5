-- Nang cap CSDL: doi ma module com001 -> com_notification va cac bang com001* -> com_notification_*.
-- Chay SAU CUNG, sau tat ca cac file upgrade_sys*.sql. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Cac file nang cap cu con dung bang com001notifications: khong chay lai sau file nay.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (com001*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com001notifications') = 1, 'RENAME TABLE com001notifications TO com_notification_notifications', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com001recipients') = 1, 'RENAME TABLE com001recipients TO com_notification_recipients', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'com_notification', code = REPLACE(code, 'com001.', 'com_notification.') WHERE module = 'com001';
UPDATE sys_lang_keys SET key_code = REPLACE(key_code, 'com001', 'com_notification') WHERE key_code LIKE '%com001%';
UPDATE sys_lang_keys SET module = 'com_notification' WHERE module = 'com001';
UPDATE sys_lang_translations SET content = REPLACE(content, 'com001', 'com_notification') WHERE content LIKE '%com001%';
UPDATE com_notification_notifications SET ref_type = 'com_notification_notifications' WHERE ref_type = 'com001notifications';
UPDATE com_notification_notifications SET ref_type = 'com_notification_recipients' WHERE ref_type = 'com001recipients';
UPDATE sys_email_messages SET ref_type = 'com_notification_notifications' WHERE ref_type = 'com001notifications';
UPDATE sys_email_messages SET ref_type = 'com_notification_recipients' WHERE ref_type = 'com001recipients';
UPDATE com003files SET ref_type = 'com_notification_notifications' WHERE ref_type = 'com001notifications';
UPDATE com003files SET ref_type = 'com_notification_recipients' WHERE ref_type = 'com001recipients';
UPDATE com_notification_notifications SET source = 'com_notification' WHERE source = 'com001';
UPDATE sys_email_messages SET source = 'com_notification' WHERE source = 'com001';
UPDATE com_notification_notifications SET link = CONCAT('com_notification/', SUBSTRING(link, 8)) WHERE link LIKE 'com001/%';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'com001/', 'com_notification/'), body_text = REPLACE(body_text, 'com001/', 'com_notification/') WHERE body_html LIKE '%com001/%' OR body_text LIKE '%com001/%';
UPDATE sys_monitor_perf SET module = 'com_notification' WHERE module = 'com001';
UPDATE sys_monitor_slow SET module = 'com_notification', path = REPLACE(path, 'com001/', 'com_notification/') WHERE module = 'com001';
UPDATE sys_config_params SET module = 'com_notification', param_key = REPLACE(param_key, 'com001.', 'com_notification.') WHERE module = 'com001';
UPDATE sys_config_history SET param_key = REPLACE(param_key, 'com001.', 'com_notification.') WHERE param_key LIKE 'com001.%';

COMMIT;
