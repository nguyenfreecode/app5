-- Nang cap CSDL: doi ma module com009 -> com_template va cac bang com009* -> com_template_*.
-- Chay SAU CUNG, sau upgrade_com_document.sql. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Cac file nang cap cu con dung ten bang cu: khong chay lai sau file nay.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (com009*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com009templates') = 1, 'RENAME TABLE com009templates TO com_template_templates', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com009versions') = 1, 'RENAME TABLE com009versions TO com_template_versions', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com009contents') = 1, 'RENAME TABLE com009contents TO com_template_contents', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com009shares') = 1, 'RENAME TABLE com009shares TO com_template_shares', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com009modules') = 1, 'RENAME TABLE com009modules TO com_template_modules', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'com_template', code = REPLACE(code, 'com009.', 'com_template.') WHERE module = 'com009';
UPDATE sys_lang_keys SET key_code = REPLACE(key_code, 'com009', 'com_template') WHERE key_code LIKE '%com009%';
UPDATE sys_lang_keys SET module = 'com_template' WHERE module = 'com009';
UPDATE sys_lang_translations SET content = REPLACE(content, 'com009', 'com_template') WHERE content LIKE '%com009%';
UPDATE com_notification_notifications SET ref_type = 'com_template_templates' WHERE ref_type = 'com009templates';
UPDATE com_notification_notifications SET ref_type = 'com_template_versions' WHERE ref_type = 'com009versions';
UPDATE com_notification_notifications SET ref_type = 'com_template_contents' WHERE ref_type = 'com009contents';
UPDATE com_notification_notifications SET ref_type = 'com_template_shares' WHERE ref_type = 'com009shares';
UPDATE com_notification_notifications SET ref_type = 'com_template_modules' WHERE ref_type = 'com009modules';
UPDATE sys_email_messages SET ref_type = 'com_template_templates' WHERE ref_type = 'com009templates';
UPDATE sys_email_messages SET ref_type = 'com_template_versions' WHERE ref_type = 'com009versions';
UPDATE sys_email_messages SET ref_type = 'com_template_contents' WHERE ref_type = 'com009contents';
UPDATE sys_email_messages SET ref_type = 'com_template_shares' WHERE ref_type = 'com009shares';
UPDATE sys_email_messages SET ref_type = 'com_template_modules' WHERE ref_type = 'com009modules';
UPDATE com_file_files SET ref_type = 'com_template_templates' WHERE ref_type = 'com009templates';
UPDATE com_file_files SET ref_type = 'com_template_versions' WHERE ref_type = 'com009versions';
UPDATE com_file_files SET ref_type = 'com_template_contents' WHERE ref_type = 'com009contents';
UPDATE com_file_files SET ref_type = 'com_template_shares' WHERE ref_type = 'com009shares';
UPDATE com_file_files SET ref_type = 'com_template_modules' WHERE ref_type = 'com009modules';
UPDATE com_template_templates SET doc_type = REPLACE(doc_type, 'com009', 'com_template') WHERE doc_type LIKE '%com009%';
UPDATE sys_approval_policies SET doc_type = REPLACE(doc_type, 'com009', 'com_template') WHERE doc_type LIKE '%com009%';
UPDATE sys_approval_requests SET doc_type = REPLACE(doc_type, 'com009', 'com_template') WHERE doc_type LIKE '%com009%';
UPDATE sys_sequence_issued SET doc_type = REPLACE(doc_type, 'com009', 'com_template') WHERE doc_type LIKE '%com009%';
UPDATE sys_sequence_rules SET doc_type = REPLACE(doc_type, 'com009', 'com_template') WHERE doc_type LIKE '%com009%';
UPDATE sys_workflow_instances SET doc_type = REPLACE(doc_type, 'com009', 'com_template') WHERE doc_type LIKE '%com009%';
UPDATE sys_workflow_workflows SET doc_type = REPLACE(doc_type, 'com009', 'com_template') WHERE doc_type LIKE '%com009%';
UPDATE sys_sequence_rules SET description = REPLACE(description, 'com009', 'com_template') WHERE description LIKE '%com009%';
UPDATE com_notification_notifications SET source = 'com_template' WHERE source = 'com009';
UPDATE sys_email_messages SET source = 'com_template' WHERE source = 'com009';
UPDATE com_notification_notifications SET link = CONCAT('com_template/', SUBSTRING(link, 8)) WHERE link LIKE 'com009/%';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'com009/', 'com_template/'), body_text = REPLACE(body_text, 'com009/', 'com_template/') WHERE body_html LIKE '%com009/%' OR body_text LIKE '%com009/%';
UPDATE sys_monitor_perf SET module = 'com_template' WHERE module = 'com009';
UPDATE sys_monitor_slow SET module = 'com_template', path = REPLACE(path, 'com009/', 'com_template/') WHERE module = 'com009';
UPDATE sys_config_params SET module = 'com_template', param_key = REPLACE(param_key, 'com009.', 'com_template.') WHERE module = 'com009';
UPDATE sys_config_history SET param_key = REPLACE(param_key, 'com009.', 'com_template.') WHERE param_key LIKE 'com009.%';

COMMIT;
