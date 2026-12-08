-- Berik Duken 019 (2026-12-09): салмақты тауарды ішінара қайтару (мысалы 1,2 кг-ның 0,5 кг-ы).
-- retail_return_item.qty бөлшек болады: салмақты жолда qty = жолдың үлесі (қайтарылған кг / сатылған кг), дана жолда бүтін сан.
-- Резерв: db_backup/duken_001_20261209_before019_returns.sql. Қайта іске қосуға болады. Тек duken_001.
ALTER TABLE `retail_return_item` MODIFY `qty` decimal(12,4) NOT NULL DEFAULT 0;
