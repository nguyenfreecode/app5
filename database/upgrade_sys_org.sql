-- Nang cap CSDL: doi ma module sys002 -> sys_org va bang sys002nodes -> sys_org_nodes (co cau to chuc).
-- Chay SAU CUNG, sau moi file upgrade_* khac (cac file cu con tro toi sys002nodes). Giu nguyen du lieu, ID va khoa ngoai. Chay lai an toan.
-- Sao luu CSDL truoc khi chay. Nhat ky cu (sys005*) giu nguyen ten cu.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys002nodes') = 1, 'RENAME TABLE sys002nodes TO sys_org_nodes', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys_orgnodes') = 1, 'RENAME TABLE sys_orgnodes TO sys_org_nodes', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys004permissions SET module = 'sys_org', code = REPLACE(code, 'sys002.', 'sys_org.') WHERE module = 'sys002';
UPDATE sys001keys SET key_code = 'module.sys_org' WHERE key_code = 'module.sys002';
UPDATE sys001translations SET content = REPLACE(content, 'sys002', 'sys_org') WHERE content LIKE '%sys002%';
UPDATE com001notifications SET ref_type = 'sys_org_nodes' WHERE ref_type = 'sys002nodes';
UPDATE sys013messages SET ref_type = 'sys_org_nodes' WHERE ref_type = 'sys002nodes';
UPDATE com003files SET ref_type = 'sys_org_nodes' WHERE ref_type = 'sys002nodes';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys002', 'sys_org') WHERE ref_type LIKE 'sys002%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys002', 'sys_org') WHERE ref_type LIKE 'sys002%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys002', 'sys_org') WHERE ref_type LIKE 'sys002%';
UPDATE com001notifications SET source = 'sys_org' WHERE source = 'sys002';
UPDATE com001notifications SET link = CONCAT('sys_org/', SUBSTRING(link, 8)) WHERE link LIKE 'sys002/%';
UPDATE sys013messages SET source = 'sys_org' WHERE source = 'sys002';
UPDATE sys015perf SET module = 'sys_org' WHERE module = 'sys002';
UPDATE sys015slow SET module = 'sys_org' WHERE module = 'sys002';

COMMIT;
