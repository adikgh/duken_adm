-- Berik Duken 016 (2026-12-09): салмақ өлшемі бір түрде — product.unit тек 'kg' не NULL (дана).
-- Ескі деректерде кириллица «кг» қалған (касса тек 'kg'-ны салмақ деп таниды). Тек duken_001. Қайта іске қосуға болады.
UPDATE `product` SET `unit` = 'kg' WHERE LOWER(TRIM(`unit`)) IN ('кг', 'kg') AND `unit` <> 'kg';
