-- Berik Duken 003 (2026-12-09): мейрамхана функцияларының кестелері өшіріледі.
-- Тек duken_001 базасына! berik_005-ке ЕШҚАШАН қолданбаңыз.
-- Алдында көшірме: duken/db_backup/duken_001_20261209_before_drop.sql
-- Код бұл кестелерді енді оқымайды (adm/pos). Бағандар (company.delivery т.б.) әзірге қалады:
-- pos api/sync/pull.php оларды десктоп кассаға жібереді, алдымен соны өзгерту керек.

DROP TABLE IF EXISTS
  `company_ai_log`,
  `company_delivery_zone`,
  `company_menu`,
  `company_raw_type`,
  `company_stop_list`,
  `company_stop_setting`,
  `company_table`,
  `company_xpay`,
  `cost2_ai`,
  `cost_setting`,
  `cost_setting_fact`,
  `courier_day_report`,
  `delivery_price`,
  `grammovka_price`,
  `grammovka_tpl`,
  `grammovka_tpl_item`,
  `product_comp`,
  `product_comp_part`,
  `product_raw`,
  `product_raw_move`,
  `product_raw_stock`,
  `report_сourier`,
  `report_1`,
  `retail_orders_xpay`,
  `retail_orders_draft`,
  `revision`,
  `revision_item`,
  `waybill`,
  `waybill_item`,
  `wb_setting`;

-- Тарифтегі мейрамхана модульдері: жеткізу, раздача, кухня, онлайн/QR, агрегаторлар
DELETE FROM `company_tariff_module` WHERE `module_code` IN ('dlv', 'dst', 'ktc', 'online', 'agg');

-- Құрамға (граммовка) байланған тауар жолдары
DELETE FROM `product_item` WHERE `comp_id` > 0;
DELETE FROM `product_set_item` WHERE `product_id` IS NULL;
