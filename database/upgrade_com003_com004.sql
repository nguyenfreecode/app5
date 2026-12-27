-- Nang cap CSDL: chuyen Tap tin (sys010) -> com003 va Tai lieu (sys011) -> com004 (nhom "Dung chung").
-- Chay SAU upgrade_com001_com002.sql. Giu nguyen du lieu va ID quyen. Chay lai nhieu lan an toan.
-- Sao luu CSDL truoc khi chay. KHONG chay lai upgrade_sys010_sys012.sql sau file nay.
-- Nhat ky sys005 la bat bien nen van giu ten cu.
-- SAU KHI CHAY: xoa cache (cac tep trong storage/cache/data va storage/cache/lang_*.php), neu khong quyen cu con trong cache -> loi 403.
USE app5;
SET NAMES utf8mb4;

-- Doi ten bang (chi khi bang cu con ton tai); cu phap chay duoc tren ca MariaDB va MySQL
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys010types') = 1, 'RENAME TABLE sys010types TO com003types', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys010files') = 1, 'RENAME TABLE sys010files TO com003files', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys010acl') = 1, 'RENAME TABLE sys010acl TO com003acl', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys010access_logs') = 1, 'RENAME TABLE sys010access_logs TO com003access_logs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys011categories') = 1, 'RENAME TABLE sys011categories TO com004categories', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys011documents') = 1, 'RENAME TABLE sys011documents TO com004documents', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys011versions') = 1, 'RENAME TABLE sys011versions TO com004versions', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys011acl') = 1, 'RENAME TABLE sys011acl TO com004acl', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys011history') = 1, 'RENAME TABLE sys011history TO com004history', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys004permissions SET module = 'com003', code = REPLACE(code, 'sys010.', 'com003.') WHERE module = 'sys010';
UPDATE sys001keys SET key_code = 'module.com003' WHERE key_code = 'module.sys010';
UPDATE sys006workflows SET doc_type = REPLACE(doc_type, 'sys010', 'com003') WHERE doc_type LIKE 'sys010%';
UPDATE sys006instances SET doc_type = REPLACE(doc_type, 'sys010', 'com003') WHERE doc_type LIKE 'sys010%';
UPDATE sys007policies SET doc_type = REPLACE(doc_type, 'sys010', 'com003') WHERE doc_type LIKE 'sys010%';
UPDATE sys007requests SET doc_type = REPLACE(doc_type, 'sys010', 'com003') WHERE doc_type LIKE 'sys010%';
UPDATE sys009rules SET doc_type = REPLACE(doc_type, 'sys010', 'com003') WHERE doc_type LIKE 'sys010%';
UPDATE sys009issued SET doc_type = REPLACE(doc_type, 'sys010', 'com003') WHERE doc_type LIKE 'sys010%';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys010', 'com003') WHERE ref_type LIKE 'sys010%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys010', 'com003') WHERE ref_type LIKE 'sys010%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys010', 'com003') WHERE ref_type LIKE 'sys010%';
UPDATE com001notifications SET source = 'com003' WHERE source = 'sys010';
UPDATE com001notifications SET link = CONCAT('com003/', SUBSTRING(link, 8)) WHERE link LIKE 'sys010/%';
UPDATE sys013messages SET source = 'com003' WHERE source = 'sys010';
UPDATE sys015perf SET module = 'com003' WHERE module = 'sys010';
UPDATE sys009rules SET description = REPLACE(description, '(sys010)', '(com003)') WHERE description LIKE '%(sys010)%';

UPDATE sys004permissions SET module = 'com004', code = REPLACE(code, 'sys011.', 'com004.') WHERE module = 'sys011';
UPDATE sys001keys SET key_code = 'module.com004' WHERE key_code = 'module.sys011';
UPDATE sys006workflows SET doc_type = REPLACE(doc_type, 'sys011', 'com004') WHERE doc_type LIKE 'sys011%';
UPDATE sys006instances SET doc_type = REPLACE(doc_type, 'sys011', 'com004') WHERE doc_type LIKE 'sys011%';
UPDATE sys007policies SET doc_type = REPLACE(doc_type, 'sys011', 'com004') WHERE doc_type LIKE 'sys011%';
UPDATE sys007requests SET doc_type = REPLACE(doc_type, 'sys011', 'com004') WHERE doc_type LIKE 'sys011%';
UPDATE sys009rules SET doc_type = REPLACE(doc_type, 'sys011', 'com004') WHERE doc_type LIKE 'sys011%';
UPDATE sys009issued SET doc_type = REPLACE(doc_type, 'sys011', 'com004') WHERE doc_type LIKE 'sys011%';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys011', 'com004') WHERE ref_type LIKE 'sys011%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys011', 'com004') WHERE ref_type LIKE 'sys011%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys011', 'com004') WHERE ref_type LIKE 'sys011%';
UPDATE com001notifications SET source = 'com004' WHERE source = 'sys011';
UPDATE com001notifications SET link = CONCAT('com004/', SUBSTRING(link, 8)) WHERE link LIKE 'sys011/%';
UPDATE sys013messages SET source = 'com004' WHERE source = 'sys011';
UPDATE sys015perf SET module = 'com004' WHERE module = 'sys011';
UPDATE sys009rules SET description = REPLACE(description, '(sys011)', '(com004)') WHERE description LIKE '%(sys011)%';

COMMIT;
