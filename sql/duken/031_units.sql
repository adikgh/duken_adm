-- 031 (2026-12-09): өлшем бірліктері (config/unit.php) және «ТЕСТ» шаблоны.
-- product.unit: NULL = дана, kg, g, l, ml, m, pack, btl, pch (varchar(8), баған өзгермейді).
-- Шаблон тауарының өлшемі енді мәтін (дана, кг, г, л, мл, м, қаптама, бөтелке, пачка).
-- Қайта іске қосуға болады.

ALTER TABLE `biz_template_product` MODIFY `unit` varchar(16) NOT NULL DEFAULT 'дана';

-- 99: қосымша шаблон (addon): компания түрін өзгертпейді, тек тауар қосады. Әр өлшемге бір тест тауар.
INSERT IGNORE INTO `biz_template` (`id`, `code`, `name_kz`, `name_ru`, `icon`, `sort`, `active`, `defaults`) VALUES
(99, 'test', 'ТЕСТ тауарлар (әр өлшемге біреуден)', 'ТЕСТ товары (по одному на каждую единицу)', 'fa-vial', 99, 1, '{"addon":1}');

INSERT IGNORE INTO `biz_template_category` (`id`, `template_id`, `name`, `color`, `sort`) VALUES
(9901, 99, 'ТЕСТ', '#E5484D', 1);

INSERT IGNORE INTO `biz_template_product` (`template_id`, `category_id`, `name`, `unit`, `price`, `opt_price`, `article`, `description`, `sort`) VALUES
(99, 9901, 'ТЕСТ · Дана (шт)', 'дана', 450, 400, 'T-PC', NULL, 1),
(99, 9901, 'ТЕСТ · Кг (салмақты)', 'кг', 2500, 2300, 'T-KG', NULL, 2),
(99, 9901, 'ТЕСТ · Грамм (дәмдеуіш 50 г)', 'г', 300, 270, 'T-G', NULL, 3),
(99, 9901, 'ТЕСТ · Литр (құйма сүт)', 'л', 600, 550, 'T-L', NULL, 4),
(99, 9901, 'ТЕСТ · Миллилитр (сусын 500 мл)', 'мл', 350, 320, 'T-ML', NULL, 5),
(99, 9901, 'ТЕСТ · Метр (мата)', 'м', 1800, 1600, 'T-M', NULL, 6),
(99, 9901, 'ТЕСТ · Қаптама (жұмыртқа 10 дана)', 'қаптама', 900, 850, 'T-PACK', NULL, 7),
(99, 9901, 'ТЕСТ · Бөтелке (су 1,5 л)', 'бөтелке', 400, 360, 'T-BTL', NULL, 8),
(99, 9901, 'ТЕСТ · Пачка (шай 100 г)', 'пачка', 750, 700, 'T-PCH', NULL, 9);
