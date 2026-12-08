-- Berik Duken 004 (2026-12-09): артикул және штрихкод (бір тауарда бірнеше штрихкод, компания ішінде бірегей).
-- Қайта іске қосуға болады (idempotent). Тек duken_001 базасына (MariaDB 10.5+: IF NOT EXISTS).

ALTER TABLE `product`
  ADD COLUMN IF NOT EXISTS `article` varchar(64) DEFAULT NULL COMMENT 'артикул',
  ADD INDEX IF NOT EXISTS `company_article` (`company_id`, `article`);

CREATE TABLE IF NOT EXISTS `product_barcode` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `barcode` varchar(64) NOT NULL,
  `ins_dt` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_barcode` (`company_id`, `barcode`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
