-- Berik Duken 001 (2026-12-08): жаңа компания әдепкіде «Дүкен» түрі (config/biz_types.php, id 12).
-- Жеткізу, зал (coffee), сервис әдепкіде өшік: дүкенде тек өзімен (касса арқылы) сату.
-- Тек duken_001 базасына.
ALTER TABLE `company`
  MODIFY `biz_type` tinyint(4) DEFAULT 12,
  MODIFY `delivery` int(11) NOT NULL DEFAULT 0,
  MODIFY `coffee` int(11) NOT NULL DEFAULT 0,
  MODIFY `service` int(11) NOT NULL DEFAULT 0;
