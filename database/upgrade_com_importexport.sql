-- Nang cap CSDL: doi ma module com007 -> com_importexport va cac bang com007* -> com_importexport_*.
-- Chay SAU CUNG, sau upgrade_com_report.sql. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Cac file nang cap cu con dung ten bang cu: khong chay lai sau file nay.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (com007*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com007job_rows') = 1, 'RENAME TABLE com007job_rows TO com_importexport_job_rows', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com007jobs') = 1, 'RENAME TABLE com007jobs TO com_importexport_jobs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'com_importexport', code = REPLACE(code, 'com007.', 'com_importexport.') WHERE module = 'com007';
UPDATE sys_lang_keys SET key_code = REPLACE(key_code, 'com007', 'com_importexport') WHERE key_code LIKE '%com007%';
UPDATE sys_lang_keys SET module = 'com_importexport' WHERE module = 'com007';
UPDATE sys_lang_translations SET content = REPLACE(content, 'com007', 'com_importexport') WHERE content LIKE '%com007%';
UPDATE com_notification_notifications SET ref_type = 'com_importexport_job_rows' WHERE ref_type = 'com007job_rows';
UPDATE com_notification_notifications SET ref_type = 'com_importexport_jobs' WHERE ref_type = 'com007jobs';
UPDATE sys_email_messages SET ref_type = 'com_importexport_job_rows' WHERE ref_type = 'com007job_rows';
UPDATE sys_email_messages SET ref_type = 'com_importexport_jobs' WHERE ref_type = 'com007jobs';
UPDATE com_file_files SET ref_type = 'com_importexport_job_rows' WHERE ref_type = 'com007job_rows';
UPDATE com_file_files SET ref_type = 'com_importexport_jobs' WHERE ref_type = 'com007jobs';
UPDATE com_template_templates SET doc_type = REPLACE(doc_type, 'com007', 'com_importexport') WHERE doc_type LIKE '%com007%';
UPDATE sys_approval_policies SET doc_type = REPLACE(doc_type, 'com007', 'com_importexport') WHERE doc_type LIKE '%com007%';
UPDATE sys_approval_requests SET doc_type = REPLACE(doc_type, 'com007', 'com_importexport') WHERE doc_type LIKE '%com007%';
UPDATE sys_sequence_issued SET doc_type = REPLACE(doc_type, 'com007', 'com_importexport') WHERE doc_type LIKE '%com007%';
UPDATE sys_sequence_rules SET doc_type = REPLACE(doc_type, 'com007', 'com_importexport') WHERE doc_type LIKE '%com007%';
UPDATE sys_workflow_instances SET doc_type = REPLACE(doc_type, 'com007', 'com_importexport') WHERE doc_type LIKE '%com007%';
UPDATE sys_workflow_workflows SET doc_type = REPLACE(doc_type, 'com007', 'com_importexport') WHERE doc_type LIKE '%com007%';
UPDATE sys_sequence_rules SET description = REPLACE(description, 'com007', 'com_importexport') WHERE description LIKE '%com007%';
UPDATE com_file_types SET description = REPLACE(description, 'com007', 'com_importexport') WHERE description LIKE '%com007%';
UPDATE com_notification_notifications SET source = 'com_importexport' WHERE source = 'com007';
UPDATE sys_email_messages SET source = 'com_importexport' WHERE source = 'com007';
UPDATE com_notification_notifications SET link = CONCAT('com_importexport/', SUBSTRING(link, 8)) WHERE link LIKE 'com007/%';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'com007/', 'com_importexport/'), body_text = REPLACE(body_text, 'com007/', 'com_importexport/') WHERE body_html LIKE '%com007/%' OR body_text LIKE '%com007/%';
UPDATE sys_monitor_perf SET module = 'com_importexport' WHERE module = 'com007';
UPDATE sys_monitor_slow SET module = 'com_importexport', path = REPLACE(path, 'com007/', 'com_importexport/') WHERE module = 'com007';
UPDATE sys_config_params SET module = 'com_importexport', param_key = REPLACE(param_key, 'com007.', 'com_importexport.') WHERE module = 'com007';
UPDATE sys_config_history SET param_key = REPLACE(param_key, 'com007.', 'com_importexport.') WHERE param_key LIKE 'com007.%';

COMMIT;
