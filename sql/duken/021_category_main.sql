-- Berik Duken 021 (2026-12-09): кассада санат батырмалары шығуы үшін әр санат type = 'main', сұр/бос түсті санатқа палитрадан түс.
-- (Тауарлар бетінен/импорттан жасалған санаттар бұрын type NULL, түсі #b3bac7 болып құралатын — products/plib.php түзелді.)
-- Тек duken_001! berik_005-ке ЕШҚАШАН қолданбаңыз. Қайта іске қосуға болады.
UPDATE `product_catalog` SET `type` = 'main' WHERE `type` IS NULL AND `parent_id` IS NULL;
UPDATE `product_catalog` SET `color` = ELT(1 + (`id` % 8), '#698cc8', '#E3B505', '#e7707d', '#a2d246', '#7d6dad', '#6ac0f3', '#0EA768', '#1f75a8')
 WHERE `color` IS NULL OR `color` = '' OR LOWER(`color`) IN ('#b3bac7', '#666', '#666666', '#ccc', '#cccccc', '#fff', '#ffffff');
