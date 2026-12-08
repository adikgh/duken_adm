<?
	// 06:00 тапсырмасы: аяқталған жұмыс күнінің толық касса есебін сақтайды (kassa/ksnap_lib.php).
	// Шақыру: Windows тапсырмасы (tools/kassa_6am_task.bat) не серверде cron:
	//   0 6 * * *  php /path/adm.duken.c/kassa/cron.php
	// Қайта шақырса зиян жоқ: жабылған күн қайта жабылмайды.
	$cli = PHP_SAPI == 'cli';
	if ($cli) { chdir(__DIR__); $_SERVER['REQUEST_URI'] = '/kassa/cron.php'; $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__); }

	include "../config/core.php"; // core.php ішінде ksnap::auto() бір рет жүреді
	include_once "ksnap_lib.php";
	$done = array_merge(isset($ksnap_done) ? $ksnap_done : [], ksnap::auto());

	// Қойма: қауіпсіздік торы — соңғы 2 күннің тапсырыстары бойынша тауар қалдығын түзейді (stk::reconcile), қалдық бетін ешкім ашпаса да
	$wb_done = [];
	if (class_exists('stk')) foreach (stk::all("select id from company") as $c_) { stk::reconcile((int)$c_['id']); $wb_done[] = (int)$c_['id']; }

	if (!$cli) header('Content-Type: text/plain; charset=utf-8');
	echo date('Y-m-d H:i:s').' ok'.($done ? ' · жабылды: '.implode(', ', $done) : ' · жабатын күн жоқ').' · қойма: '.count($wb_done).' компания'."\n";
