-- Berik Duken 012 (2026-12-09): таразы жапсырмасының штрихкоды (салмақты тауар), компания баптауы + тауардың PLU коды.
-- Тек duken_001! berik_005-ке ЕШҚАШАН қолданбаңыз. Қайта іске қосуға болады.
-- Жапсырма: [префикс][PLU][мән][бақылау саны], мысалы 22 00012 01234 5 → PLU 12, 1,234 кг.
ALTER TABLE `company`
	ADD COLUMN IF NOT EXISTS `wb_on` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'салмақты штрихкод қосулы',
	ADD COLUMN IF NOT EXISTS `wb_prefix` varchar(60) NOT NULL DEFAULT '20-29' COMMENT 'префикстер: 20-29 не 21,22',
	ADD COLUMN IF NOT EXISTS `wb_plu` tinyint(3) unsigned NOT NULL DEFAULT 5 COMMENT 'PLU ұзындығы',
	ADD COLUMN IF NOT EXISTS `wb_type` varchar(6) NOT NULL DEFAULT 'weight' COMMENT 'weight = грамм, price = теңге',
	ADD COLUMN IF NOT EXISTS `wb_val` tinyint(3) unsigned NOT NULL DEFAULT 5 COMMENT 'мән цифрлары';

-- PLU: таразыдағы тауар коды, компания ішінде бірегей (NULL — жоқ)
ALTER TABLE `product` ADD COLUMN IF NOT EXISTS `plu` int(10) unsigned NULL DEFAULT NULL AFTER `article`;
ALTER TABLE `product` ADD UNIQUE INDEX IF NOT EXISTS `uq_product_plu` (`company_id`, `plu`);
