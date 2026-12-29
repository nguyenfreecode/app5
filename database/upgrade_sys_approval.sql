-- Nang cap CSDL: doi ma module sys007 -> sys_approval va cac bang sys007* -> sys_approval_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys007policy_levels') = 1, 'RENAME TABLE sys007policy_levels TO sys_approval_policy_levels', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys007request_levels') = 1, 'RENAME TABLE sys007request_levels TO sys_approval_request_levels', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys007policies') = 1, 'RENAME TABLE sys007policies TO sys_approval_policies', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys007requests') = 1, 'RENAME TABLE sys007requests TO sys_approval_requests', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys007history') = 1, 'RENAME TABLE sys007history TO sys_approval_history', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_approval', code = REPLACE(code, 'sys007.', 'sys_approval.') WHERE module = 'sys007';
UPDATE sys001keys SET key_code = 'module.sys_approval' WHERE key_code = 'module.sys007';
UPDATE sys001translations SET content = REPLACE(content, 'sys007', 'sys_approval') WHERE content LIKE '%sys007%';
UPDATE com001notifications SET ref_type = 'sys_approval_policy_levels' WHERE ref_type = 'sys007policy_levels';
UPDATE com001notifications SET ref_type = 'sys_approval_request_levels' WHERE ref_type = 'sys007request_levels';
UPDATE com001notifications SET ref_type = 'sys_approval_policies' WHERE ref_type = 'sys007policies';
UPDATE com001notifications SET ref_type = 'sys_approval_requests' WHERE ref_type = 'sys007requests';
UPDATE com001notifications SET ref_type = 'sys_approval_history' WHERE ref_type = 'sys007history';
UPDATE sys013messages SET ref_type = 'sys_approval_policy_levels' WHERE ref_type = 'sys007policy_levels';
UPDATE sys013messages SET ref_type = 'sys_approval_request_levels' WHERE ref_type = 'sys007request_levels';
UPDATE sys013messages SET ref_type = 'sys_approval_policies' WHERE ref_type = 'sys007policies';
UPDATE sys013messages SET ref_type = 'sys_approval_requests' WHERE ref_type = 'sys007requests';
UPDATE sys013messages SET ref_type = 'sys_approval_history' WHERE ref_type = 'sys007history';
UPDATE com003files SET ref_type = 'sys_approval_policy_levels' WHERE ref_type = 'sys007policy_levels';
UPDATE com003files SET ref_type = 'sys_approval_request_levels' WHERE ref_type = 'sys007request_levels';
UPDATE com003files SET ref_type = 'sys_approval_policies' WHERE ref_type = 'sys007policies';
UPDATE com003files SET ref_type = 'sys_approval_requests' WHERE ref_type = 'sys007requests';
UPDATE com003files SET ref_type = 'sys_approval_history' WHERE ref_type = 'sys007history';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys007', 'sys_approval') WHERE ref_type LIKE 'sys007%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys007', 'sys_approval') WHERE ref_type LIKE 'sys007%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys007', 'sys_approval') WHERE ref_type LIKE 'sys007%';
UPDATE com001notifications SET source = 'sys_approval' WHERE source = 'sys007';
UPDATE com001notifications SET link = CONCAT('sys_approval/', SUBSTRING(link, 8)) WHERE link LIKE 'sys007/%';
UPDATE sys013messages SET source = 'sys_approval' WHERE source = 'sys007';
UPDATE sys013messages SET body_html = REPLACE(body_html, 'sys007/', 'sys_approval/'), body_text = REPLACE(body_text, 'sys007/', 'sys_approval/') WHERE body_html LIKE '%sys007/%' OR body_text LIKE '%sys007/%';
UPDATE sys015perf SET module = 'sys_approval' WHERE module = 'sys007';
UPDATE sys015slow SET module = 'sys_approval', path = REPLACE(path, 'sys007/', 'sys_approval/') WHERE module = 'sys007';
UPDATE sys026params SET module = 'sys_approval', param_key = REPLACE(param_key, 'sys007.', 'sys_approval.') WHERE module = 'sys007';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys007.', 'sys_approval.') WHERE param_key LIKE 'sys007.%';

COMMIT;
