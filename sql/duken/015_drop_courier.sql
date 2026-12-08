-- 015 (2026-12-09): мейрамхана қалдықтары — курьер бағандары мен статус рөлдері. Код оқымайды (pos, adm, kassa-win тексерілді).
-- Алдымен көшірме: db_backup/duken_001_20261209_before_015_courier.sql. Қайта іске қосуға болады.
ALTER TABLE retail_orders DROP COLUMN IF EXISTS `сourier_id`;
ALTER TABLE retail_orders DROP COLUMN IF EXISTS courier_method;
ALTER TABLE retail_orders DROP COLUMN IF EXISTS courier_cash;
ALTER TABLE retail_orders DROP COLUMN IF EXISTS courier_kaspi;
-- Статус рөлдері: тек operator (courier / kitchen / dist жоқ)
UPDATE retail_orders_status SET roles = 'operator';
