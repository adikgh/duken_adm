-- Тексерілді 2026-12-09: сатылымы бар көшірмеде, екі рет іске қосылды (idempotent). Лайвқа алдымен Plesk Export Dump.
-- Оптом / Розница точкалары (2026-12-09). Тек қосады: бар жолдар, сатылымдар, сменалар, қалдық өзгермейді. Қайта іске қосуға болады.
-- company_branch.price_type: 0 = бөлшек баға (product.price), 1 = көтерме баға (product.opt_price; бос болса — бөлшек).
ALTER TABLE `company_branch` ADD COLUMN IF NOT EXISTS `price_type` tinyint(1) NOT NULL DEFAULT 0;
-- Кассир ↔ точка. Кассирдің жолы жоқ болса — бұрынғыдай: company_staff.branch_id, ол да жоқ болса — компанияның барлық точкасы.
CREATE TABLE IF NOT EXISTS `company_staff_branch` (
  `staff_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  PRIMARY KEY (`staff_id`, `branch_id`),
  KEY `branch_id` (`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
