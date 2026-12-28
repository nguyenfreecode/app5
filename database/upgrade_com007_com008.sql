-- Nang cap CSDL: chuyen Nhap/Xuat (sys012) -> com007 va Truong tuy chinh (sys023) -> com008 (nhom "Dung chung").
-- Chay SAU upgrade_com005_com006.sql. Giu nguyen du lieu va ID quyen. Chay lai nhieu lan an toan.
-- Sao luu CSDL truoc khi chay. KHONG chay lai upgrade_sys010_sys012.sql (phan sys012), upgrade_sys020_sys025.sql (phan sys023) sau file nay.
-- SAU KHI CHAY: xoa cache (cac tep *.cache trong storage/cache/data va storage/cache/lang_*.php), neu khong se gap loi 403 do cache quyen cu.
USE app5;
SET NAMES utf8mb4;

-- Doi ten bang (chi khi bang cu con ton tai)
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys012jobs') = 1, 'RENAME TABLE sys012jobs TO com007jobs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys012job_rows') = 1, 'RENAME TABLE sys012job_rows TO com007job_rows', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys023fields') = 1, 'RENAME TABLE sys023fields TO com008fields', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys023values') = 1, 'RENAME TABLE sys023values TO com008values', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys004permissions SET module = 'com007', code = REPLACE(code, 'sys012.', 'com007.') WHERE module = 'sys012';
UPDATE sys001keys SET key_code = 'module.com007' WHERE key_code = 'module.sys012';
UPDATE sys001translations SET content = REPLACE(content, 'sys012', 'com007') WHERE content LIKE '%sys012%';
UPDATE com003types SET description = REPLACE(description, 'sys012', 'com007') WHERE description LIKE '%sys012%';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys012', 'com007') WHERE ref_type LIKE 'sys012%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys012', 'com007') WHERE ref_type LIKE 'sys012%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys012', 'com007') WHERE ref_type LIKE 'sys012%';
UPDATE com001notifications SET source = 'com007' WHERE source = 'sys012';
UPDATE com001notifications SET link = CONCAT('com007/', SUBSTRING(link, 8)) WHERE link LIKE 'sys012/%';
UPDATE sys013messages SET source = 'com007' WHERE source = 'sys012';
UPDATE sys015perf SET module = 'com007' WHERE module = 'sys012';

UPDATE sys004permissions SET module = 'com008', code = REPLACE(code, 'sys023.', 'com008.') WHERE module = 'sys023';
UPDATE sys001keys SET key_code = 'module.com008' WHERE key_code = 'module.sys023';
UPDATE sys001translations SET content = REPLACE(content, 'sys023', 'com008') WHERE content LIKE '%sys023%';
UPDATE com003types SET description = REPLACE(description, 'sys023', 'com008') WHERE description LIKE '%sys023%';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys023', 'com008') WHERE ref_type LIKE 'sys023%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys023', 'com008') WHERE ref_type LIKE 'sys023%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys023', 'com008') WHERE ref_type LIKE 'sys023%';
UPDATE com001notifications SET source = 'com008' WHERE source = 'sys023';
UPDATE com001notifications SET link = CONCAT('com008/', SUBSTRING(link, 8)) WHERE link LIKE 'sys023/%';
UPDATE sys013messages SET source = 'com008' WHERE source = 'sys023';
UPDATE sys015perf SET module = 'com008' WHERE module = 'sys023';

COMMIT;
