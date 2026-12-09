<?php
// 032b (2026-12-09): бар сатылымдарға чек коды (config/rcode.php). 032_receipt_code.sql-ден кейін, CLI-де бір рет:
//   php 032b_receipt_code_backfill.php            — тек санайды (ештеңе жазбайды)
//   php 032b_receipt_code_backfill.php --run      — жазады
// Алдымен retail_orders, company_device, company_branch көшірмесін алыңыз. Қайта іске қосуға болады: коды бар сатылымға тимейді.
// Ереже: Windows кассадан келген (device_id) — сол құрылғының касса нөмірі, қалғаны — точканың веб-касса нөмірі; рет — ins_dt бойынша сол күні сол кассада.
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'cli';
$root = dirname(__DIR__, 2);
require $root.'/config/db.php'; new db();
require_once $root.'/config/stock.php'; require_once $root.'/config/rcode.php';
if (PHP_SAPI !== 'cli') exit('CLI only');
$run = in_array('--run', $argv, true);
$rows = stk::all("select id, company_id, branch_id, device_id, ins_dt from retail_orders where rcode is null and paid = 1 and number is not null and number <> '' order by company_id, ins_dt, id");
$n = 0; $skip = 0;
foreach ($rows as $o) {
	$k = (int)$o['device_id'] ? rcode::dev_no($o['company_id'], $o['device_id']) : 0;
	if (!$k) $k = rcode::web_no($o['company_id'], $o['branch_id']);
	$c = $k ? rcode::next($o['company_id'], $k, $o['ins_dt']) : null;
	if (!$c) { $skip++; continue; }
	if ($run) stk::q("update retail_orders set rcode = ? where id = ? and rcode is null", [$c, (int)$o['id']]);
	$n++;
}
echo ($run ? 'written' : 'would write').": $n, skipped (no kassa number): $skip\n";
