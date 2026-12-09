-- Перевод төлем түрі және «Төлем түрлері» баптауы (2026-12-09). Тек қосады, қайта іске қосуға болады. Ешнәрсе өшпейді.
-- pay_bank: «Перевод» (аударым) сомасы. pay_transfer бұрынғыдай = КАРТА.
ALTER TABLE `retail_orders` ADD COLUMN IF NOT EXISTS `pay_bank` int(11) DEFAULT NULL AFTER `pay_transfer`;
ALTER TABLE `retail_shifts` ADD COLUMN IF NOT EXISTS `pay_bank` int(11) DEFAULT NULL AFTER `pay_transfer`;
-- pay_off: админде өшірілген төлем түрлері (bank,qr,transfer,cash,mixed ішінен, үтірмен). Бос = бәрі қосулы
ALTER TABLE `company` ADD COLUMN IF NOT EXISTS `pay_off` varchar(60) NOT NULL DEFAULT '';
-- Қарыз барлық жерден алынды (иесі, 2026-12-09): кодта ғана. Қарыз кестелері мен бағандары, бар деректер өзгермейді.
