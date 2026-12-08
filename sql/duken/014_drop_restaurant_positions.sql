-- Berik Duken 014 (2026-12-09): мейрамхана лауазымдары жойылады — Курьер (6), Раздача (8), Аспазшы / Повар (9).
-- Ешкім тағайындалмаған (тексерілді). company_staff.positions_id → company_staff_positions FK бар, сондықтан
-- тағайындалған қызметкер болса DELETE қатемен тоқтайды (деректер жоғалмайды). Қайта іске қосуға болады. Тек duken_001.
-- Резерв: db_backup/duken_001_staff_positions_20261209_before014.sql

DELETE FROM `company_staff_perm` WHERE `position_id` IN (6, 8, 9);
DELETE FROM `company_staff_positions` WHERE `id` IN (6, 8, 9);
