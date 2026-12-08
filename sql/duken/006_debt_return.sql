-- Berik Duken 006 (2026-12-09): қарызға сату (ішінара төлем) + қарыз төлемдері, ішінара қайтару (құжат) + складқа қайтару.
-- Қайта іске қосуға болады (idempotent). Тек duken_001 базасына (MariaDB 10.5+: IF NOT EXISTS).

-- Қарызға сатылған тапсырыс: төленгені pay_cash/pay_qr/pay_transfer-де, қарыз қалдығы бастапқы сомасы осында
ALTER TABLE `retail_orders`
  ADD COLUMN IF NOT EXISTS `debt_sum` int(11) NOT NULL DEFAULT 0 COMMENT 'қарызға қалған сома (сатқанда)';

-- Клиенттің қарызын өтеу: бір жол = бір тапсырысқа бөлінген сома (ескіден жаңаға, FIFO). method: cash | qr | transfer
CREATE TABLE IF NOT EXISTS `client_debt_pay` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL DEFAULT 0,
  `client_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `amount` int(11) NOT NULL,
  `method` varchar(10) NOT NULL DEFAULT 'cash',
  `user_id` int(11) DEFAULT NULL,
  `shift_id` int(11) DEFAULT NULL,
  `ins_dt` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `client` (`company_id`, `client_id`),
  KEY `order_id` (`order_id`),
  KEY `shift_user` (`company_id`, `branch_id`, `user_id`, `ins_dt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Қайтару құжаты. refund_sum = клиентке қайтарылған ақша (method бойынша), debt_off = қарызды жапқан бөлігі (ақша қайтарылмайды)
CREATE TABLE IF NOT EXISTS `retail_return` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL DEFAULT 0,
  `number` int(11) NOT NULL DEFAULT 0 COMMENT 'құжат нөмірі (точка бойынша)',
  `order_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `shift_id` int(11) DEFAULT NULL,
  `method` varchar(10) NOT NULL DEFAULT 'cash' COMMENT 'cash | qr | transfer',
  `total` int(11) NOT NULL DEFAULT 0,
  `refund_sum` int(11) NOT NULL DEFAULT 0,
  `debt_off` int(11) NOT NULL DEFAULT 0,
  `reason` varchar(255) NOT NULL DEFAULT '',
  `ins_dt` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `company_branch` (`company_id`, `branch_id`, `ins_dt`),
  KEY `shift_user` (`company_id`, `branch_id`, `user_id`, `ins_dt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `retail_return_item` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `return_id` int(11) NOT NULL,
  `order_product_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `qty` int(11) NOT NULL COMMENT 'қайтарылған саны (сатылым жолындағы quantity бірлігімен)',
  `price` int(11) NOT NULL DEFAULT 0,
  `sum` int(11) NOT NULL DEFAULT 0 COMMENT 'қайтарылған сома (жеңілдік ескерілген)',
  PRIMARY KEY (`id`),
  KEY `return_id` (`return_id`),
  KEY `order_product_id` (`order_product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Қайтару құжатының қоймалық қозғалысы: stk::order_sync оларды тапсырыс күйінен бөлек есептейді (қайта санамау үшін)
ALTER TABLE `stock_move`
  ADD COLUMN IF NOT EXISTS `ret_id` int(11) DEFAULT NULL COMMENT 'retail_return.id (қайтару құжаты)',
  ADD INDEX IF NOT EXISTS `ret` (`ret_id`);

-- /debts/ беті (pos) үшін мәзір жолы жоқ еді (head.php title/description бос болып warning шығатын)
INSERT INTO `site_menu` (`href`, `type`, `name`, `name_kz`, `title_kz`, `title_ru`)
SELECT '/debts/', 'admin', 'debts', 'Қарыздар', 'Қарыздар', 'Долги'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `site_menu` WHERE `type` = 'admin' AND `name` = 'debts');
