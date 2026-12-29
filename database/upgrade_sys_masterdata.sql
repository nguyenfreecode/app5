-- Nang cap CSDL: doi ma module sys027 -> sys_masterdata va cac bang sys027* -> sys_masterdata_*.
-- Chay SAU CUNG, sau upgrade_sys_org, upgrade_sys_user, upgrade_sys_acl, upgrade_sys_security, upgrade_sys_workflow, upgrade_sys_approval, upgrade_sys_sequence, upgrade_sys_lang, upgrade_sys_email, upgrade_sys_integration, upgrade_sys_api, upgrade_sys_scheduler, upgrade_sys_monitor, upgrade_sys_log, upgrade_sys_cache, upgrade_sys_backup. Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys027*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys027catalog_roles') = 1, 'RENAME TABLE sys027catalog_roles TO sys_masterdata_catalog_roles', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys027catalogs') = 1, 'RENAME TABLE sys027catalogs TO sys_masterdata_catalogs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys027attrs') = 1, 'RENAME TABLE sys027attrs TO sys_masterdata_attrs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys027item_names') = 1, 'RENAME TABLE sys027item_names TO sys_masterdata_item_names', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys027items') = 1, 'RENAME TABLE sys027items TO sys_masterdata_items', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys027reltypes') = 1, 'RENAME TABLE sys027reltypes TO sys_masterdata_reltypes', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys027relations') = 1, 'RENAME TABLE sys027relations TO sys_masterdata_relations', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys_acl_permissions SET module = 'sys_masterdata', code = REPLACE(code, 'sys027.', 'sys_masterdata.') WHERE module = 'sys027';
UPDATE sys_lang_keys SET key_code = 'module.sys_masterdata' WHERE key_code = 'module.sys027';
UPDATE sys_lang_keys SET key_code = REPLACE(key_code, 'sys027', 'sys_masterdata') WHERE key_code LIKE '%sys027%';
UPDATE sys_lang_keys SET module = 'sys_masterdata' WHERE module = 'sys027';
UPDATE sys_cache_namespaces SET code = 'sys_masterdata' WHERE code = 'sys027';
UPDATE sys_cache_stats SET ns = 'sys_masterdata' WHERE ns = 'sys027';
UPDATE sys_lang_translations SET content = REPLACE(content, 'sys027', 'sys_masterdata') WHERE content LIKE '%sys027%';
UPDATE com001notifications SET ref_type = 'sys_masterdata_catalog_roles' WHERE ref_type = 'sys027catalog_roles';
UPDATE com001notifications SET ref_type = 'sys_masterdata_catalogs' WHERE ref_type = 'sys027catalogs';
UPDATE com001notifications SET ref_type = 'sys_masterdata_attrs' WHERE ref_type = 'sys027attrs';
UPDATE com001notifications SET ref_type = 'sys_masterdata_item_names' WHERE ref_type = 'sys027item_names';
UPDATE com001notifications SET ref_type = 'sys_masterdata_items' WHERE ref_type = 'sys027items';
UPDATE com001notifications SET ref_type = 'sys_masterdata_reltypes' WHERE ref_type = 'sys027reltypes';
UPDATE com001notifications SET ref_type = 'sys_masterdata_relations' WHERE ref_type = 'sys027relations';
UPDATE sys_email_messages SET ref_type = 'sys_masterdata_catalog_roles' WHERE ref_type = 'sys027catalog_roles';
UPDATE sys_email_messages SET ref_type = 'sys_masterdata_catalogs' WHERE ref_type = 'sys027catalogs';
UPDATE sys_email_messages SET ref_type = 'sys_masterdata_attrs' WHERE ref_type = 'sys027attrs';
UPDATE sys_email_messages SET ref_type = 'sys_masterdata_item_names' WHERE ref_type = 'sys027item_names';
UPDATE sys_email_messages SET ref_type = 'sys_masterdata_items' WHERE ref_type = 'sys027items';
UPDATE sys_email_messages SET ref_type = 'sys_masterdata_reltypes' WHERE ref_type = 'sys027reltypes';
UPDATE sys_email_messages SET ref_type = 'sys_masterdata_relations' WHERE ref_type = 'sys027relations';
UPDATE com003files SET ref_type = 'sys_masterdata_catalog_roles' WHERE ref_type = 'sys027catalog_roles';
UPDATE com003files SET ref_type = 'sys_masterdata_catalogs' WHERE ref_type = 'sys027catalogs';
UPDATE com003files SET ref_type = 'sys_masterdata_attrs' WHERE ref_type = 'sys027attrs';
UPDATE com003files SET ref_type = 'sys_masterdata_item_names' WHERE ref_type = 'sys027item_names';
UPDATE com003files SET ref_type = 'sys_masterdata_items' WHERE ref_type = 'sys027items';
UPDATE com003files SET ref_type = 'sys_masterdata_reltypes' WHERE ref_type = 'sys027reltypes';
UPDATE com003files SET ref_type = 'sys_masterdata_relations' WHERE ref_type = 'sys027relations';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys027', 'sys_masterdata') WHERE ref_type LIKE 'sys027%';
UPDATE sys_email_messages SET ref_type = REPLACE(ref_type, 'sys027', 'sys_masterdata') WHERE ref_type LIKE 'sys027%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys027', 'sys_masterdata') WHERE ref_type LIKE 'sys027%';
UPDATE com001notifications SET source = 'sys_masterdata' WHERE source = 'sys027';
UPDATE com001notifications SET link = CONCAT('sys_masterdata/', SUBSTRING(link, 8)) WHERE link LIKE 'sys027/%';
UPDATE sys_email_messages SET source = 'sys_masterdata' WHERE source = 'sys027';
UPDATE sys_email_messages SET body_html = REPLACE(body_html, 'sys027/', 'sys_masterdata/'), body_text = REPLACE(body_text, 'sys027/', 'sys_masterdata/') WHERE body_html LIKE '%sys027/%' OR body_text LIKE '%sys027/%';
UPDATE sys_monitor_perf SET module = 'sys_masterdata' WHERE module = 'sys027';
UPDATE sys_monitor_slow SET module = 'sys_masterdata', path = REPLACE(path, 'sys027/', 'sys_masterdata/') WHERE module = 'sys027';
UPDATE sys026params SET module = 'sys_masterdata', param_key = REPLACE(param_key, 'sys027.', 'sys_masterdata.') WHERE module = 'sys027';
UPDATE sys026history SET param_key = REPLACE(param_key, 'sys027.', 'sys_masterdata.') WHERE param_key LIKE 'sys027.%';

COMMIT;
