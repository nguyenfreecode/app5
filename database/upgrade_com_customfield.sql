-- Nang cap CSDL: doi ma module com008 -> com_customfield va cac bang com008* -> com_customfield_*.
-- Chay SAU CUNG, sau upgrade_com_importexport.sql. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Cac file nang cap cu con dung ten bang cu: khong chay lai sau file nay.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (com008*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com008fields') = 1, 'RENAME TABLE com008fields TO com_customfield_fields', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com008values') = 1, 'RENAME TABLE com008values TO com_customfield_values', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'com_customfield', code = REPLACE(code, 'com008.', 'com_customfield.') WHERE module = 'com008';
UPDATE sys_lang_keys SET key_code = REPLACE(key_code, 'com008', 'com_customfield') WHERE key_code LIKE '%com008%';
UPDATE sys_lang_keys SET module = 'com_customfield' WHERE module = 'com008';
UPDATE sys_lang_translations SET content = REPLACE(content, 'com008', 'com_customfield') WHERE content LIKE '%com008%';
UPDATE com_notification_notifications SET ref_type = 'com_customfield_fields' WHERE ref_type = 'com008fields';
UPDATE com_notification_notifications SET ref_type = 'com_customfield_values' WHERE ref_type = 'com008values';
UPDATE sys_email_messages SET ref_type = 'com_customfield_fields' WHERE ref_type = 'com008fields';
UPDATE sys_email_messages SET ref_type = 'com_customfield_values' WHERE ref_type = 'com008values';
UPDATE com_file_files SET ref_type = 'com_customfield_fields' WHERE ref_type = 'com008fields';
UPDATE com_file_files SET ref_type = 'com_customfield_values' WHERE ref_type = 'com008values';
UPDATE com_template_templates SET doc_type = REPLACE(doc_type, 'com008', 'com_customfield') WHERE doc_type LIKE '%com008%';
UPDATE sys_approval_policies SET doc_type = REPLACE(doc_type, 'com008', 'com_customfield') WHERE doc_type LIKE '%com008%';
UPDATE sys_approval_requests SET doc_type = REPLACE(doc_type, 'com008', 'com_customfield') WHERE doc_type LIKE '%com008%';
UPDATE sys_sequence_issued SET doc_type = REPLACE(doc_type, 'com008', 'com_customfield') WHERE doc_type LIKE '%com008%';
UPDATE sys_sequence_rules SET doc_type = REPLACE(doc_type, 'com008', 'com_customfield') WHERE doc_type LIKE '%com008%';
UPDATE sys_workflow_instances SET doc_type = REPLACE(doc_type, 'com008', 'com_customfield') WHERE doc_type LIKE '%com008%';
UPDATE sys_workflow_workflows SET doc_type = REPLACE(doc_type, 'com008', 'com_customfield') WHERE doc_type LIKE '%com008%';
UPDATE sys_sequence_rules SET description = REPLACE(description, 'com008', 'com_customfield') WHERE description LIKE '%com008%';
UPDATE com_file_types SET description = REPLACE(description, 'com008', 'com_customfield') WHERE description LIKE '%com008%';
UPDATE com_notification_notifications SET source = 'com_customfield' WHERE source = 'com008';
UPDATE sys_email_messages SET source = 'com_customfield' WHERE source = 'com008';
UPDATE com_notification_notifications SET link = CONCAT('com_customfield/', SUBSTRING(link, 8)) WHERE link LIKE 'com008/%';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'com008/', 'com_customfield/'), body_text = REPLACE(body_text, 'com008/', 'com_customfield/') WHERE body_html LIKE '%com008/%' OR body_text LIKE '%com008/%';
UPDATE sys_monitor_perf SET module = 'com_customfield' WHERE module = 'com008';
UPDATE sys_monitor_slow SET module = 'com_customfield', path = REPLACE(path, 'com008/', 'com_customfield/') WHERE module = 'com008';
UPDATE sys_config_params SET module = 'com_customfield', param_key = REPLACE(param_key, 'com008.', 'com_customfield.') WHERE module = 'com008';
UPDATE sys_config_history SET param_key = REPLACE(param_key, 'com008.', 'com_customfield.') WHERE param_key LIKE 'com008.%';

COMMIT;
