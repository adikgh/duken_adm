-- 032 (2026-12-09): чек коды — тек сандар, 14 таңба: 9 ЖЖААКК КК СССС Б (config/rcode.php).
-- 9 — басы; ЖЖААКК — жұмыс күні (06:00–06:00); КК — компаниядағы касса нөмірі (веб-касса — точка бойынша, Windows касса — құрылғы бойынша);
-- СССС — сол кассаның сол күнгі реті; Б — Luhn бақылау саны. Экранда/чекте қысқа түрі «№ КК-СССС».
-- Ескі нөмір (retail_orders.number, «bm1b1125») өзгермейді, іздеуге болады. Бар сатылымдарға код БҰЛ ФАЙЛДА берілмейді (бөлек 032b, иесі растағаннан кейін).
-- Қайта іске қосуға болады (MariaDB IF NOT EXISTS).

ALTER TABLE `retail_orders` ADD COLUMN IF NOT EXISTS `rcode` char(14) NULL DEFAULT NULL COMMENT 'чек коды (032)';
ALTER TABLE `retail_orders` ADD UNIQUE INDEX IF NOT EXISTS `uq_rcode` (`company_id`, `rcode`);
ALTER TABLE `company_device` ADD COLUMN IF NOT EXISTS `kassa_no` tinyint unsigned NULL DEFAULT NULL COMMENT 'чек кодындағы касса нөмірі (032)';
ALTER TABLE `company_branch` ADD COLUMN IF NOT EXISTS `web_kassa_no` tinyint unsigned NULL DEFAULT NULL COMMENT 'веб-кассаның чек кодындағы нөмірі (032)';
