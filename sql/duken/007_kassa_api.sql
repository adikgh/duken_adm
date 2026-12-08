-- Berik Duken 007 (2026-12-09): жаңа Windows касса (kassa-win) API-і үшін: offline_uuid (қайта жіберілсе қосарланбайды),
-- құрылғы тұзы (PIN хэші), каталог инкрементал (upd_dt), лауазым рұқсаттары.
-- Қайта іске қосуға болады (idempotent). Тек duken_001 базасына (MariaDB 10.5+: IF NOT EXISTS).
SET time_zone = '+05:00'; -- upd_dt Ақтау уақытымен (config/db.php сияқты)

-- Заказ жолы: касса uuid бойынша жаңартады (өшірмейді), қайтару сілтемесі (retail_return_item.order_product_id) үзілмейді
ALTER TABLE `retail_orders_products`
  ADD COLUMN IF NOT EXISTS `offline_uuid` char(36) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `device_id` int(11) DEFAULT NULL,
  ADD UNIQUE KEY IF NOT EXISTS `offline_uuid` (`offline_uuid`);

-- Ақша енгізу/алу, қарыз өтеу, қайтару: кассадан push.php арқылы
ALTER TABLE `retail_shift_cash`
  ADD COLUMN IF NOT EXISTS `offline_uuid` char(36) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `device_id` int(11) DEFAULT NULL,
  ADD UNIQUE KEY IF NOT EXISTS `offline_uuid` (`offline_uuid`);

ALTER TABLE `client_debt_pay`
  ADD COLUMN IF NOT EXISTS `offline_uuid` char(36) DEFAULT NULL COMMENT 'бір өтеу бірнеше жолға бөлінсе, uuid бірінші жолда',
  ADD COLUMN IF NOT EXISTS `device_id` int(11) DEFAULT NULL,
  ADD UNIQUE KEY IF NOT EXISTS `offline_uuid` (`offline_uuid`);

ALTER TABLE `retail_return`
  ADD COLUMN IF NOT EXISTS `offline_uuid` char(36) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `device_id` int(11) DEFAULT NULL,
  ADD UNIQUE KEY IF NOT EXISTS `offline_uuid` (`offline_uuid`);

-- Құрылғы тұзы: staff.php pin_hash = sha256(salt + ":" + code)
ALTER TABLE `company_device`
  ADD COLUMN IF NOT EXISTS `salt` char(32) DEFAULT NULL;

-- Каталог инкрементал (catalog.php since): кез келген өзгерісте upd_dt өзі жаңарады (ON UPDATE)
UPDATE `product` SET `upd_dt` = `ins_dt` WHERE `upd_dt` IS NULL;
ALTER TABLE `product`
  MODIFY `upd_dt` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  ADD KEY IF NOT EXISTS `company_upd` (`company_id`, `upd_dt`);

ALTER TABLE `product_catalog`
  ADD COLUMN IF NOT EXISTS `upd_dt` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp();
UPDATE `product_catalog` SET `upd_dt` = IFNULL(`ubd_dt`, `ins_dt`) WHERE `upd_dt` IS NULL;

-- Қалдық инкрементал (stock.php since)
ALTER TABLE `stock_balance`
  ADD KEY IF NOT EXISTS `company_upd` (`company_id`, `upd_dt`);

-- Кассадағы рұқсаттар: компания + лауазым бойынша (company_staff_positions ортақ, rights бос). Жол жоқ болса — бәрі 1
CREATE TABLE IF NOT EXISTS `company_staff_perm` (
  `company_id` int(11) NOT NULL,
  `position_id` int(11) NOT NULL,
  `discount` tinyint(1) NOT NULL DEFAULT 1,
  `price` tinyint(1) NOT NULL DEFAULT 1,
  `delete` tinyint(1) NOT NULL DEFAULT 1,
  `return` tinyint(1) NOT NULL DEFAULT 1,
  `cash_out` tinyint(1) NOT NULL DEFAULT 1,
  `z_report` tinyint(1) NOT NULL DEFAULT 1,
  `upd_dt` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`company_id`, `position_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
