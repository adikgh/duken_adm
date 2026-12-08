-- Berik Duken 008 (2026-12-09): көтерме (оптом) баға. Тек duken_001! berik_005-ке ЕШҚАШАН қолданбаңыз.
-- NULL = көтерме бағасы жоқ (бөлшек бағамен сатылады).
ALTER TABLE `product` ADD COLUMN IF NOT EXISTS `opt_price` int(11) NULL DEFAULT NULL AFTER `price`;
