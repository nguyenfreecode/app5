-- Nang cap CSDL: doi ma module com004 -> com_document va cac bang com004* -> com_document_*.
-- Chay SAU CUNG, sau upgrade_com_file.sql. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Cac file nang cap cu con dung ten bang cu: khong chay lai sau file nay.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (com004*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com004categories') = 1, 'RENAME TABLE com004categories TO com_document_categories', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com004documents') = 1, 'RENAME TABLE com004documents TO com_document_documents', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com004versions') = 1, 'RENAME TABLE com004versions TO com_document_versions', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com004acl') = 1, 'RENAME TABLE com004acl TO com_document_acl', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'com004history') = 1, 'RENAME TABLE com004history TO com_document_history', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'com_document', code = REPLACE(code, 'com004.', 'com_document.') WHERE module = 'com004';
UPDATE sys_lang_keys SET key_code = REPLACE(key_code, 'com004', 'com_document') WHERE key_code LIKE '%com004%';
UPDATE sys_lang_keys SET module = 'com_document' WHERE module = 'com004';
UPDATE sys_lang_translations SET content = REPLACE(content, 'com004', 'com_document') WHERE content LIKE '%com004%';
UPDATE com_notification_notifications SET ref_type = 'com_document_categories' WHERE ref_type = 'com004categories';
UPDATE com_notification_notifications SET ref_type = 'com_document_documents' WHERE ref_type = 'com004documents';
UPDATE com_notification_notifications SET ref_type = 'com_document_versions' WHERE ref_type = 'com004versions';
UPDATE com_notification_notifications SET ref_type = 'com_document_acl' WHERE ref_type = 'com004acl';
UPDATE com_notification_notifications SET ref_type = 'com_document_history' WHERE ref_type = 'com004history';
UPDATE sys_email_messages SET ref_type = 'com_document_categories' WHERE ref_type = 'com004categories';
UPDATE sys_email_messages SET ref_type = 'com_document_documents' WHERE ref_type = 'com004documents';
UPDATE sys_email_messages SET ref_type = 'com_document_versions' WHERE ref_type = 'com004versions';
UPDATE sys_email_messages SET ref_type = 'com_document_acl' WHERE ref_type = 'com004acl';
UPDATE sys_email_messages SET ref_type = 'com_document_history' WHERE ref_type = 'com004history';
UPDATE com_file_files SET ref_type = 'com_document_categories' WHERE ref_type = 'com004categories';
UPDATE com_file_files SET ref_type = 'com_document_documents' WHERE ref_type = 'com004documents';
UPDATE com_file_files SET ref_type = 'com_document_versions' WHERE ref_type = 'com004versions';
UPDATE com_file_files SET ref_type = 'com_document_acl' WHERE ref_type = 'com004acl';
UPDATE com_file_files SET ref_type = 'com_document_history' WHERE ref_type = 'com004history';
UPDATE com009templates SET doc_type = REPLACE(doc_type, 'com004', 'com_document') WHERE doc_type LIKE '%com004%';
UPDATE sys_approval_policies SET doc_type = REPLACE(doc_type, 'com004', 'com_document') WHERE doc_type LIKE '%com004%';
UPDATE sys_approval_requests SET doc_type = REPLACE(doc_type, 'com004', 'com_document') WHERE doc_type LIKE '%com004%';
UPDATE sys_sequence_issued SET doc_type = REPLACE(doc_type, 'com004', 'com_document') WHERE doc_type LIKE '%com004%';
UPDATE sys_sequence_rules SET doc_type = REPLACE(doc_type, 'com004', 'com_document') WHERE doc_type LIKE '%com004%';
UPDATE sys_workflow_instances SET doc_type = REPLACE(doc_type, 'com004', 'com_document') WHERE doc_type LIKE '%com004%';
UPDATE sys_workflow_workflows SET doc_type = REPLACE(doc_type, 'com004', 'com_document') WHERE doc_type LIKE '%com004%';
UPDATE sys_sequence_rules SET description = REPLACE(description, 'com004', 'com_document') WHERE description LIKE '%com004%';
UPDATE com_notification_notifications SET source = 'com_document' WHERE source = 'com004';
UPDATE sys_email_messages SET source = 'com_document' WHERE source = 'com004';
UPDATE com_notification_notifications SET link = CONCAT('com_document/', SUBSTRING(link, 8)) WHERE link LIKE 'com004/%';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'com004/', 'com_document/'), body_text = REPLACE(body_text, 'com004/', 'com_document/') WHERE body_html LIKE '%com004/%' OR body_text LIKE '%com004/%';
UPDATE sys_monitor_perf SET module = 'com_document' WHERE module = 'com004';
UPDATE sys_monitor_slow SET module = 'com_document', path = REPLACE(path, 'com004/', 'com_document/') WHERE module = 'com004';
UPDATE sys_config_params SET module = 'com_document', param_key = REPLACE(param_key, 'com004.', 'com_document.') WHERE module = 'com004';
UPDATE sys_config_history SET param_key = REPLACE(param_key, 'com004.', 'com_document.') WHERE param_key LIKE 'com004.%';

COMMIT;
