<?
	// Склад бөлімі (Berik Duken, 2026-12-08): ортақ тексеріс пен CSRF. Әр бет: include "lib.php";
	include_once __DIR__.'/../config/core.php';
	require_once __DIR__.'/../config/stock.php';

	$stk_ajax = basename((string)@$_SERVER['SCRIPT_NAME']) === 'get.php';
	$stk_deny = !$user_id || @$user_right['positions_id'] == 3 || !stk::ok();
	if ($stk_deny) {
		if ($stk_ajax) { header('Content-Type: application/json; charset=utf-8'); exit(json_encode(['ok' => false, 'msg' => t::w('k:Кіру рұқсаты жоқ', 'Кіру рұқсаты жоқ')], JSON_UNESCAPED_UNICODE)); }
		header('location: /'); exit;
	}
	$cmp = (int)$company;
	if (empty($_SESSION['stk_csrf'])) $_SESSION['stk_csrf'] = bin2hex(random_bytes(16));
	$stk_csrf = $_SESSION['stk_csrf'];

	// Бөлім қойындылары
	function stk_tabs($act) {
		$t = [
			'index' => ['/stock/', 'fa-boxes-alt', t::w('k:Қалдықтар', 'Қалдықтар')],
			'receive' => ['/stock/docs.php?t=receive', 'fa-truck-loading', t::w('k:Приемка', 'Приемка')],
			'transfer' => ['/stock/docs.php?t=transfer', 'fa-exchange', t::w('k:Ауыстыру', 'Ауыстыру')],
			'writeoff' => ['/stock/docs.php?t=writeoff', 'fa-trash-alt', t::w('k:Есептен шығару', 'Есептен шығару')],
			'supplier_return' => ['/stock/docs.php?t=supplier_return', 'fa-undo', t::w('k:Жеткізушіге қайтару', 'Жеткізушіге қайтару')],
			'count' => ['/stock/docs.php?t=count', 'fa-clipboard-list-check', t::w('k:Түгендеу', 'Түгендеу')],
			'oprih' => ['/stock/docs.php?t=oprih', 'fa-plus-square', t::w('k:Оприходование', 'Оприходование')],
			'moves' => ['/stock/moves.php', 'fa-history', t::w('k:Журнал', 'Журнал')],
			'sup' => ['/stock/suppliers.php', 'fa-truck', t::w('k:Жеткізушілер', 'Жеткізушілер')],
			'wh' => ['/stock/warehouses.php', 'fa-warehouse', t::w('k:Складтар', 'Складтар')],
		];
		echo '<div class="wb_bar"><div class="wb_tabs stk_tabs">';
		foreach ($t as $k => $x) echo '<a class="wb_tab'.($k == $act ? ' wb_tab_act' : '').'" href="'.$x[0].'"><i class="fal '.$x[1].'"></i> '.$x[2].'</a>';
		echo '</div></div>';
	}
