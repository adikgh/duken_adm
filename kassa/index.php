<? include "../config/core.php";

	// 
	if (!$user_id) { header('location: /'); exit(); }


    $company_d = mysqli_fetch_assoc(db::query("SELECT * FROM company WHERE `id` = '$company'"));




	include_once "ksnap_lib.php";
    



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
	$k_daily = $k_mode == 'd'; // курьердің шығын / қолма-қол енгізу тек күндік көріністе
	$k_modes = ['d' => t::w('Daily', 'Күндік'), 'w' => t::w('Weekly', 'Апталық'), 'm' => t::w('Monthly', 'Айлық'), 'y' => t::w('Yearly', 'Жылдық')];
	$k_next = ['d' => 'w', 'w' => 'm', 'm' => 'y', 'y' => 'd'][$k_mode];
	$k_period = ['d' => 'day', 'w' => 'week', 'm' => 'month', 'y' => 'year'][$k_mode];


	// Жалпы есеп: формат бойынша жолдар, төлем түрлері бойынша бағандар
	$branch_id = intval(@$_GET['branch']);
	$br_cond = $branch_id ? " and branch_id = '$branch_id'" : "";
	$k_rows = [
		'all'  => ['name' => t::w('All', 'Барлығы'),  'cond' => "order_status in (1, 8, 2, 11, 3, 9, 4, 6, 10)"],
		'yo'   => ['name' => t::w('type:Собой', 'Өзімен'),   'cond' => "order_type = 2 and order_status in (1, 8, 2, 11, 3, 9, 4, 6, 10)"],
		'dl'   => ['name' => t::w('type:Жеткізу', 'Жеткізу'),  'cond' => "order_type = 1 and order_status in (1, 8, 2, 11, 3, 9, 4, 6, 10)"],
		'cf'   => ['name' => t::w('Cafe', 'Кафе'),     'cond' => "order_type = 4 and order_status in (1, 8, 2, 11, 3, 9, 4, 6, 10)"],
		'sv'   => ['name' => t::w('type:Сервис', 'Сервис'),   'cond' => "order_type = 3 and order_status in (1, 8, 2, 11, 3, 9, 4, 6, 10)"],
		'ret'  => ['name' => t::w('Returns (deducted)', 'Қайтару (шегерілген)'), 'cond' => ''], // retail_return құжаттары: жоғарыдағы жолдардан шегерілген, мұнда сомасы (ksnap::calc)
		'otk'  => ['name' => t::w('st:Отказ', 'Отказ'),    'cond' => "order_status in (5, 6, 10)"],
	];
	// Формат кестесі (2026-11-26): Предоплата мен Доплата — Нал / QR / Аударым / RED бойынша (ksnap::split), соңында курьер жалақысы
	$k_pay = ['cash' => t::w('Cash short', 'Нал'), 'qr' => 'QR', 'tr' => t::w('Transfer', 'Аударым'), 'red' => 'RED'];
	$k_grp = ['pp' => ['cash', 'qr', 'tr', 'red'], 'dp' => ['cash', 'qr', 'tr']]; // RED доплата болмайды; курьердің Kaspi-ге алғаны — Доплата QR
	$k_cols = ['pay_cash', 'pay_qr', 'pay_transfer', 'pay_prepay', 'pay_red', 'pay_delivery']; // ескі сақталған отказ жолын тексеру үшін

	// точкалар (батырма түрінде)
	$branches = [];
	$bq = db::query("select * from company_branch where company_id = '$company' order by number asc");
	while ($b = mysqli_fetch_assoc($bq)) $branches[] = $b;

	// Есеп: өткен күндер — 06:00-де сақталған суреттен (company_kassa_day), бүгін — тапсырыстардан тірі есеп
	$k_today = ksnap::today();
	$k_from = date('Y-m-d', strtotime($start_cdate));
	$k_to = date('Y-m-d', strtotime($end_cdate));
	$k_days = ksnap::agg($company, $branch_id, $k_from, $k_to, 'day');
	ksnap::fill_split($k_days, $company, $branch_id); // ескі суретте Предоплата / Доплата жоқ күндер — тапсырыстардан
	$k_all = [];
	foreach ($k_days as $kd) ksnap::merge($k_all, 'all', $kd);
	$k_d = isset($k_all['all']) ? $k_all['all'] : ksnap::empty_day();
	$k_is_today = $k_daily && $k_from == $k_today; // енгізу тек бүгін
	$k_info = ($k_daily && $k_from < $k_today) ? ksnap::info($company, $branch_id, $k_from) : false;
	$k_changed = false;
	if ($k_info) { // сақталғаннан кейін тапсырыстар өзгерді ме
		$k_chk = ksnap::calc($company, $branch_id, $k_from, $k_to);
		$k_chk = isset($k_chk[$k_from]) ? $k_chk[$k_from]['f'] : ksnap::empty_day()['f'];
		foreach (['all', 'otk'] as $kk) if ($k_chk[$kk]['number'] != $k_d['f'][$kk]['number'] || $k_chk[$kk]['total'] != $k_d['f'][$kk]['total']) $k_changed = true;
	}

	// Отказ жолы: ескі сақталған есептерде төлем бағандары жазылмаған — сондай болса тапсырыстардан тірі есептейміз
	$k_otk = $k_d['f']['otk'];
	$k_otk_pay = 0;
	foreach ($k_cols as $ck) $k_otk_pay += intval($k_otk[$ck]);
	if ($k_otk['refused'] > 0 && !$k_otk_pay) {
		foreach ($k_cols as $ck) $k_otk[$ck] = 0;
		$q = db::query("select * from retail_orders where ins_dt >= '$start_cdate' and ins_dt < '$end_cdate' and company_id = '$company' and number is not null and order_status in (5, 6, 10) $br_cond");
		while ($q && $o = mysqli_fetch_assoc($q)) {
			$k_otk['pay_qr'] += intval($o['pay_qr']);
			$k_otk['pay_cash'] += intval($o['pay_cash']);
			$k_otk['pay_transfer'] += intval(@$o['pay_transfer']);
			if (intval(@$o['pay_red']) > 0) $k_otk['pay_red'] += (@$o['prepay_method'] == 'red' && intval(@$o['pay_prepay']) > 0) ? intval($o['pay_prepay']) : intval($o['total']);
			$k_otk['pay_prepay'] += intval(@$o['pay_prepay']);
			$k_otk['pay_delivery'] += intval($o['pay_delivery']);
		}
	}
	$k_d['f']['otk'] = $k_otk;

	// Смена тізімі (pos.duken.c/shift, 005_shift_cash.sql): таңдалған кезеңде ашылған/жабылған сменалар және олардың енгізу/алу жолдары
	$ksh = []; $ksh_mv = [];
	$ksh_ok = mysqli_num_rows(db::query("SHOW COLUMNS FROM `retail_shifts` LIKE 'status'")) > 0 && mysqli_num_rows(db::query("SHOW TABLES LIKE 'retail_shift_cash'")) > 0;
	if ($ksh_ok) {
		$ksh = stk::all("select * from retail_shifts where company_id = ?".($branch_id ? " and branch_id = ".(int)$branch_id : '')." and ins_dt < ? and (close_dt is null or close_dt >= ?) order by ins_dt desc limit 200", [(int)$company, $end_cdate, $start_cdate]);
		if ($ksh) foreach (stk::all("select * from retail_shift_cash where shift_id in (".implode(',', array_map('intval', array_column($ksh, 'id'))).") order by id") as $kmv) $ksh_mv[$kmv['shift_id']][] = $kmv;
	}

	$k_sum = [];
	foreach ($k_rows as $key => $row) {
		$r = $k_d['f'][$key];
		if ($key == 'otk') $r['total'] = intval($r['refused']); // отказ: тапсырыстардың толық сомасы (түсімге кірмейді)
		$r['srd'] = ($r['number'] && $key != 'ret') ? intval($r['total'] / $r['number']) : 0;
		$k_sum[$key] = $r;
	}








    // if (@$_GET['time']) {
    //     $time_sort = $_GET['time'];
    //     $start_cdate = date('Y-m-d 06:00:00', strtotime("$date $time_sort day"));
    //     $end_cdate = date('Y-m-d 06:00:00', strtotime("$start_cdate +1 day"));
    // }





	// site setting
	$menu_name = 'kassa';
	$page_name = 'Касса';
	$page_key = 'Cashbox';
	$site_set['view_dt'] = 1;
	$css = ['kassa', 'opiu', 'ksnap'];
	$js = ['kassa', 'ksnap'];
?>
<? include "../block/header.php"; ?>

	<div class="bl_c k_page" data-ajx-nav=".k_page">

			<div class="">
				<div class="uc_ui69">

					<!-- бір батырма: басқан сайын Күндік → Апталық → Айлық → Жылдық ауысады -->
					<div class="rnp_seg"><? foreach (['d' => 'Күн', 'w' => 'Апта', 'm' => 'Ай', 'y' => 'Жыл'] as $k => $n): ?><a class="rnp_seg_i<?=$k == $k_mode ? ' rnp_seg_act' : ''?>" href="?<?=http_build_query(array_merge($_GET, ['mode' => $k]))?>"><?=$n?></a><? endforeach ?></div>

                	<div class="">
						<input class="form_dt on_sort_time" type="date" data-period="<?=$k_period?>" name="" id="" value="<?=date('Y-m-d', strtotime("$start_cdate"))?>">
					</div>

 					<? if (count($branches)): ?>
						<div class="k_br">
							<a class="k_br_i <?=(!$branch_id?'k_br_act':'')?>" href="?<?=http_build_query(array_merge($_GET, ['branch' => 0]))?>"><i class="fal fa-store"></i><span><?=t::w('Branch: all', 'Барлық точка')?></span></a>
							<? foreach ($branches as $branch_d): ?>
								<a class="k_br_i <?=($branch_id == $branch_d['id']?'k_br_act':'')?>" href="?<?=http_build_query(array_merge($_GET, ['branch' => $branch_d['id']]))?>"><span><?=htmlspecialchars($branch_d['name'])?></span></a>
							<? endforeach ?>
						</div>
					<? endif ?>
					
				</div>
			</div>

            <!-- есеп қайдан: сақталған (06:00) не тірі -->
            <div class="ks_info">
                <? if ($k_info): ?>
                    <span class="ks_saved"><i class="fal fa-lock"></i> <?=t::w('Saved report', 'Сақталған есеп')?> · <?=date('d.m H:i', strtotime($k_info['ins_dt']))?><?=($k_info['auto'] ? ' · '.t::w('auto', 'автомат') : '')?></span>
                    <? if ($k_changed): ?><span class="ks_chg"><i class="fal fa-exclamation-triangle"></i> <?=t::w('Orders changed after saving', 'Сақталғаннан кейін тапсырыс өзгерді')?></span><? endif ?>
                    <? if (@$user_right['positions_id'] != 3): ?><span class="ks_resave" data-day="<?=$k_from?>"><i class="fal fa-sync"></i> <?=t::w('Re-save', 'Қайта сақтау')?></span><? endif ?>
                <? elseif ($k_is_today): ?>
                    <span class="ks_live"><i class="fal fa-circle"></i> <?=t::w('Today is still open · the report is saved at 06:00', 'Бүгінгі күн әлі жабылмаған · есеп 06:00-де сақталады')?></span>
                <? elseif (!$k_daily): ?>
                    <span class="ks_live"><i class="fal fa-database"></i> <?=t::w('Past days from saved reports', 'Өткен күндер — сақталған есептен')?><?=(($k_today >= $k_from && $k_today < $k_to) ? t::w(', today live', ', бүгін — тірі') : '')?></span>
                <? endif ?>
            </div>

            <div class="table4">

				<table class="k_fmt_tb"><!-- топтар арасында тік сызық (kf_s), топ аты ортада (kassa.css) -->
                    <thead>
                        <tr class="kf_g">
                            <td rowspan="2"><b><?=t::w('Format', 'Формат')?></b></td>
                            <td rowspan="2"><?=t::w('Qty', 'Саны')?></td>
                            <td rowspan="2"><?=t::w('Average check', 'Орташа чек')?></td>
                            <td rowspan="2"><?=t::w('Total', 'Жалпы')?></td>
                            <td colspan="4" class="kf_s kf_h"><?=t::w('Prepayment', 'Предоплата')?></td>
                            <td colspan="3" class="kf_s kf_h"><?=t::w('Additional payment', 'Доплата')?></td>
                        </tr>
                        <tr class="kf_sub">
                            <? foreach ($k_grp as $kg => $kp): foreach ($kp as $pk): ?><td class="<?=($pk == 'cash' ? 'kf_s' : '')?>"><?=$k_pay[$pk]?></td><? endforeach; endforeach ?>
                        </tr>
                        <? foreach ($k_rows as $key => $row): $r = $k_sum[$key]; ?>
                        <tr class="<?=($key=='all'?'k_row_all':'')?> <?=($key=='otk' || $key=='ret'?'k_row_otk':'')?> <?=(!$r['number']?'k_row_zero':'')?>">
                            <td><?=$row['name']?></td>
                            <td><?=$r['number']?></td>
                            <td class="fr_price"><?=$r['srd']?></td>
                            <td>
                                <div class="fr_price"><?=$r['total']?></div>
                                <? if ($key == 'otk' && $r['kept']): ?><div class="k_cr_sub"><span class="k_cr_c"><?=t::w('Kept', 'Бізде қалды')?> <?=number_format($r['kept'], 0, '', ' ')?></span></div><? endif ?>
                            </td>
                            <? foreach ($k_grp as $kg => $kp): foreach ($kp as $pk): ?><td class="fr_price<?=($pk == 'cash' ? ' kf_s' : '')?>"><?=intval(@$r[$kg.'_'.$pk])?></td><? endforeach; endforeach ?>
                        </tr>
                        <? endforeach ?>
                    </thead>
                </table>

			</div>


            <? if ($ksh_ok && $ksh): ?>
            <div class="ksh_h"><?=t::w('Shifts', 'Сменалар')?></div>
            <div class="table4">
                <table class="k_fmt_tb ksh_tb">
                    <thead>
                        <tr class="ksh_hd">
                            <td>№ / Z</td><td><?=t::w('Cashier', 'Кассир')?></td><td><?=t::w('Opened — closed', 'Ашылды — жабылды')?></td>
                            <td><?=t::w('Opening cash', 'Бастапқы ақша')?></td><td><?=t::w('Cash sales', 'Қолма-қол сатылым')?></td><td><?=t::w('Cash in', 'Енгізілді')?></td><td><?=t::w('Cash out', 'Алынды')?></td>
                            <td><?=t::w('Expected cash', 'Болуы тиіс')?></td><td><?=t::w('Counted', 'Санап тапсырылды')?></td><td><?=t::w('Difference', 'Айырма')?></td>
                        </tr>
                        <? foreach ($ksh as $kr): $kopen = $kr['status'] == 'open'; $kdf = $kr['diff'] === null ? null : (int)$kr['diff']; $kcu = fun::user($kr['user_id']); ?>
                        <tr>
                            <td><?=$kopen ? '№'.(int)$kr['number'] : 'Z'.(int)$kr['z_number']?></td>
                            <td><?=htmlspecialchars(trim(@$kcu['name'].' '.@$kcu['surname']))?></td>
                            <td><?=date('d.m H:i', strtotime($kr['ins_dt']))?> — <?=$kopen ? '<span class="ksh_open">'.t::w('open', 'ашық').'</span>' : date('d.m H:i', strtotime($kr['close_dt']))?></td>
                            <td class="fr_price"><?=number_format((int)$kr['opening_cash'], 0, '', ' ')?></td>
                            <td class="fr_price"><?=number_format((int)$kr['pay_cash'], 0, '', ' ')?></td>
                            <td class="fr_price"><?=number_format((int)$kr['cash_in'], 0, '', ' ')?></td>
                            <td class="fr_price"><?=number_format((int)$kr['cash_out'], 0, '', ' ')?></td>
                            <td class="fr_price"><?=$kr['expected_cash'] === null ? '—' : number_format((int)$kr['expected_cash'], 0, '', ' ')?></td>
                            <td class="fr_price"><?=$kr['counted_cash'] === null ? '—' : number_format((int)$kr['counted_cash'], 0, '', ' ')?></td>
                            <td class="<?=$kdf === null || $kdf === 0 ? '' : ($kdf > 0 ? 'ksh_pos' : 'ksh_neg')?>"><?=$kdf === null ? '—' : ($kdf > 0 ? '+' : ($kdf < 0 ? '−' : '')).number_format(abs($kdf), 0, '', ' ').' ₸'?></td>
                        </tr>
                        <? if (!empty($ksh_mv[$kr['id']])): ?>
                        <tr class="ksh_mv"><td colspan="10">
                            <? foreach ($ksh_mv[$kr['id']] as $kmv): ?>
                                <?=date('H:i', strtotime($kmv['ins_dt']))?> <b class="<?=$kmv['type'] == 'in' ? 'ksh_pos' : 'ksh_neg'?>"><?=$kmv['type'] == 'in' ? '+' : '−'?><?=number_format((int)$kmv['amount'], 0, '', ' ')?></b> <?=htmlspecialchars($kmv['category'])?><?=$kmv['comment'] !== '' ? ' · '.htmlspecialchars($kmv['comment']) : ''?>&nbsp;&nbsp;
                            <? endforeach ?>
                        </td></tr>
                        <? endif ?>
                        <? endforeach ?>
                    </thead>
                </table>
            </div>
            <? endif ?>

            <br><br><br>
        
	</div>

<? include "../block/footer.php"; ?>