-- Berik Duken 005 (2026-12-09): смена ашу (бастапқы ақша), ақша енгізу/алу, X/Z есеп.
-- Қайта іске қосуға болады (idempotent). Тек duken_001 базасына (MariaDB 10.5+: IF NOT EXISTS).
-- Ескі жабылған жолдар өзгермейді: status әдепкі 'closed', z_number = number деп толтырылады.

ALTER TABLE `retail_shifts`
  ADD COLUMN IF NOT EXISTS `status` varchar(8) NOT NULL DEFAULT 'closed' COMMENT 'open | closed',
  ADD COLUMN IF NOT EXISTS `opening_cash` bigint(20) NOT NULL DEFAULT 0 COMMENT 'бастапқы ақша (ашқанда)',
  ADD COLUMN IF NOT EXISTS `cash_in` bigint(20) NOT NULL DEFAULT 0 COMMENT 'смена ішінде енгізілген ақша',
  ADD COLUMN IF NOT EXISTS `cash_out` bigint(20) NOT NULL DEFAULT 0 COMMENT 'смена ішінде алынған ақша',
  ADD COLUMN IF NOT EXISTS `cash_ret` bigint(20) NOT NULL DEFAULT 0 COMMENT 'қолма-қол қайтарулар',
  ADD COLUMN IF NOT EXISTS `expected_cash` bigint(20) DEFAULT NULL COMMENT 'жабуда: кассада болуы тиіс',
  ADD COLUMN IF NOT EXISTS `counted_cash` bigint(20) DEFAULT NULL COMMENT 'жабуда: санап тапсырылған',
  ADD COLUMN IF NOT EXISTS `diff` bigint(20) DEFAULT NULL COMMENT 'counted - expected (+ артық, - кем)',
  ADD COLUMN IF NOT EXISTS `z_number` int(11) DEFAULT NULL COMMENT 'Z-есеп нөмірі (точка бойынша)',
  ADD COLUMN IF NOT EXISTS `denoms` text DEFAULT NULL COMMENT 'купюра санауышы (JSON)',
  ADD INDEX IF NOT EXISTS `open_lookup` (`company_id`, `branch_id`, `user_id`, `status`);

UPDATE `retail_shifts` SET `z_number` = `number` WHERE `z_number` IS NULL AND `close_dt` IS NOT NULL;

CREATE TABLE IF NOT EXISTS `retail_shift_cash` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shift_id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('in','out') NOT NULL,
  `category` varchar(32) NOT NULL DEFAULT '',
  `amount` bigint(20) NOT NULL,
  `comment` varchar(255) NOT NULL DEFAULT '',
  `ins_dt` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `shift_id` (`shift_id`),
  KEY `company_branch` (`company_id`, `branch_id`, `ins_dt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
