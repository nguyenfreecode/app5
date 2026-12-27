-- Nang cap CSDL: chuyen Bao cao (sys018) -> com005 va AI (sys019) -> com006 (nhom "Dung chung").
-- Chay SAU upgrade_com003_com004.sql. Giu nguyen du lieu va ID quyen. Chay lai nhieu lan an toan.
-- Sao luu CSDL truoc khi chay. KHONG chay lai upgrade_sys017_sys018.sql (phan sys018), upgrade_sys019*.sql sau file nay.
-- Nhat ky sys005 la bat bien va ten tep nguoi dung da tai len duoc giu nguyen.
-- SAU KHI CHAY: xoa cache (cac tep trong storage/cache/data va storage/cache/lang_*.php), neu khong quyen cu con trong cache -> loi 403.
USE app5;
SET NAMES utf8mb4;

-- Doi ten bang (chi khi bang cu con ton tai); cu phap chay duoc tren ca MariaDB va MySQL
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys018settings') = 1, 'RENAME TABLE sys018settings TO com005settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys018templates') = 1, 'RENAME TABLE sys018templates TO com005templates', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys018access') = 1, 'RENAME TABLE sys018access TO com005access', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys018runs') = 1, 'RENAME TABLE sys018runs TO com005runs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys019settings') = 1, 'RENAME TABLE sys019settings TO com006settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys019models') = 1, 'RENAME TABLE sys019models TO com006models', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys019model_roles') = 1, 'RENAME TABLE sys019model_roles TO com006model_roles', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys019quotas') = 1, 'RENAME TABLE sys019quotas TO com006quotas', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys019usage') = 1, 'RENAME TABLE sys019usage TO com006usage', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys019conversations') = 1, 'RENAME TABLE sys019conversations TO com006conversations', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys019messages') = 1, 'RENAME TABLE sys019messages TO com006messages', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys019schemas') = 1, 'RENAME TABLE sys019schemas TO com006schemas', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys019docs') = 1, 'RENAME TABLE sys019docs TO com006docs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys004permissions SET module = 'com005', code = REPLACE(code, 'sys018.', 'com005.') WHERE module = 'sys018';
UPDATE sys001keys SET key_code = 'module.com005' WHERE key_code = 'module.sys018';
UPDATE sys001translations SET content = REPLACE(content, 'sys018', 'com005') WHERE content LIKE '%sys018%';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys018', 'com005') WHERE ref_type LIKE 'sys018%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys018', 'com005') WHERE ref_type LIKE 'sys018%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys018', 'com005') WHERE ref_type LIKE 'sys018%';
UPDATE com001notifications SET source = 'com005' WHERE source = 'sys018';
UPDATE com001notifications SET link = CONCAT('com005/', SUBSTRING(link, 8)) WHERE link LIKE 'sys018/%';
UPDATE sys013messages SET source = 'com005' WHERE source = 'sys018';
UPDATE sys015perf SET module = 'com005' WHERE module = 'sys018';

UPDATE sys004permissions SET module = 'com006', code = REPLACE(code, 'sys019.', 'com006.') WHERE module = 'sys019';
UPDATE sys001keys SET key_code = 'module.com006' WHERE key_code = 'module.sys019';
UPDATE sys001translations SET content = REPLACE(content, 'sys019', 'com006') WHERE content LIKE '%sys019%';
UPDATE com001notifications SET ref_type = REPLACE(ref_type, 'sys019', 'com006') WHERE ref_type LIKE 'sys019%';
UPDATE sys013messages SET ref_type = REPLACE(ref_type, 'sys019', 'com006') WHERE ref_type LIKE 'sys019%';
UPDATE com003files SET ref_type = REPLACE(ref_type, 'sys019', 'com006') WHERE ref_type LIKE 'sys019%';
UPDATE com001notifications SET source = 'com006' WHERE source = 'sys019';
UPDATE com001notifications SET link = CONCAT('com006/', SUBSTRING(link, 8)) WHERE link LIKE 'sys019/%';
UPDATE sys013messages SET source = 'com006' WHERE source = 'sys019';
UPDATE sys015perf SET module = 'com006' WHERE module = 'sys019';

COMMIT;
