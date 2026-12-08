-- Berik Duken 011 (2026-12-09): бизнес түрі шаблонының санаттарына түс (кассадағы категория батырмасы).
-- Тек duken_001! berik_005-ке ЕШҚАШАН қолданбаңыз. Қайта іске қосуға болады.
ALTER TABLE `biz_template_category` ADD COLUMN IF NOT EXISTS `color` varchar(7) NULL DEFAULT NULL AFTER `name`;

-- Әр шаблонда санаттарға палитрадан кезекпен түс (админдегі санат формасының палитрасы)
UPDATE `biz_template_category` c
JOIN (SELECT id, ROW_NUMBER() OVER (PARTITION BY template_id ORDER BY sort, id) - 1 AS rn FROM `biz_template_category`) r ON r.id = c.id
SET c.color = ELT((r.rn % 8) + 1, '#698cc8', '#E3B505', '#e7707d', '#a2d246', '#7d6dad', '#6ac0f3', '#0EA768', '#1f75a8')
WHERE c.color IS NULL;

-- Шаблоннан жасалған, әлі сұр (#666) тұрған санаттарға шаблон түсі (атауы бойынша)
UPDATE `product_catalog` pc
JOIN `company` co ON co.id = pc.company_id
JOIN `biz_template_category` c ON c.template_id = co.biz_type AND c.name = pc.name_kz
SET pc.color = c.color
WHERE (pc.color IS NULL OR pc.color IN ('#666', '#666666')) AND c.color IS NOT NULL;
