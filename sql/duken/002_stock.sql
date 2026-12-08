-- Berik Duken 002 (2026-12-08): склад, тауар қалдығы, қозғалыс журналы.
-- Қалдық = stock_move.qty қосындысы (әр өзгеріс бір жол, кім/қашан/қай құжат). stock_balance — сол қосындының кэші.
-- Тек duken_001 базасына. Ескі кестелерге (product_raw_*, waybill, revision) тимейді.

CREATE TABLE IF NOT EXISTS `stock_warehouse` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_id` int(11) NOT NULL,
  `branch_id` int(11) DEFAULT NULL COMMENT 'точка (company_branch.id), NULL = ортақ',
  `name` varchar(120) NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'точканың кассасы осыдан сатады',
  `archive` tinyint(1) NOT NULL DEFAULT 0,
  `ins_dt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `company` (`company_id`, `archive`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_balance` (
  `warehouse_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `qty` decimal(14,3) NOT NULL DEFAULT 0.000,
  `cost` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'орташа сатып алу бағасы',
  `upd_dt` datetime DEFAULT NULL,
  PRIMARY KEY (`warehouse_id`, `product_id`),
  KEY `company_product` (`company_id`, `product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_doc` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_id` int(11) NOT NULL,
  `type` varchar(20) NOT NULL COMMENT 'receive, transfer, writeoff, supplier_return, count, oprih',
  `number` int(11) NOT NULL DEFAULT 0 COMMENT 'компания + түр ішіндегі нөмір',
  `warehouse_id` int(11) NOT NULL,
  `warehouse_to_id` int(11) DEFAULT NULL COMMENT 'тек transfer',
  `supplier_id` int(11) DEFAULT NULL COMMENT 'receive, supplier_return',
  `doc_no` varchar(60) DEFAULT NULL COMMENT 'жеткізушінің құжат нөмірі',
  `doc_date` date DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0 жоба, 1 өткізілді',
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `reason` varchar(120) DEFAULT NULL COMMENT 'списание себебі',
  `comment` varchar(500) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `posted_dt` datetime DEFAULT NULL,
  `ins_dt` datetime NOT NULL DEFAULT current_timestamp(),
  `upd_dt` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_type` (`company_id`, `type`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_doc_item` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `doc_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` decimal(14,3) NOT NULL DEFAULT 0.000 COMMENT 'count: санағаны',
  `price` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'сатып алу бағасы',
  `sum` decimal(14,2) NOT NULL DEFAULT 0.00,
  `expected` decimal(14,3) DEFAULT NULL COMMENT 'count: өткізгендегі есептік қалдық',
  `diff` decimal(14,3) DEFAULT NULL COMMENT 'count: санағаны − есептік',
  PRIMARY KEY (`id`),
  KEY `doc` (`doc_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_move` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_id` int(11) NOT NULL,
  `warehouse_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` decimal(14,3) NOT NULL COMMENT '+ кіріс, − шығыс',
  `price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `type` varchar(20) NOT NULL COMMENT 'sale, return, receive, transfer_out, transfer_in, writeoff, supplier_return, count, oprih',
  `doc_id` int(11) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ins_dt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `wh_product` (`warehouse_id`, `product_id`),
  KEY `company_product` (`company_id`, `product_id`, `ins_dt`),
  KEY `order` (`order_id`),
  KEY `doc` (`doc_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Тауардың ең аз қалдығы (осыдан аз болса ескерту) және соңғы сатып алу бағасы
ALTER TABLE `product`
  ADD COLUMN IF NOT EXISTS `stock_min` decimal(14,3) NOT NULL DEFAULT 0.000 COMMENT 'ең аз қалдық, 0 = ескертусіз',
  ADD COLUMN IF NOT EXISTS `cost_price` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'соңғы сатып алу бағасы';
