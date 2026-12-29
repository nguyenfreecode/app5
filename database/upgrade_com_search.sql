-- Nang cap CSDL: doi ma module com002 -> com_search va cac bang com002* -> com_search_*.
-- Chay SAU CUNG, sau upgrade_com_template.sql. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Cac file nang cap cu con dung ten bang cu: khong chay lai sau file nay.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (com002*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com002sources') = 1, 'RENAME TABLE com002sources TO com_search_sources', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com002index') = 1, 'RENAME TABLE com002index TO com_search_index', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com002saved') = 1, 'RENAME TABLE com002saved TO com_search_saved', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com002logs') = 1, 'RENAME TABLE com002logs TO com_search_logs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com002settings') = 1, 'RENAME TABLE com002settings TO com_search_settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'com_search', code = REPLACE(code, 'com002.', 'com_search.') WHERE module = 'com002';
UPDATE sys_lang_keys SET key_code = REPLACE(key_code, 'com002', 'com_search') WHERE key_code LIKE '%com002%';
UPDATE sys_lang_keys SET module = 'com_search' WHERE module = 'com002';
UPDATE sys_lang_translations SET content = REPLACE(content, 'com002', 'com_search') WHERE content LIKE '%com002%';
UPDATE com_notification_notifications SET ref_type = 'com_search_sources' WHERE ref_type = 'com002sources';
UPDATE com_notification_notifications SET ref_type = 'com_search_index' WHERE ref_type = 'com002index';
UPDATE com_notification_notifications SET ref_type = 'com_search_saved' WHERE ref_type = 'com002saved';
UPDATE com_notification_notifications SET ref_type = 'com_search_logs' WHERE ref_type = 'com002logs';
UPDATE com_notification_notifications SET ref_type = 'com_search_settings' WHERE ref_type = 'com002settings';
UPDATE sys_email_messages SET ref_type = 'com_search_sources' WHERE ref_type = 'com002sources';
UPDATE sys_email_messages SET ref_type = 'com_search_index' WHERE ref_type = 'com002index';
UPDATE sys_email_messages SET ref_type = 'com_search_saved' WHERE ref_type = 'com002saved';
UPDATE sys_email_messages SET ref_type = 'com_search_logs' WHERE ref_type = 'com002logs';
UPDATE sys_email_messages SET ref_type = 'com_search_settings' WHERE ref_type = 'com002settings';
UPDATE com_file_files SET ref_type = 'com_search_sources' WHERE ref_type = 'com002sources';
UPDATE com_file_files SET ref_type = 'com_search_index' WHERE ref_type = 'com002index';
UPDATE com_file_files SET ref_type = 'com_search_saved' WHERE ref_type = 'com002saved';
UPDATE com_file_files SET ref_type = 'com_search_logs' WHERE ref_type = 'com002logs';
UPDATE com_file_files SET ref_type = 'com_search_settings' WHERE ref_type = 'com002settings';
UPDATE com_template_templates SET doc_type = REPLACE(doc_type, 'com002', 'com_search') WHERE doc_type LIKE '%com002%';
UPDATE sys_approval_policies SET doc_type = REPLACE(doc_type, 'com002', 'com_search') WHERE doc_type LIKE '%com002%';
UPDATE sys_approval_requests SET doc_type = REPLACE(doc_type, 'com002', 'com_search') WHERE doc_type LIKE '%com002%';
UPDATE sys_sequence_issued SET doc_type = REPLACE(doc_type, 'com002', 'com_search') WHERE doc_type LIKE '%com002%';
UPDATE sys_sequence_rules SET doc_type = REPLACE(doc_type, 'com002', 'com_search') WHERE doc_type LIKE '%com002%';
UPDATE sys_workflow_instances SET doc_type = REPLACE(doc_type, 'com002', 'com_search') WHERE doc_type LIKE '%com002%';
UPDATE sys_workflow_workflows SET doc_type = REPLACE(doc_type, 'com002', 'com_search') WHERE doc_type LIKE '%com002%';
UPDATE sys_sequence_rules SET description = REPLACE(description, 'com002', 'com_search') WHERE description LIKE '%com002%';
UPDATE com_search_saved SET query_string = REPLACE(query_string, '%2Fcom002%2F', '%2Fcom_search%2F') WHERE query_string LIKE '%com002%';
UPDATE com_notification_notifications SET source = 'com_search' WHERE source = 'com002';
UPDATE sys_email_messages SET source = 'com_search' WHERE source = 'com002';
UPDATE com_notification_notifications SET link = CONCAT('com_search/', SUBSTRING(link, 8)) WHERE link LIKE 'com002/%';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'com002/', 'com_search/'), body_text = REPLACE(body_text, 'com002/', 'com_search/') WHERE body_html LIKE '%com002/%' OR body_text LIKE '%com002/%';
UPDATE sys_monitor_perf SET module = 'com_search' WHERE module = 'com002';
UPDATE sys_monitor_slow SET module = 'com_search', path = REPLACE(path, 'com002/', 'com_search/') WHERE module = 'com002';
UPDATE sys_config_params SET module = 'com_search', param_key = REPLACE(param_key, 'com002.', 'com_search.') WHERE module = 'com002';
UPDATE sys_config_history SET param_key = REPLACE(param_key, 'com002.', 'com_search.') WHERE param_key LIKE 'com002.%';

COMMIT;
