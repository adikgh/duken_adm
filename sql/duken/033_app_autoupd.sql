-- Windows касса автожаңартуы (2026-12-09): компания баптауындағы «Касса автожаңарту» қосқышы, әдепкі қосулы.
-- pos api/sync/app.php осы баған 0 болса latest: null береді. Баған жоқ болса — қосулы деп саналады.
ALTER TABLE `company` ADD COLUMN IF NOT EXISTS `app_autoupd` tinyint(1) NOT NULL DEFAULT 1;
