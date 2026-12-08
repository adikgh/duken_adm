-- Berik Duken 017 (2026-12-09): «Поставщик» лауазымы (10) жойылады — иесінің шешімі. Ешкім тағайындалмаған (тексерілді).
-- Жеткізушілер (supplier кестесі, кіріс құжаттары) өзгермейді. company_staff.positions_id FK бар: тағайындалған адам болса DELETE тоқтайды.
-- Резерв: db_backup/duken_001_staff_20261209_before017.sql. Қайта іске қосуға болады. Тек duken_001.
DELETE FROM `company_staff_perm` WHERE `position_id` = 10;
DELETE FROM `company_staff_positions` WHERE `id` = 10;
