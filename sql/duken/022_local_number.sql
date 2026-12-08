-- Berik Duken 022 (2026-12-09): тапсырыс нөмірін сервер береді (api/sync/push.php, config/onum.php).
-- local_number — кассаның (офлайн) өз нөмірі, тек көрсету/іздеу үшін; number — серверде берілген ресми нөмір.
-- Тек duken_001! berik_005-ке ЕШҚАШАН қолданбаңыз. Қайта іске қосуға болады.
ALTER TABLE `retail_orders` ADD COLUMN IF NOT EXISTS `local_number` INT(11) NULL DEFAULT NULL AFTER `number`;
