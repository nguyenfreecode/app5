-- Nang cap CSDL: doi ma module sys001 -> sys_lang va cac bang sys001* -> sys_lang_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval, upgrade_sys_sequence. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys001translations') = 1, 'RENAME TABLE sys001translations TO sys_lang_translations', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys001languages') = 1, 'RENAME TABLE sys001languages TO sys_lang_languages', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys001keys') = 1, 'RENAME TABLE sys001keys TO sys_lang_keys', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_lang', code = REPLACE(code, 'sys001.', 'sys_lang.') WHERE module = 'sys001';
UPDATE sys_lang_keys SET key_code = 'module.sys_lang' WHERE key_code = 'module.sys001';
UPDATE sys_lang_translations SET content = REPLACE(content, 'sys001', 'sys_lang') WHERE content LIKE '%sys001%';
UPDATE com001notifications SET ref_type = 'sys_lang_translations' WHERE ref_type = 'sys001translations';
UPDATE com001notifications SET ref_type = 'sys_lang_languages' WHERE ref_type = 'sys001languages';
UPDATE com001notifications SET ref_type = 'sys_lang_keys' WHERE ref_type = 'sys001keys';
UPDATE sys013messages SET ref_type = 'sys_lang_translations' WHERE ref_type = 'sys001translations';
UPDATE sys013messages SET ref_type = 'sys_lang_languages' WHERE ref_type = 'sys001languages';
UPDATE sys013messages SET ref_type = 'sys_lang_keys' WHERE ref_type = 'sys001keys';
UPDATE com003files SET ref_type = 'sys_lang_translations' WHERE ref_type = 'sys001translations';
UPDATE com003files SET ref_type = 'sys_lang_languages' WHERE ref_type = 'sys001languages';
UPDATE com003files SET ref_type = 'sys_lang_keys' WHERE ref_type = 'sys001keys';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys001', 'sys_lang') WHERE ref_type LIKE 'sys001%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys001', 'sys_lang') WHERE ref_type LIKE 'sys001%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys001', 'sys_lang') WHERE ref_type LIKE 'sys001%';
UPDATE com001notifications SET source = 'sys_lang' WHERE source = 'sys001';
UPDATE com001notifications SET link = CONCAT('sys_lang/', SUBSTRING(link, 8)) WHERE link LIKE 'sys001/%';
UPDATE sys013messages SET source = 'sys_lang' WHERE source = 'sys001';
UPDATE sys013messages SET body_html = REPLACE(body_html, 'sys001/', 'sys_lang/'), body_text = REPLACE(body_text, 'sys001/', 'sys_lang/') WHERE body_html LIKE '%sys001/%' OR body_text LIKE '%sys001/%';
UPDATE sys015perf SET module = 'sys_lang' WHERE module = 'sys001';
UPDATE sys015slow SET module = 'sys_lang', path = REPLACE(path, 'sys001/', 'sys_lang/') WHERE module = 'sys001';
UPDATE sys026params SET module = 'sys_lang', param_key = REPLACE(param_key, 'sys001.', 'sys_lang.') WHERE module = 'sys001';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys001.', 'sys_lang.') WHERE param_key LIKE 'sys001.%';

COMMIT;
