-- Nang cap CSDL: doi ma module com005 -> com_report va cac bang com005* -> com_report_*.
-- Chay SAU CUNG, sau upgrade_com_search.sql. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Cac file nang cap cu con dung ten bang cu: khong chay lai sau file nay.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (com005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com005templates') = 1, 'RENAME TABLE com005templates TO com_report_templates', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com005access') = 1, 'RENAME TABLE com005access TO com_report_access', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com005runs') = 1, 'RENAME TABLE com005runs TO com_report_runs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com005settings') = 1, 'RENAME TABLE com005settings TO com_report_settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'com_report', code = REPLACE(code, 'com005.', 'com_report.') WHERE module = 'com005';
UPDATE sys_lang_keys SET key_code = REPLACE(key_code, 'com005', 'com_report') WHERE key_code LIKE '%com005%';
UPDATE sys_lang_keys SET module = 'com_report' WHERE module = 'com005';
UPDATE sys_lang_translations SET content = REPLACE(content, 'com005', 'com_report') WHERE content LIKE '%com005%';
UPDATE com_notification_notifications SET ref_type = 'com_report_templates' WHERE ref_type = 'com005templates';
UPDATE com_notification_notifications SET ref_type = 'com_report_access' WHERE ref_type = 'com005access';
UPDATE com_notification_notifications SET ref_type = 'com_report_runs' WHERE ref_type = 'com005runs';
UPDATE com_notification_notifications SET ref_type = 'com_report_settings' WHERE ref_type = 'com005settings';
UPDATE sys_email_messages SET ref_type = 'com_report_templates' WHERE ref_type = 'com005templates';
UPDATE sys_email_messages SET ref_type = 'com_report_access' WHERE ref_type = 'com005access';
UPDATE sys_email_messages SET ref_type = 'com_report_runs' WHERE ref_type = 'com005runs';
UPDATE sys_email_messages SET ref_type = 'com_report_settings' WHERE ref_type = 'com005settings';
UPDATE com_file_files SET ref_type = 'com_report_templates' WHERE ref_type = 'com005templates';
UPDATE com_file_files SET ref_type = 'com_report_access' WHERE ref_type = 'com005access';
UPDATE com_file_files SET ref_type = 'com_report_runs' WHERE ref_type = 'com005runs';
UPDATE com_file_files SET ref_type = 'com_report_settings' WHERE ref_type = 'com005settings';
UPDATE com_template_templates SET doc_type = REPLACE(doc_type, 'com005', 'com_report') WHERE doc_type LIKE '%com005%';
UPDATE sys_approval_policies SET doc_type = REPLACE(doc_type, 'com005', 'com_report') WHERE doc_type LIKE '%com005%';
UPDATE sys_approval_requests SET doc_type = REPLACE(doc_type, 'com005', 'com_report') WHERE doc_type LIKE '%com005%';
UPDATE sys_sequence_issued SET doc_type = REPLACE(doc_type, 'com005', 'com_report') WHERE doc_type LIKE '%com005%';
UPDATE sys_sequence_rules SET doc_type = REPLACE(doc_type, 'com005', 'com_report') WHERE doc_type LIKE '%com005%';
UPDATE sys_workflow_instances SET doc_type = REPLACE(doc_type, 'com005', 'com_report') WHERE doc_type LIKE '%com005%';
UPDATE sys_workflow_workflows SET doc_type = REPLACE(doc_type, 'com005', 'com_report') WHERE doc_type LIKE '%com005%';
UPDATE sys_sequence_rules SET description = REPLACE(description, 'com005', 'com_report') WHERE description LIKE '%com005%';
UPDATE com_notification_notifications SET source = 'com_report' WHERE source = 'com005';
UPDATE sys_email_messages SET source = 'com_report' WHERE source = 'com005';
UPDATE com_notification_notifications SET link = CONCAT('com_report/', SUBSTRING(link, 8)) WHERE link LIKE 'com005/%';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'com005/', 'com_report/'), body_text = REPLACE(body_text, 'com005/', 'com_report/') WHERE body_html LIKE '%com005/%' OR body_text LIKE '%com005/%';
UPDATE sys_monitor_perf SET module = 'com_report' WHERE module = 'com005';
UPDATE sys_monitor_slow SET module = 'com_report', path = REPLACE(path, 'com005/', 'com_report/') WHERE module = 'com005';
UPDATE sys_config_params SET module = 'com_report', param_key = REPLACE(param_key, 'com005.', 'com_report.') WHERE module = 'com005';
UPDATE sys_config_history SET param_key = REPLACE(param_key, 'com005.', 'com_report.') WHERE param_key LIKE 'com005.%';

COMMIT;
