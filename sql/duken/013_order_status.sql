-- 013 (2026-12-09): дүкенде аралық статустар жоқ — тек «Сатылды» (4) және «Бас тарту» (5).
-- Қайтару бұрынғыдай бөлек құжат (retail_return). 1 — техникалық күй: төленбеген себет (тізімде статус ретінде шықпайды).
-- Алдымен көшірме: db_backup/duken_001_20261209_before_013_retail_orders.sql. Қайта іске қосуға болады.

-- Бас тартудың үш түрі (5, 6, 10) біреу болады: 5. (6/10 «бізде қалған ақша» — дүкенде жоқ)
UPDATE retail_orders SET order_status = 5 WHERE order_status IN (6, 10);

-- Төленген, бас тартылмаған барлық сату → «Сатылды» (4). Төленбеген себет (paid = 0) өзгермейді.
UPDATE retail_orders SET order_status = 4 WHERE paid = 1 AND (order_status IS NULL OR order_status NOT IN (4, 5));

-- Статустар: 4 Сатылды, 5 Бас тарту, 1 Төленбеген (техникалық). Қалғаны өшеді.
UPDATE retail_orders_status SET name_kz = 'Сатылды', name_ru = 'Продано', clr = '#16a34a', types = '1,2,3,4', money = 'full', number = 1 WHERE id = 4;
UPDATE retail_orders_status SET name_kz = 'Бас тарту', name_ru = 'Отказ', clr = '#dc2626', types = '1,2,3,4', money = 'none', number = 2 WHERE id = 5;
UPDATE retail_orders_status SET name_kz = 'Төленбеген', name_ru = 'Не оплачен', clr = '#94a3b8', types = '', money = 'full', number = 9 WHERE id = 1;
DELETE FROM retail_orders_status WHERE id NOT IN (1, 4, 5);
