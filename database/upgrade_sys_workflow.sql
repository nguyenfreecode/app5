-- Nang cap CSDL: doi ma module sys006 -> sys_workflow va cac bang sys006* -> sys_workflow_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys006workflows') = 1, 'RENAME TABLE sys006workflows TO sys_workflow_workflows', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys006transitions') = 1, 'RENAME TABLE sys006transitions TO sys_workflow_transitions', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys006instances') = 1, 'RENAME TABLE sys006instances TO sys_workflow_instances', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys006arrivals') = 1, 'RENAME TABLE sys006arrivals TO sys_workflow_arrivals', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys006history') = 1, 'RENAME TABLE sys006history TO sys_workflow_history', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys006steps') = 1, 'RENAME TABLE sys006steps TO sys_workflow_steps', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys006tasks') = 1, 'RENAME TABLE sys006tasks TO sys_workflow_tasks', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_workflow', code = REPLACE(code, 'sys006.', 'sys_workflow.') WHERE module = 'sys006';
UPDATE sys001keys SET key_code = 'module.sys_workflow' WHERE key_code = 'module.sys006';
UPDATE sys001translations SET content = REPLACE(content, 'sys006', 'sys_workflow') WHERE content LIKE '%sys006%';
UPDATE com001notifications SET ref_type = 'sys_workflow_workflows' WHERE ref_type = 'sys006workflows';
UPDATE com001notifications SET ref_type = 'sys_workflow_transitions' WHERE ref_type = 'sys006transitions';
UPDATE com001notifications SET ref_type = 'sys_workflow_instances' WHERE ref_type = 'sys006instances';
UPDATE com001notifications SET ref_type = 'sys_workflow_arrivals' WHERE ref_type = 'sys006arrivals';
UPDATE com001notifications SET ref_type = 'sys_workflow_history' WHERE ref_type = 'sys006history';
UPDATE com001notifications SET ref_type = 'sys_workflow_steps' WHERE ref_type = 'sys006steps';
UPDATE com001notifications SET ref_type = 'sys_workflow_tasks' WHERE ref_type = 'sys006tasks';
UPDATE sys013messages SET ref_type = 'sys_workflow_workflows' WHERE ref_type = 'sys006workflows';
UPDATE sys013messages SET ref_type = 'sys_workflow_transitions' WHERE ref_type = 'sys006transitions';
UPDATE sys013messages SET ref_type = 'sys_workflow_instances' WHERE ref_type = 'sys006instances';
UPDATE sys013messages SET ref_type = 'sys_workflow_arrivals' WHERE ref_type = 'sys006arrivals';
UPDATE sys013messages SET ref_type = 'sys_workflow_history' WHERE ref_type = 'sys006history';
UPDATE sys013messages SET ref_type = 'sys_workflow_steps' WHERE ref_type = 'sys006steps';
UPDATE sys013messages SET ref_type = 'sys_workflow_tasks' WHERE ref_type = 'sys006tasks';
UPDATE com003files SET ref_type = 'sys_workflow_workflows' WHERE ref_type = 'sys006workflows';
UPDATE com003files SET ref_type = 'sys_workflow_transitions' WHERE ref_type = 'sys006transitions';
UPDATE com003files SET ref_type = 'sys_workflow_instances' WHERE ref_type = 'sys006instances';
UPDATE com003files SET ref_type = 'sys_workflow_arrivals' WHERE ref_type = 'sys006arrivals';
UPDATE com003files SET ref_type = 'sys_workflow_history' WHERE ref_type = 'sys006history';
UPDATE com003files SET ref_type = 'sys_workflow_steps' WHERE ref_type = 'sys006steps';
UPDATE com003files SET ref_type = 'sys_workflow_tasks' WHERE ref_type = 'sys006tasks';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys006', 'sys_workflow') WHERE ref_type LIKE 'sys006%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys006', 'sys_workflow') WHERE ref_type LIKE 'sys006%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys006', 'sys_workflow') WHERE ref_type LIKE 'sys006%';
UPDATE com001notifications SET source = 'sys_workflow' WHERE source = 'sys006';
UPDATE com001notifications SET link = CONCAT('sys_workflow/', SUBSTRING(link, 8)) WHERE link LIKE 'sys006/%';
UPDATE sys013messages SET source = 'sys_workflow' WHERE source = 'sys006';
UPDATE sys013messages SET body_html = REPLACE(body_html, 'sys006/', 'sys_workflow/'), body_text = REPLACE(body_text, 'sys006/', 'sys_workflow/') WHERE body_html LIKE '%sys006/%' OR body_text LIKE '%sys006/%';
UPDATE sys015perf SET module = 'sys_workflow' WHERE module = 'sys006';
UPDATE sys015slow SET module = 'sys_workflow', path = REPLACE(path, 'sys006/', 'sys_workflow/') WHERE module = 'sys006';
UPDATE sys026params SET module = 'sys_workflow', param_key = REPLACE(param_key, 'sys006.', 'sys_workflow.') WHERE module = 'sys006';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys006.', 'sys_workflow.') WHERE param_key LIKE 'sys006.%';

COMMIT;
