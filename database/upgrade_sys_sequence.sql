-- Nang cap CSDL: doi ma module sys009 -> sys_sequence va cac bang sys009* -> sys_sequence_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys009counters') = 1, 'RENAME TABLE sys009counters TO sys_sequence_counters', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys009issued') = 1, 'RENAME TABLE sys009issued TO sys_sequence_issued', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys009rules') = 1, 'RENAME TABLE sys009rules TO sys_sequence_rules', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_sequence', code = REPLACE(code, 'sys009.', 'sys_sequence.') WHERE module = 'sys009';
UPDATE sys001keys SET key_code = 'module.sys_sequence' WHERE key_code = 'module.sys009';
UPDATE sys001translations SET content = REPLACE(content, 'sys009', 'sys_sequence') WHERE content LIKE '%sys009%';
UPDATE com001notifications SET ref_type = 'sys_sequence_counters' WHERE ref_type = 'sys009counters';
UPDATE com001notifications SET ref_type = 'sys_sequence_issued' WHERE ref_type = 'sys009issued';
UPDATE com001notifications SET ref_type = 'sys_sequence_rules' WHERE ref_type = 'sys009rules';
UPDATE sys013messages SET ref_type = 'sys_sequence_counters' WHERE ref_type = 'sys009counters';
UPDATE sys013messages SET ref_type = 'sys_sequence_issued' WHERE ref_type = 'sys009issued';
UPDATE sys013messages SET ref_type = 'sys_sequence_rules' WHERE ref_type = 'sys009rules';
UPDATE com003files SET ref_type = 'sys_sequence_counters' WHERE ref_type = 'sys009counters';
UPDATE com003files SET ref_type = 'sys_sequence_issued' WHERE ref_type = 'sys009issued';
UPDATE com003files SET ref_type = 'sys_sequence_rules' WHERE ref_type = 'sys009rules';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys009', 'sys_sequence') WHERE ref_type LIKE 'sys009%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys009', 'sys_sequence') WHERE ref_type LIKE 'sys009%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys009', 'sys_sequence') WHERE ref_type LIKE 'sys009%';
UPDATE com001notifications SET source = 'sys_sequence' WHERE source = 'sys009';
UPDATE com001notifications SET link = CONCAT('sys_sequence/', SUBSTRING(link, 8)) WHERE link LIKE 'sys009/%';
UPDATE sys013messages SET source = 'sys_sequence' WHERE source = 'sys009';
UPDATE sys013messages SET body_html = REPLACE(body_html, 'sys009/', 'sys_sequence/'), body_text = REPLACE(body_text, 'sys009/', 'sys_sequence/') WHERE body_html LIKE '%sys009/%' OR body_text LIKE '%sys009/%';
UPDATE sys015perf SET module = 'sys_sequence' WHERE module = 'sys009';
UPDATE sys015slow SET module = 'sys_sequence', path = REPLACE(path, 'sys009/', 'sys_sequence/') WHERE module = 'sys009';
UPDATE sys026params SET module = 'sys_sequence', param_key = REPLACE(param_key, 'sys009.', 'sys_sequence.') WHERE module = 'sys009';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys009.', 'sys_sequence.') WHERE param_key LIKE 'sys009.%';

COMMIT;
