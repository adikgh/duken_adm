<? include "../config/core.php";

	//
	if (!$user_id) { header('location: /'); exit(); }


	include_once "ksnap_lib.php";
	include_once "kassa_lib.php";
	require_once __DIR__.'/../config/unit.php'; // un::lbl — тауар өлшемі


	// Кезең: d — күн (әдепкі), w — апта (дүйсенбіден), m — ай, y — жыл. Күн ?time= арқылы таңдалады.
	$k_mode = in_array(@$_GET['mode'], ['d', 'w', 'm', 'y'], true) ? $_GET['mode'] : 'd';
	if ($k_mode != 'd') {
		$k_t = strtotime($time_sort);
		if ($k_mode == 'w') $k_from = date('Y-m-d', strtotime('-'.(intval(date('N', $k_t)) - 1).' day', $k_t));
		elseif ($k_mode == 'm') $k_from = date('Y-m-01', $k_t);
		else $k_from = date('Y-01-01', $k_t);
		$start_cdate = "$k_from 06:00:00";
		$end_cdate = date('Y-m-d 06:00:00', strtotime($k_from.' +1 '.['w' => 'week', 'm' => 'month', 'y' => 'year'][$k_mode]));
	}
	$k_daily = $k_mode == 'd';
	$k_period = ['d' => 'day', 'w' => 'week', 'm' => 'month', 'y' => 'year'][$k_mode];

	// Сүзгілер: точка, кассир
	$branch_id = intval(@$_GET['branch']);
	$k_uid = intval(@$_GET['cashier']);

	// точкалар (батырма түрінде)
	$branches = [];
	$bq = db::query("select * from company_branch where company_id = '".(int)$company."' order by number asc");
	while ($b = mysqli_fetch_assoc($bq)) $branches[(int)$b['id']] = $b;

	// кассирлер: компания қызметкерлері (сату тізіміндегідей)
	$k_users = [];
	foreach (stk::all("select distinct u.id, u.name, u.surname from company_staff s join user u on u.id = s.user_id where s.company_id = ? order by u.name", [(int)$company]) as $cu)
		$k_users[(int)$cu['id']] = trim($cu['name'].' '.$cu['surname']) ?: '#'.$cu['id'];

	// Есеп: кезең бойынша тірі (kassa_lib.php)
	$kc = kas::calc($company, $branch_id, $k_uid, $start_cdate, $end_cdate);
	$ka = $kc['all'];
	foreach ($kc as $kg => $kx) if ($kg != 'all') foreach ($kx as $kk => $kr) if (!array_filter($kr)) unset($kc[$kg][$kk]); // бос жолдар шықпайды
	foreach (array_keys($kc['user']) as $ku) if ($ku && !isset($k_users[$ku])) { $kcu = fun::user($ku); $k_users[$ku] = $kcu ? (trim($kcu['name'].' '.$kcu['surname']) ?: '#'.$ku) : '#'.$ku; }

	// Сақталған күндік сурет (06:00, ksnap_lib.php): белгі және сақталғаннан кейін өзгеріс болды ма
	$k_today = ksnap::today();
	$k_from = date('Y-m-d', strtotime($start_cdate));
	$k_to = date('Y-m-d', strtotime($end_cdate));
	$k_is_today = $k_daily && $k_from == $k_today;
	$k_info = ($k_daily && $k_from < $k_today) ? ksnap::info($company, $branch_id, $k_from) : false;
	$k_changed = false;
	if ($k_info) {
		$k_sv = ksnap::agg($company, $branch_id, $k_from, $k_to, 'all');
		$k_sv = isset($k_sv['all']) ? $k_sv['all']['f'] : ksnap::empty_day()['f'];
		$k_chk = ksnap::calc($company, $branch_id, $k_from, $k_to);
		$k_chk = isset($k_chk[$k_from]) ? $k_chk[$k_from]['f'] : ksnap::empty_day()['f'];
		foreach (['all', 'otk'] as $kk) if ($k_chk[$kk]['number'] != $k_sv[$kk]['number'] || $k_chk[$kk]['total'] != $k_sv[$kk]['total']) $k_changed = true;
	}

	// Смена тізімі (pos.duken.c/shift, 005_shift_cash.sql): таңдалған кезеңде ашық болған сменалар және енгізу/алу жолдары
	$ksh = []; $ksh_mv = [];
	$ksh_ok = mysqli_num_rows(db::query("SHOW COLUMNS FROM `retail_shifts` LIKE 'status'")) > 0 && mysqli_num_rows(db::query("SHOW TABLES LIKE 'retail_shift_cash'")) > 0;
	if ($ksh_ok) {
		$kw = "company_id = ?"; $kp = [(int)$company];
		if ($branch_id) { $kw .= " and branch_id = ?"; $kp[] = $branch_id; }
		if ($k_uid) { $kw .= " and user_id = ?"; $kp[] = $k_uid; }
		$ksh = stk::all("select * from retail_shifts where $kw and ins_dt < ? and (close_dt is null or close_dt >= ?) order by ins_dt desc limit 200", array_merge($kp, [$end_cdate, $start_cdate]));
		if ($ksh) foreach (stk::all("select * from retail_shift_cash where shift_id in (".implode(',', array_map('intval', array_column($ksh, 'id'))).") order by id") as $kmv) $ksh_mv[$kmv['shift_id']][] = $kmv;
	}
	// Z салыстыру: кезең ішінде толық ашылып-жабылған сменалар бойынша «болуы тиіс − бастапқы ақша»
	$kz = ['n' => 0, 'sum' => 0, 'part' => 0];
	foreach ($ksh as $kr) {
		if ($kr['status'] == 'closed' && $kr['expected_cash'] !== null && $kr['ins_dt'] >= $start_cdate && $kr['close_dt'] < $end_cdate) { $kz['n']++; $kz['sum'] += (int)$kr['expected_cash'] - (int)$kr['opening_cash']; }
		else $kz['part']++;
	}

	// ақша пішімі: 12 300 ₸, теріс −1 800 ₸
	$km = function ($n) { $n = (int)$n; return ($n < 0 ? '−' : '').number_format(abs($n), 0, '', ' ').' ₸'; };
	$k_url = function ($set) { return '?'.htmlspecialchars(http_build_query(array_merge($_GET, $set))); };
	$k_dp = $ka['dp_cash'] + $ka['dp_qr'] + $ka['dp_tr'] + $ka['dp_bank'];

	// Алдыңғы кезең (салыстыру үшін): күн → кеше, апта → өткен апта, ай → өткен ай, жыл → өткен жыл
	$k_unit = ['d' => 'day', 'w' => 'week', 'm' => 'month', 'y' => 'year'][$k_mode];
	$kp = kas::calc($company, $branch_id, $k_uid, date('Y-m-d H:i:s', strtotime($start_cdate.' -1 '.$k_unit)), $start_cdate)['all'];
	$k_prev_name = ['d' => 'кеше', 'w' => 'өткен апта', 'm' => 'өткен ай', 'y' => 'өткен жыл'][$k_mode];
	$k_delta = function ($cur, $prev, $inv = false) {
		if (!$prev) return '';
		$p = (int)round(($cur - $prev) / abs($prev) * 100);
		$good = $inv ? $p < 0 : $p > 0;
		return '<span class="st_delta '.($p == 0 ? 'st_eq' : ($good ? 'st_up' : 'st_down')).'"><i class="fas '.($p > 0 ? 'fa-arrow-up' : ($p < 0 ? 'fa-arrow-down' : 'fa-equals')).'"></i>'.abs($p).'%</span>';
	};

	// Сағат бойынша түсім және ең көп сатылған 5 тауар (сүзгі kas::calc-пен бірдей)
	$kf = "o.company_id = ? and o.ins_dt >= ? and o.ins_dt < ? and o.number is not null and (o.order_status is null or o.order_status not in (".implode(',', kas::BAD)."))";
	$kfp = [(int)$company, $start_cdate, $end_cdate];
	if ($branch_id) { $kf .= " and o.branch_id = ?"; $kfp[] = $branch_id; }
	if ($k_uid) { $kf .= " and o.user_id = ?"; $kfp[] = $k_uid; }
	$k_hours = array_fill(0, 24, 0);
	foreach (stk::all("select hour(o.ins_dt) h, sum(o.total) t from retail_orders o where $kf group by h", $kfp) as $r) $k_hours[(int)$r['h']] = (int)$r['t'];
	$k_hmax = max(1, max($k_hours));
	$k_top = stk::all("select op.product_id, coalesce(nullif(p.name_kz, ''), p.name_ru, concat('#', op.product_id)) nm, p.unit,
			sum(if(ifnull(op.weight, 0) > 0, op.weight, op.quantity)) q, sum(op.price * op.quantity) t
		from retail_orders_products op join retail_orders o on o.id = op.order_id left join product p on p.id = op.product_id
		where $kf group by op.product_id order by t desc limit 5", $kfp);
	$k_tmax = $k_top ? max(1, (int)$k_top[0]['t']) : 1;


	// site setting
	$menu_name = 'kassa';
	$page_name = 'Касса';
	$page_key = 'Cashbox';
	$site_set['view_dt'] = 1;
	$css = ['stats', 'opiu', 'ksnap', 'kassa'];
	$js = ['kassa', 'ksnap'];
?>
<? include "../block/header.php"; ?>

	<div class="bl_c k_page st_page" data-ajx-nav=".k_page">

		<!-- сүзгі: кезең, күн (‹ ›), кассир, точка -->
		<div class="uc_ui69 k_bar">
			<div class="rnp_seg"><? foreach (['d' => 'Күн', 'w' => 'Апта', 'm' => 'Ай', 'y' => 'Жыл'] as $k => $n): ?><a class="rnp_seg_i<?=$k == $k_mode ? ' rnp_seg_act' : ''?>" href="<?=$k_url(['mode' => $k])?>"><?=$n?></a><? endforeach ?></div>
			<div><input class="form_dt on_sort_time" type="date" data-period="<?=$k_period?>" value="<?=date('Y-m-d', strtotime("$start_cdate"))?>"></div>
			<? if (count($k_users) > 1 || $k_uid): ?>
				<select class="k_cs" aria-label="<?=t::w('Cashier', 'Кассир')?>" onchange="location.href = this.value">
					<option value="<?=$k_url(['cashier' => 0])?>"><?=t::w('Cashier: all', 'Кассир: барлығы')?></option>
					<? foreach ($k_users as $ku => $kn): ?><option value="<?=$k_url(['cashier' => $ku])?>" <?=($k_uid == $ku ? 'selected' : '')?>><?=htmlspecialchars($kn)?></option><? endforeach ?>
				</select>
			<? endif ?>
			<? if (count($branches) > 1): ?>
				<div class="k_br">
					<a class="k_br_i <?=(!$branch_id?'k_br_act':'')?>" href="<?=$k_url(['branch' => 0])?>"><i class="fal fa-store"></i><span><?=t::w('Branch: all', 'Барлық точка')?></span></a>
					<? foreach ($branches as $branch_d): ?>
						<a class="k_br_i <?=($branch_id == $branch_d['id']?'k_br_act':'')?>" href="<?=$k_url(['branch' => $branch_d['id']])?>"><span><?=htmlspecialchars($branch_d['name'])?></span></a>
					<? endforeach ?>
				</div>
			<? endif ?>
		</div>

		<!-- күндік сурет: сақталған (06:00) не тірі -->
		<div class="ks_info">
			<? if ($k_info): ?>
				<span class="ks_saved"><i class="fal fa-lock"></i> <?=t::w('Saved report', 'Сақталған есеп')?> · <?=date('d.m H:i', strtotime($k_info['ins_dt']))?><?=($k_info['auto'] ? ' · '.t::w('auto', 'автомат') : '')?></span>
				<? if ($k_changed): ?><span class="ks_chg"><i class="fal fa-exclamation-triangle"></i> <?=t::w('Sales changed after saving', 'Сақталғаннан кейін сатылым өзгерді')?></span><? endif ?>
				<? if (@$user_right['positions_id'] != 3): ?><span class="ks_resave" data-day="<?=$k_from?>"><i class="fal fa-sync"></i> <?=t::w('Re-save', 'Қайта сақтау')?></span><? endif ?>
			<? elseif ($k_is_today): ?>
				<span class="ks_live"><i class="fal fa-circle"></i> <?=t::w('Today is still open · the report is saved at 06:00', 'Бүгінгі күн әлі жабылмаған · есеп 06:00-де сақталады')?></span>
			<? endif ?>
		</div>

		<!-- 1. Негізгі көрсеткіштер (алдыңғы кезеңмен салыстыру) -->
		<div class="st_kpis k_kpis">
			<div class="st_kpi" data-k="sales">
				<div class="st_kpi_h"><i class="fal fa-wallet"></i><?=t::w('Kassa revenue', 'Түсім')?></div>
				<div class="st_kpi_v"><span class="k_v"><?=$km($ka['sum'])?></span> <?=$k_delta($ka['sum'], $kp['sum'])?></div>
				<div class="st_kpi_s"><?=$k_prev_name?>: <?=$km($kp['sum'])?></div>
			</div>
			<div class="st_kpi" data-k="cnt">
				<div class="st_kpi_h"><i class="fal fa-receipt"></i><?=t::w('Kassa receipts', 'Чек саны')?></div>
				<div class="st_kpi_v"><span class="k_v"><?=number_format($ka['n'], 0, '', ' ')?></span> <?=$k_delta($ka['n'], $kp['n'])?></div>
				<div class="st_kpi_s"><?=$k_prev_name?>: <?=number_format($kp['n'], 0, '', ' ')?></div>
			</div>
			<div class="st_kpi" data-k="avg">
				<div class="st_kpi_h"><i class="fal fa-shopping-basket"></i><?=t::w('Average check', 'Орташа чек')?></div>
				<div class="st_kpi_v"><span class="k_v"><?=$km(kas::avg($ka))?></span> <?=$k_delta(kas::avg($ka), kas::avg($kp))?></div>
				<div class="st_kpi_s"><?=$k_prev_name?>: <?=$km(kas::avg($kp))?></div>
			</div>
			<div class="st_kpi" data-k="ret">
				<div class="st_kpi_h"><i class="fal fa-undo"></i><?=t::w('Returns', 'Қайтарулар')?></div>
				<div class="st_kpi_v"><span class="k_v"><?=$km(-$ka['r_sum'])?></span> <?=$k_delta($ka['r_sum'], $kp['r_sum'], true)?></div>
				<div class="st_kpi_s"><?=$ka['r_n']?> <?=t::w('Kassa return docs', 'құжат')?> · <?=$k_prev_name?>: <?=$km(-$kp['r_sum'])?></div>
			</div>
			<div class="st_kpi st_kpi_main" data-k="net">
				<div class="st_kpi_h"><i class="fal fa-coins"></i><?=t::w('Net revenue', 'Таза түсім')?></div>
				<div class="st_kpi_v"><span class="k_v"><?=$km(kas::net($ka))?></span> <?=$k_delta(kas::net($ka), kas::net($kp))?></div>
				<div class="st_kpi_s"><?=$k_prev_name?>: <?=$km(kas::net($kp))?></div>
			</div>
			<div class="st_kpi" data-k="drawer">
				<div class="st_kpi_h"><i class="fal fa-cash-register"></i><?=t::w('Cash to the drawer', 'Кассадағы қолма-қол')?></div>
				<div class="st_kpi_v"><span class="k_v"><?=$km(kas::drawer($ka))?></span></div>
				<div class="st_kpi_s"><?=t::w('cash sales − returns + in − out', 'сатылым − қайтару + енгізу − алу')?></div>
			</div>
		</div>
		<? $k_more = array_filter([
			$ka['o_n'] ? t::w('Cancelled', 'Бас тартылған').': '.$ka['o_n'].' · '.$km($ka['o_sum']) : '',
			$ka['disc'] ? t::w('Discounts', 'Жеңілдік').': '.$km($ka['disc']).' ('.$ka['disc_n'].')' : '',
			$ka['cashback'] ? t::w('Cashback', 'Кэшбэкпен төленді').': '.$km($ka['cashback']) : '',
			$ka['in'] ? t::w('Cash in', 'Енгізілді').': '.$km($ka['in']) : '',
			$ka['out'] ? t::w('Cash out', 'Алынды').': '.$km($ka['out']) : '',
		]); ?>
		<? if ($k_more): ?><div class="k_chips"><? foreach ($k_more as $km_t): ?><span class="k_chip"><?=$km_t?></span><? endforeach ?></div><? endif ?>

		<div class="k_grid">
			<!-- 2. Төлем түрлері: аралас төлем бөліктеріне бөлінген -->
			<div class="st_card">
				<div class="st_card_h"><div><?=t::w('Payment types', 'Төлем түрлері')?></div><div class="st_card_hs"><?=t::w('mixed payments are split', 'аралас төлем бөлінген')?></div></div>
				<? $k_pays = [ // ретімен: Перевод, Kaspi QR, Карта, Қолма-қол (+ Қарызға)
					'bank' => [paytp::name('bank'), 'fa-exchange', '#7c5cdb', $ka['bank'], $ka['r_bank'], $ka['dp_bank']],
					'qr'   => ['Kaspi QR', 'fa-qrcode', '#f14635', $ka['qr'], $ka['r_qr'], $ka['dp_qr']],
					'tr'   => [paytp::name('transfer'), 'fa-credit-card', '#3b82f6', $ka['tr'], $ka['r_tr'], $ka['dp_tr']],
					'cash' => [t::w('Cash', 'Қолма-қол'), 'fa-money-bill-wave', '#0EA768', $ka['cash'], $ka['r_cash'], $ka['dp_cash']],
					'debt' => [t::w('On debt', 'Қарызға'), 'fa-hand-holding-usd', '#e9a100', $ka['debt'], $ka['r_debt'], -$k_dp],
				];
				if (!paytp::bank_ok()) unset($k_pays['bank']);
				unset($k_pays['debt']); // қарыз алынды (иесі, 2026-12-09) — жол көрсетілмейді, деректер базада қалады ?>
				<div class="st_list">
					<? foreach ($k_pays as $pk => [$pn, $pi, $pc, $p_s, $p_r, $p_d]): $p_net = $p_s - $p_r + $p_d; ?>
					<div class="st_li st_li_bar k_pay<?=(!$p_s && !$p_r && !$p_d ? ' k_zero' : '')?>" data-k="pay_<?=$pk?>">
						<div class="st_li_n"><i class="fal <?=$pi?>" style="color:<?=$pc?>"></i><?=$pn?></div>
						<div class="st_li_p"><?=$ka['sum'] ? round($p_s / $ka['sum'] * 100) : 0?>%</div>
						<div class="st_li_v"><?=$km($p_s)?></div>
						<div class="st_li_line"><div style="width:<?=$ka['sum'] ? round($p_s / $ka['sum'] * 100, 1) : 0?>%;background:<?=$pc?>"></div></div>
						<div class="k_pay_s"><? if ($p_r): ?><?=t::w('returns', 'қайтару')?> <?=$km(-$p_r)?> · <? endif ?><? if ($p_d): ?><?=$pk == 'debt' ? t::w('repaid', 'өтелді') : t::w('debt repaid', 'қарыз өтеу')?> <?=$km($p_d)?> · <? endif ?><?=t::w('net', 'таза')?> <b class="k_net"><?=$km($p_net)?></b></div>
					</div>
					<? endforeach ?>
				</div>
			</div>

			<!-- 3. Сағат бойынша түсім -->
			<div class="st_card">
				<div class="st_card_h"><div><?=t::w('By hour', 'Сағат бойынша')?></div><? $kbh = array_search(max($k_hours), $k_hours); if ($k_hours[$kbh]): ?><div class="st_card_hs"><?=t::w('busiest', 'ең көп')?>: <?=sprintf('%02d:00', $kbh)?> · <?=$km($k_hours[$kbh])?></div><? endif ?></div>
				<div class="k_hours">
					<? foreach (array_merge(range(6, 23), range(0, 5)) as $h): $hv = $k_hours[$h]; ?>
						<div class="k_hr<?=($hv ? '' : ' k_hr_0')?>" data-tip="<?=sprintf('%02d:00', $h)?> · <?=$km($hv)?>"><div class="k_hr_b" style="height:<?=$hv ? max(3, round($hv / $k_hmax * 100)) : 0?>%"></div><span><?=($h % 3 == 0 ? sprintf('%02d', $h) : '')?></span></div>
					<? endforeach ?>
				</div>
			</div>
		</div>

		<!-- 4. Кассирлер (және точкалар) -->
		<? foreach (['user' => [t::w('Cashier', 'Кассир'), $k_users, t::w('By cashier', 'Кассирлер')], 'branch' => [t::w('Branch', 'Точка'), array_map(function ($b) { return $b['name']; }, $branches), t::w('By branch', 'Точкалар')]] as $kg => [$kgn, $kgl, $kgh]): if (!$kc[$kg] || ($kg == 'branch' && count($kc[$kg]) < 2)) continue; ?>
		<div class="st_card k_tcard">
			<div class="st_card_h"><div><?=$kgh?></div></div>
			<div class="k_tw"><table class="k_t" data-k="by_<?=$kg?>">
				<thead><tr><th><?=$kgn?></th><th class="k_r"><?=t::w('Receipts', 'Чек')?></th><th class="k_r"><?=t::w('Sales', 'Сатылым')?></th><th class="k_r"><?=t::w('Returns', 'Қайтару')?></th><th class="k_r"><?=t::w('Net', 'Таза түсім')?></th><th class="k_r"><?=t::w('Average check', 'Орташа чек')?></th><th class="k_r"><?=t::w('Cash to drawer', 'Кассаға қолма-қол')?></th></tr></thead>
				<tbody>
				<? foreach ($kc[$kg] as $gk => $gr): if (!$gr['n'] && !$gr['r_n'] && !$gr['in'] && !$gr['out'] && !$gr['dp_cash'] && !$gr['dp_qr'] && !$gr['dp_tr'] && !$gr['dp_bank']) continue; ?>
					<tr data-id="<?=(int)$gk?>">
						<td><b><?=htmlspecialchars(isset($kgl[$gk]) ? $kgl[$gk] : ($gk ? '#'.$gk : '—'))?></b></td>
						<td class="k_r"><?=$gr['n']?></td>
						<td class="k_r"><?=$km($gr['sum'])?></td>
						<td class="k_r<?=($gr['r_sum'] ? ' k_neg' : ' k_mut')?>"><?=$km(-$gr['r_sum'])?></td>
						<td class="k_r"><b><?=$km(kas::net($gr))?></b></td>
						<td class="k_r"><?=$km(kas::avg($gr))?></td>
						<td class="k_r"><?=$km(kas::drawer($gr))?></td>
					</tr>
				<? endforeach ?>
				</tbody>
			</table></div>
		</div>
		<? endforeach ?>

		<!-- 5. Сменалар: бастапқы ақша, енгізу/алу, болуы тиіс / санап тапсырылған / айырма -->
		<? if ($ksh_ok && $ksh): ?>
		<div class="st_card k_tcard">
			<div class="st_card_h"><div><?=t::w('Shifts', 'Сменалар')?></div>
				<? if ($kz['n']): $kz_ok = !$kz['part'] && $kz['sum'] == kas::drawer($ka); ?><div class="st_card_hs"><?=t::w('Closed shifts (Z)', 'Жабылған сменалар (Z)')?>: <?=$kz['n']?><? if (!$kz['part']): ?> · <span class="<?=$kz_ok ? 'k_pos' : 'k_neg'?>"><?=$kz_ok ? t::w('matches the report', 'есеппен сәйкес') : t::w('difference', 'айырма').' '.$km($kz['sum'] - kas::drawer($ka))?></span><? endif ?></div><? endif ?>
			</div>
			<div class="k_tw"><table class="k_t ksh_tb">
				<thead><tr><th>№ / Z</th><th><?=t::w('Cashier', 'Кассир')?></th><th><?=t::w('Opened — closed', 'Ашылды — жабылды')?></th><th class="k_r"><?=t::w('Kassa shift opening', 'Бастапқы')?></th><th class="k_r"><?=t::w('Cash sales', 'Қолма-қол сатылым')?></th><th class="k_r"><?=t::w('In / out', 'Енгізу / алу')?></th><th class="k_r"><?=t::w('Expected', 'Болуы тиіс')?></th><th class="k_r"><?=t::w('Counted', 'Санап тапсырылды')?></th><th class="k_r"><?=t::w('Difference', 'Айырма')?></th></tr></thead>
				<tbody>
				<? foreach ($ksh as $ksi => $kr): $khide = $ksi >= 8 ? ' class="k_hide"' : ''; $kopen = $kr['status'] == 'open'; $kdf = $kr['diff'] === null ? null : (int)$kr['diff']; $kcu = fun::user($kr['user_id']); ?>
					<tr data-shift="<?=(int)$kr['id']?>"<?=$khide?>>
						<td><b><?=$kopen ? '№'.(int)$kr['number'] : 'Z'.(int)$kr['z_number']?></b></td>
						<td><?=htmlspecialchars(trim(@$kcu['name'].' '.@$kcu['surname']))?></td>
						<td class="k_nw"><?=date('d.m H:i', strtotime($kr['ins_dt']))?> — <?=$kopen ? '<span class="k_open">'.t::w('open', 'ашық').'</span>' : date('d.m H:i', strtotime($kr['close_dt']))?></td>
						<td class="k_r"><?=$km($kr['opening_cash'])?></td>
						<td class="k_r"><?=$km($kr['pay_cash'])?></td>
						<td class="k_r"><span class="k_pos">+<?=number_format((int)$kr['cash_in'], 0, '', ' ')?></span> / <span class="k_neg">−<?=number_format((int)$kr['cash_out'], 0, '', ' ')?></span></td>
						<td class="k_r"><?=$kr['expected_cash'] === null ? '—' : $km($kr['expected_cash'])?></td>
						<td class="k_r"><?=$kr['counted_cash'] === null ? '—' : $km($kr['counted_cash'])?></td>
						<td class="k_r"><? if ($kdf === null): ?>—<? else: ?><span class="k_diff <?=$kdf === 0 ? 'k_diff_ok' : ($kdf > 0 ? 'k_diff_p' : 'k_diff_n')?>"><?=$kdf > 0 ? '+' : ($kdf < 0 ? '−' : '')?><?=number_format(abs($kdf), 0, '', ' ')?> ₸</span><? endif ?></td>
					</tr>
					<? if (!empty($ksh_mv[$kr['id']])): ?>
					<tr class="ksh_mv<?=($khide ? ' k_hide' : '')?>"><td colspan="9">
						<? foreach ($ksh_mv[$kr['id']] as $kmv): ?><span class="k_mv"><?=date('H:i', strtotime($kmv['ins_dt']))?> <b class="<?=$kmv['type'] == 'in' ? 'k_pos' : 'k_neg'?>"><?=$kmv['type'] == 'in' ? '+' : '−'?><?=number_format((int)$kmv['amount'], 0, '', ' ')?></b> <?=htmlspecialchars($kmv['category'])?><?=$kmv['comment'] !== '' ? ' · '.htmlspecialchars($kmv['comment']) : ''?></span><? endforeach ?>
					</td></tr>
					<? endif ?>
				<? endforeach ?>
				</tbody>
			</table></div>
			<? if (count($ksh) > 8): ?><button type="button" class="k_showall" onclick="this.closest('.st_card').classList.add('k_all'); this.remove()"><?=t::w('Show all shifts', 'Барлық смена')?> (<?=count($ksh)?>)</button><? endif ?>
		</div>
		<? endif ?>

		<!-- 6. Ең көп сатылған 5 тауар -->
		<? if ($k_top): ?>
		<div class="st_card">
			<div class="st_card_h"><div><?=t::w('Top 5 products', 'Ең көп сатылған 5 тауар')?></div><a class="st_card_hs k_more" href="/dashboard/order_product.php?time=<?=htmlspecialchars($k_from)?>"><?=t::w('All products', 'Барлық тауар')?> →</a></div>
			<div class="st_list">
				<? foreach ($k_top as $i => $tp): ?>
				<div class="st_li st_li_bar">
					<div class="st_li_n"><span class="st_rank"><?=$i + 1?></span><?=htmlspecialchars(trim(strip_tags(html_entity_decode((string)$tp['nm']))))?></div>
					<div class="st_li_p"><?=str_replace('.', ',', rtrim(rtrim(number_format((float)$tp['q'], 3, '.', ''), '0'), '.'))?> <?=htmlspecialchars(un::lbl($tp['unit']))?></div>
					<div class="st_li_v"><?=$km($tp['t'])?></div>
					<div class="st_li_line"><div style="width:<?=round($tp['t'] / $k_tmax * 100, 1)?>%"></div></div>
				</div>
				<? endforeach ?>
			</div>
		</div>
		<? endif ?>

	</div>

<? include "../block/footer.php"; ?>
