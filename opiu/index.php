<? include "../config/core.php";
	include "lib.php";

	//
	if (!$user_id) { header('location: /'); exit(); }
	if ($user_right['positions_id'] == 3) { header('location: /kassa/'); exit(); }

	$company = intval($company);
	rnp_table();


	// ---------- Кезең: күндік / апталық / айлық ----------
	$now_dt = date('Y-m-d H:i:s');
	$today_bd = date('Y-m-d', time() - 6 * 3600); // бүгінгі жұмыс күні (06:00-ден)
	extract(rnp_period($today_bd, $now_dt));


	// ---------- Точка: ?branch=id (2+ точка болса). Ортақ шығын үлесі — lib.php rnp_shares ----------
	$branches = rnp_branches($company);
	$fb = rnp_fbranch($branches);
	$br_o = $fb ? " and branch_id = '$fb'" : "";
	$shares = rnp_shares($company, $fb, $branches, $cols, $b_ord, $p_start, $p_to);

	// ---------- Жолдар ----------
	$types = rnp_types($company);
	$rows = rnp_rows($types);

	// $val[баған][key] — мәндер (күн, апта не ай бойынша), $plan[key] — айлық жоспар (тек күндік көріністе)
	$val = [];
	foreach ($cols as $d) $val[$d] = [];
	$plan = [];


	// ---------- Базадан: сатылым (Статистика бетімен бірдей ереже) ----------
	$ok_st = "order_status in (1, 8, 2, 11, 3, 9, 4)";
	$q = db::query("select $b_ord as d, order_type as t,
			SUM(IF($ok_st, 1, 0)) as cnt,
			SUM(IF($ok_st, total, 0)) + SUM(IF(order_status in (6, 10), kept_sum, 0)) as sm
		from retail_orders
		where company_id = '$company' and number is not null and ins_dt >= '$p_start' and ins_dt < '$p_to'$br_o
		group by d, t");
	while ($q && $r = mysqli_fetch_assoc($q)) {
		$d = $r['d'];
		if (!isset($val[$d])) continue;
		$val[$d]['s_t2'] = intval(@$val[$d]['s_t2']) + intval($r['sm']); // дүкен: барлық түр бір арнаға
		$val[$d]['c_t2'] = intval(@$val[$d]['c_t2']) + intval($r['cnt']);
	}
	// Қайтарулар (retail_return, config/ret_report.php): өз күнінде арна сатылымынан шегеріледі, «Қайтарулар» жолында көрсетіледі
	require_once __DIR__.'/../config/ret_report.php';
	foreach (rrep::by($company, $p_start, $p_to, $fb, "CONCAT($b_ord, '|', IFNULL(o.order_type, 0))") as $k => $x) {
		[$d, $t] = explode('|', $k) + [1 => 0]; $t = intval($t);
		if (!isset($val[$d])) continue;
		$val[$d]['s_t2'] = intval(@$val[$d]['s_t2']) - $x['total'];
		$val[$d]['ret_a'] = intval(@$val[$d]['ret_a']) + $x['total'];
	}

	// ---------- Қолмен енгізілгендер ----------
	// Барлығы: ортақ + барлық точканыкі; точкада: өзінікі + ортақтың үлесі
	foreach (rnp_pnl_vals($company, $fb, $shares, $b_pnl, $r_start, $r_end) as $d => $x) if (isset($val[$d])) foreach ($x as $k => $v) $val[$d][$k] = $v;
	if (false) { // айлық жоспар енгізу алынды: тек күндік толтыру
		$q = db::query("select row_key, amount from company_pnl where company_id = '$company' and `plan` = 1 and `day` = '$r_start'");
		while ($q && $r = mysqli_fetch_assoc($q)) $plan[$r['row_key']] = intval($r['amount']);
	}

	// «Запис қосу» терезесі үшін бүгінгі қолмен жазылған мәндер
	$today_vals = [];
	$pb_w = rnp_col_ok('company_pnl', 'branch_id') ? " and branch_id = '$fb'" : "";
	$q = db::query("select row_key, amount from company_pnl where company_id = '$company' and `plan` = 0 and `day` = '$today_bd'$pb_w");
	while ($q && $r = mysqli_fetch_assoc($q)) $today_vals[$r['row_key']] = intval($r['amount']);
	$can_pop = $user_right['positions_id'] != 3 && $company;

	// Тек «Күн» көрінісінде толтырылады; Апта, Ай, Жыл — тек қарау мен анализ үшін
	$can_edit = $user_right['positions_id'] != 3 && $company && $mode != 'y' && $by != 'w' && !$fb; // точкада ұяшықта ортақ үлес те бар: тек «Запис қосу» арқылы // Күн/Апта/Ай: сұр ұяшыққа тікелей жазылады (Жылда — тек қарау)


	// site setting
	$menu_name = 'opiu';
	$page_name = t::w('PnL report', 'ОПиУ');
	$css = ['stats', 'opiu'];
	$js = ['opiu', 'st_pick'];
?>
<? include "../block/header.php"; ?>

	<div class="bl_c st_page rnp_page" data-ajx-nav=".st_page">

		<div class="st_bar">
			<?=$mode_seg?>
			<?=rnp_branch_seg($branches, $fb, $q_period)?>
			<div class="st_nav">
				<? if ($mode != 'f'): ?><a class="st_nav_b" href="<?=$prev_link?>"><i class="far fa-chevron-left"></i></a><? endif ?>
				<div class="st_nav_t"<? if ($mode != 'f'): ?> data-pick="1" data-mode="<?=$mode?>" data-d="<?=$r_start?>" data-today="<?=$today_bd?>" data-q="<?=htmlspecialchars(($by == 'w' ? '&by=w' : '').$q_br)?>"<? endif ?>><?=$title?></div>
				<? if ($mode != 'f'): ?><a class="st_nav_b" href="<?=$next_link?>"><i class="far fa-chevron-right"></i></a><? endif ?>
			</div>
			<div class="rnp_info">
				<button type="button" class="rnp_info_b" aria-label="<?=t::h('Explanation', 'Түсіндірме')?>" title="<?=t::h('Explanation', 'Түсіндірме')?>">i</button>
				<div class="rnp_info_p">
				<div class="rnp_info_t"><?=t::h('How to read the table', 'Кестені қалай оқу керек')?></div>
				<span><i class="rnp_lg rnp_lg_auto"></i><?=t::h('filled automatically from the database', 'базадан өзі толады')?></span>
				<? if ($fb): ?>
					<span><?=htmlspecialchars($branches[$fb])?>: <?=htmlspecialchars(sprintf(t::w('own costs + share of common costs (%s). Cost — by the cost price of goods sold by the branch. «Add entry» writes only to this branch', 'өз шығыны + ортақ шығынның үлесі (%s). Себес — точка сатқан тауардың өзіндік құны бойынша. «Запис қосу» тек осы точкаға жазады'), ['orders' => t::w('by number of orders', 'тапсырыс санына қарай'), 'sales' => t::w('by sales', 'сатылымға қарай'), 'fixed' => t::w('fixed %', 'бекітілген %')][$shares['mode']]))?></span>
				<? elseif ($mode != 'y'): ?>
					<span><i class="rnp_lg rnp_lg_in"></i><?=t::h('you write the day costs directly into the grey cell', 'сұр ұяшыққа сол күннің шығынын тікелей жазасыз')?></span>
				<? else: ?>
					<span><?=t::h('Year is view only. To write, use Day, Week or Month', 'Жылда тек қарау. Жазу үшін Күн, Апта не Ай')?></span>
				<? endif ?>
				</div>
			</div>
			<div class="rnp_save" id="rnp_save"></div>
		</div>

		<div class="rnp_wrap">
			<table class="rnp_tb" id="rnp_tb"></table>
		</div>

	</div>

	<script>
		window.rnp = <?=json_encode([
			'month' => $ym,
			'days' => $cols,
			'heads' => $heads,
			'today' => $cur,
			'noplan' => true,
			'fact_label' => t::h('All', 'Барлығы'),
			'single' => $single,
			'fill' => '',
			'pop' => $can_pop && $mode != 'f',
			'mode' => $mode,
			'today_bd' => $today_bd,
			'today_vals' => (object)$today_vals,
			'title' => $title,
			'rows' => $rows,
			'val' => $val,
			'plan' => (object)$plan,
			'edit' => $can_edit,
			'bq' => $fb ? '&b='.$fb : '',
		], JSON_UNESCAPED_UNICODE)?>;
	</script>

<? include "../block/footer.php"; ?>
