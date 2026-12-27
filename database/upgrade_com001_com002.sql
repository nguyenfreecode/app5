-- Nang cap CSDL: chuyen Thong bao (sys008) -> com001 va Tim kiem (sys016) -> com002 (nhom "Dung chung").
-- Giu nguyen du lieu va ID quyen (vai tro da gan khong mat). Chay lai nhieu lan an toan.
-- Sao luu CSDL truoc khi chay. KHONG chay lai upgrade_sys008_sys009.sql / upgrade_sys015_sys016.sql sau file nay
-- (se tao lai cac bang cu rong).
-- SAU KHI CHAY: xoa cache (cac tep trong storage/cache/data va storage/cache/lang_*.php), neu khong quyen cu con trong cache -> loi 403.
USE app5;
SET NAMES utf8mb4;

-- Doi ten bang (chi khi bang cu con ton tai); cu phap chay duoc tren ca MariaDB va MySQL
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys008notifications') = 1, 'RENAME TABLE sys008notifications TO com001notifications', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys008recipients') = 1, 'RENAME TABLE sys008recipients TO com001recipients', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys016settings') = 1, 'RENAME TABLE sys016settings TO com002settings', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys016sources') = 1, 'RENAME TABLE sys016sources TO com002sources', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys016index') = 1, 'RENAME TABLE sys016index TO com002index', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys016saved') = 1, 'RENAME TABLE sys016saved TO com002saved', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sys016logs') = 1, 'RENAME TABLE sys016logs TO com002logs', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

START TRANSACTION;

UPDATE sys004permissions SET module = 'com001', code = REPLACE(code, 'sys008.', 'com001.') WHERE module = 'sys008';
UPDATE sys004permissions SET module = 'com002', code = REPLACE(code, 'sys016.', 'com002.') WHERE module = 'sys016';

UPDATE sys001keys SET key_code = 'module.com001' WHERE key_code = 'module.sys008';
UPDATE sys001keys SET key_code = 'module.com002' WHERE key_code = 'module.sys016';

UPDATE com001notifications SET source = 'com001' WHERE source = 'sys008';
UPDATE com001notifications SET link = CONCAT('com001/', SUBSTRING(link, 8)) WHERE link LIKE 'sys008/%';
UPDATE com001notifications SET link = CONCAT('com002/', SUBSTRING(link, 8)) WHERE link LIKE 'sys016/%';
UPDATE sys013messages SET ref_type = 'com001notifications' WHERE ref_type = 'sys008notifications';
UPDATE sys015perf SET module = 'com001' WHERE module = 'sys008';
UPDATE sys015perf SET module = 'com002' WHERE module = 'sys016';

COMMIT;
