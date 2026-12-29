-- Nang cap CSDL: doi ma module sys013 -> sys_email va cac bang sys013* -> sys_email_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval, upgrade_sys_sequence, upgrade_sys_lang. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys013template_langs') = 1, 'RENAME TABLE sys013template_langs TO sys_email_template_langs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys013templates') = 1, 'RENAME TABLE sys013templates TO sys_email_templates', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys013accounts') = 1, 'RENAME TABLE sys013accounts TO sys_email_accounts', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys013attempts') = 1, 'RENAME TABLE sys013attempts TO sys_email_attempts', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys013batches') = 1, 'RENAME TABLE sys013batches TO sys_email_batches', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys013messages') = 1, 'RENAME TABLE sys013messages TO sys_email_messages', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys013settings') = 1, 'RENAME TABLE sys013settings TO sys_email_settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_email', code = REPLACE(code, 'sys013.', 'sys_email.') WHERE module = 'sys013';
UPDATE sys_lang_keys SET key_code = 'module.sys_email' WHERE key_code = 'module.sys013';
UPDATE sys_lang_translations SET content = REPLACE(content, 'sys013', 'sys_email') WHERE content LIKE '%sys013%';
UPDATE com001notifications SET ref_type = 'sys_email_template_langs' WHERE ref_type = 'sys013template_langs';
UPDATE com001notifications SET ref_type = 'sys_email_templates' WHERE ref_type = 'sys013templates';
UPDATE com001notifications SET ref_type = 'sys_email_accounts' WHERE ref_type = 'sys013accounts';
UPDATE com001notifications SET ref_type = 'sys_email_attempts' WHERE ref_type = 'sys013attempts';
UPDATE com001notifications SET ref_type = 'sys_email_batches' WHERE ref_type = 'sys013batches';
UPDATE com001notifications SET ref_type = 'sys_email_messages' WHERE ref_type = 'sys013messages';
UPDATE com001notifications SET ref_type = 'sys_email_settings' WHERE ref_type = 'sys013settings';
UPDATE sys_email_messages SET ref_type = 'sys_email_template_langs' WHERE ref_type = 'sys013template_langs';
UPDATE sys_email_messages SET ref_type = 'sys_email_templates' WHERE ref_type = 'sys013templates';
UPDATE sys_email_messages SET ref_type = 'sys_email_accounts' WHERE ref_type = 'sys013accounts';
UPDATE sys_email_messages SET ref_type = 'sys_email_attempts' WHERE ref_type = 'sys013attempts';
UPDATE sys_email_messages SET ref_type = 'sys_email_batches' WHERE ref_type = 'sys013batches';
UPDATE sys_email_messages SET ref_type = 'sys_email_messages' WHERE ref_type = 'sys013messages';
UPDATE sys_email_messages SET ref_type = 'sys_email_settings' WHERE ref_type = 'sys013settings';
UPDATE com003files SET ref_type = 'sys_email_template_langs' WHERE ref_type = 'sys013template_langs';
UPDATE com003files SET ref_type = 'sys_email_templates' WHERE ref_type = 'sys013templates';
UPDATE com003files SET ref_type = 'sys_email_accounts' WHERE ref_type = 'sys013accounts';
UPDATE com003files SET ref_type = 'sys_email_attempts' WHERE ref_type = 'sys013attempts';
UPDATE com003files SET ref_type = 'sys_email_batches' WHERE ref_type = 'sys013batches';
UPDATE com003files SET ref_type = 'sys_email_messages' WHERE ref_type = 'sys013messages';
UPDATE com003files SET ref_type = 'sys_email_settings' WHERE ref_type = 'sys013settings';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys013', 'sys_email') WHERE ref_type LIKE 'sys013%';
UPDATE sys_email_messages SET ref_type = REPLACE(ref_type, 'sys013', 'sys_email') WHERE ref_type LIKE 'sys013%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys013', 'sys_email') WHERE ref_type LIKE 'sys013%';
UPDATE com001notifications SET source = 'sys_email' WHERE source = 'sys013';
UPDATE com001notifications SET link = CONCAT('sys_email/', SUBSTRING(link, 8)) WHERE link LIKE 'sys013/%';
UPDATE sys_email_messages SET source = 'sys_email' WHERE source = 'sys013';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'sys013/', 'sys_email/'), body_text = REPLACE(body_text, 'sys013/', 'sys_email/') WHERE body_html LIKE '%sys013/%' OR body_text LIKE '%sys013/%';
UPDATE sys015perf SET module = 'sys_email' WHERE module = 'sys013';
UPDATE sys015slow SET module = 'sys_email', path = REPLACE(path, 'sys013/', 'sys_email/') WHERE module = 'sys013';
UPDATE sys026params SET module = 'sys_email', param_key = REPLACE(param_key, 'sys013.', 'sys_email.') WHERE module = 'sys013';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys013.', 'sys_email.') WHERE param_key LIKE 'sys013.%';

COMMIT;
