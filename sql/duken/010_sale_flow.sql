-- Berik Duken 010 (2026-12-09): веб-касса сату ағыны. Қолма-қол алынған/қайтарылған (сдача) сома, жол бағасының бастапқысы
-- (баға өзгерсе не жол жеңілдігі), PIN қате енгізу шегі. Қайта іске қосуға болады (idempotent). Тек duken_001 базасына.

-- Чек: клиенттен алынған қолма-қол және қайтарылған сдача (pay_cash — тек сатылымға кеткен бөлігі, смена соны санайды)
ALTER TABLE `retail_orders`
  ADD COLUMN IF NOT EXISTS `pay_received` int(11) NOT NULL DEFAULT 0 COMMENT 'клиенттен алынған қолма-қол',
  ADD COLUMN IF NOT EXISTS `pay_change` int(11) NOT NULL DEFAULT 0 COMMENT 'қайтарылған сдача';

-- Жол: баға өзгертілсе не жеңілдік берілсе — бастапқы бір бірлік бағасы (чекте көрсетіледі). NULL = өзгермеген
ALTER TABLE `retail_orders_products`
  ADD COLUMN IF NOT EXISTS `price0` int(11) DEFAULT NULL COMMENT 'өзгеріске дейінгі баға';

-- Басқа қызметкердің PIN-і қате енгізілсе: 10 минутта 5 қатеден кейін бұғатталады
CREATE TABLE IF NOT EXISTS `pos_pin_fail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `ins_dt` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_dt` (`user_id`, `ins_dt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
