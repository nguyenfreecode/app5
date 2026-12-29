-- Nang cap CSDL: doi ma module com006 -> com_ai va cac bang com006* -> com_ai_*.
-- Chay SAU CUNG, sau upgrade_com_customfield.sql. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Cac file nang cap cu con dung ten bang cu: khong chay lai sau file nay.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (com006*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com006conversations') = 1, 'RENAME TABLE com006conversations TO com_ai_conversations', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com006docs') = 1, 'RENAME TABLE com006docs TO com_ai_docs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com006messages') = 1, 'RENAME TABLE com006messages TO com_ai_messages', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com006model_roles') = 1, 'RENAME TABLE com006model_roles TO com_ai_model_roles', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com006models') = 1, 'RENAME TABLE com006models TO com_ai_models', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com006quotas') = 1, 'RENAME TABLE com006quotas TO com_ai_quotas', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com006schemas') = 1, 'RENAME TABLE com006schemas TO com_ai_schemas', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com006settings') = 1, 'RENAME TABLE com006settings TO com_ai_settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com006usage') = 1, 'RENAME TABLE com006usage TO com_ai_usage', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'com_ai', code = REPLACE(code, 'com006.', 'com_ai.') WHERE module = 'com006';
UPDATE sys_lang_keys SET key_code = REPLACE(key_code, 'com006', 'com_ai') WHERE key_code LIKE '%com006%';
UPDATE sys_lang_keys SET module = 'com_ai' WHERE module = 'com006';
UPDATE sys_lang_translations SET content = REPLACE(content, 'com006', 'com_ai') WHERE content LIKE '%com006%';
UPDATE com_notification_notifications SET ref_type = 'com_ai_conversations' WHERE ref_type = 'com006conversations';
UPDATE com_notification_notifications SET ref_type = 'com_ai_docs' WHERE ref_type = 'com006docs';
UPDATE com_notification_notifications SET ref_type = 'com_ai_messages' WHERE ref_type = 'com006messages';
UPDATE com_notification_notifications SET ref_type = 'com_ai_model_roles' WHERE ref_type = 'com006model_roles';
UPDATE com_notification_notifications SET ref_type = 'com_ai_models' WHERE ref_type = 'com006models';
UPDATE com_notification_notifications SET ref_type = 'com_ai_quotas' WHERE ref_type = 'com006quotas';
UPDATE com_notification_notifications SET ref_type = 'com_ai_schemas' WHERE ref_type = 'com006schemas';
UPDATE com_notification_notifications SET ref_type = 'com_ai_settings' WHERE ref_type = 'com006settings';
UPDATE com_notification_notifications SET ref_type = 'com_ai_usage' WHERE ref_type = 'com006usage';
UPDATE sys_email_messages SET ref_type = 'com_ai_conversations' WHERE ref_type = 'com006conversations';
UPDATE sys_email_messages SET ref_type = 'com_ai_docs' WHERE ref_type = 'com006docs';
UPDATE sys_email_messages SET ref_type = 'com_ai_messages' WHERE ref_type = 'com006messages';
UPDATE sys_email_messages SET ref_type = 'com_ai_model_roles' WHERE ref_type = 'com006model_roles';
UPDATE sys_email_messages SET ref_type = 'com_ai_models' WHERE ref_type = 'com006models';
UPDATE sys_email_messages SET ref_type = 'com_ai_quotas' WHERE ref_type = 'com006quotas';
UPDATE sys_email_messages SET ref_type = 'com_ai_schemas' WHERE ref_type = 'com006schemas';
UPDATE sys_email_messages SET ref_type = 'com_ai_settings' WHERE ref_type = 'com006settings';
UPDATE sys_email_messages SET ref_type = 'com_ai_usage' WHERE ref_type = 'com006usage';
UPDATE com_file_files SET ref_type = 'com_ai_conversations' WHERE ref_type = 'com006conversations';
UPDATE com_file_files SET ref_type = 'com_ai_docs' WHERE ref_type = 'com006docs';
UPDATE com_file_files SET ref_type = 'com_ai_messages' WHERE ref_type = 'com006messages';
UPDATE com_file_files SET ref_type = 'com_ai_model_roles' WHERE ref_type = 'com006model_roles';
UPDATE com_file_files SET ref_type = 'com_ai_models' WHERE ref_type = 'com006models';
UPDATE com_file_files SET ref_type = 'com_ai_quotas' WHERE ref_type = 'com006quotas';
UPDATE com_file_files SET ref_type = 'com_ai_schemas' WHERE ref_type = 'com006schemas';
UPDATE com_file_files SET ref_type = 'com_ai_settings' WHERE ref_type = 'com006settings';
UPDATE com_file_files SET ref_type = 'com_ai_usage' WHERE ref_type = 'com006usage';
UPDATE com_template_templates SET doc_type = REPLACE(doc_type, 'com006', 'com_ai') WHERE doc_type LIKE '%com006%';
UPDATE sys_approval_policies SET doc_type = REPLACE(doc_type, 'com006', 'com_ai') WHERE doc_type LIKE '%com006%';
UPDATE sys_approval_requests SET doc_type = REPLACE(doc_type, 'com006', 'com_ai') WHERE doc_type LIKE '%com006%';
UPDATE sys_sequence_issued SET doc_type = REPLACE(doc_type, 'com006', 'com_ai') WHERE doc_type LIKE '%com006%';
UPDATE sys_sequence_rules SET doc_type = REPLACE(doc_type, 'com006', 'com_ai') WHERE doc_type LIKE '%com006%';
UPDATE sys_workflow_instances SET doc_type = REPLACE(doc_type, 'com006', 'com_ai') WHERE doc_type LIKE '%com006%';
UPDATE sys_workflow_workflows SET doc_type = REPLACE(doc_type, 'com006', 'com_ai') WHERE doc_type LIKE '%com006%';
UPDATE sys_sequence_rules SET description = REPLACE(description, 'com006', 'com_ai') WHERE description LIKE '%com006%';
UPDATE com_file_types SET description = REPLACE(description, 'com006', 'com_ai') WHERE description LIKE '%com006%';
UPDATE com_notification_notifications SET source = 'com_ai' WHERE source = 'com006';
UPDATE sys_email_messages SET source = 'com_ai' WHERE source = 'com006';
UPDATE com_notification_notifications SET link = CONCAT('com_ai/', SUBSTRING(link, 8)) WHERE link LIKE 'com006/%';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'com006/', 'com_ai/'), body_text = REPLACE(body_text, 'com006/', 'com_ai/') WHERE body_html LIKE '%com006/%' OR body_text LIKE '%com006/%';
UPDATE sys_monitor_perf SET module = 'com_ai' WHERE module = 'com006';
UPDATE sys_monitor_slow SET module = 'com_ai', path = REPLACE(path, 'com006/', 'com_ai/') WHERE module = 'com006';
UPDATE sys_config_params SET module = 'com_ai', param_key = REPLACE(param_key, 'com006.', 'com_ai.') WHERE module = 'com006';
UPDATE sys_config_history SET param_key = REPLACE(param_key, 'com006.', 'com_ai.') WHERE param_key LIKE 'com006.%';

COMMIT;
