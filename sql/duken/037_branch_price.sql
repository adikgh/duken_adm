-- Әр точкаға тауардың өз бағасы (2026-12-10). Тек қосады: бар бағалар өзгермейді. Қайта іске қосуға болады.
-- Точкаға баға жазылса, сол точканың кассасы сол бағамен сатады. Жоқ болса: price_type 1 точкада opt_price, әйтпесе product.price.
CREATE TABLE IF NOT EXISTS `product_branch_price` (
  `product_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `price` int(11) NOT NULL,
  `upd_dt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`, `branch_id`),
  KEY `branch_id` (`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Баға режимі: 0 = Оптом / Розница бойынша (company_branch.price_type, product.opt_price), 1 = әр точкаға бөлек баға (product_branch_price, бос болса product.price)
ALTER TABLE `company` ADD COLUMN IF NOT EXISTS `price_mode` tinyint(1) NOT NULL DEFAULT 0;
-- Точка қай складтан сатады: NULL = бұрынғыдай (точкаға байланған склад, жоқ болса компанияның негізгі склады). Бірнеше точка бір складта бола алады
ALTER TABLE `company_branch` ADD COLUMN IF NOT EXISTS `warehouse_id` int(11) NULL DEFAULT NULL;
