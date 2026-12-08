<? include "../config/core.php";

	//
	if (!$user_id) { header('location: /'); exit(); }


	include_once "ksnap_lib.php";
	include_once "kassa_lib.php";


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
	$k_dp = $ka['dp_cash'] + $ka['dp_qr'] + $ka['dp_tr'];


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

					<!-- кезең: Күн / Апта / Ай / Жыл -->
					<div class="rnp_seg"><? foreach (['d' => 'Күн', 'w' => 'Апта', 'm' => 'Ай', 'y' => 'Жыл'] as $k => $n): ?><a class="rnp_seg_i<?=$k == $k_mode ? ' rnp_seg_act' : ''?>" href="<?=$k_url(['mode' => $k])?>"><?=$n?></a><? endforeach ?></div>

                	<div class="">
						<input class="form_dt on_sort_time" type="date" data-period="<?=$k_period?>" name="" id="" value="<?=date('Y-m-d', strtotime("$start_cdate"))?>">
					</div>

 					<? if (count($branches) > 1): ?>
						<div class="k_br">
							<a class="k_br_i <?=(!$branch_id?'k_br_act':'')?>" href="<?=$k_url(['branch' => 0])?>"><i class="fal fa-store"></i><span><?=t::w('Branch: all', 'Барлық точка')?></span></a>
							<? foreach ($branches as $branch_d): ?>
								<a class="k_br_i <?=($branch_id == $branch_d['id']?'k_br_act':'')?>" href="<?=$k_url(['branch' => $branch_d['id']])?>"><span><?=htmlspecialchars($branch_d['name'])?></span></a>
							<? endforeach ?>
						</div>
					<? endif ?>

				</div>
				<? if (count($k_users) > 1 || $k_uid): ?>
				<div class="uc_ui69 k_users">
					<div class="k_br">
						<a class="k_br_i <?=(!$k_uid?'k_br_act':'')?>" href="<?=$k_url(['cashier' => 0])?>"><i class="fal fa-user"></i><span><?=t::w('All cashiers', 'Барлық кассир')?></span></a>
						<? foreach ($k_users as $ku => $kn): ?>
							<a class="k_br_i <?=($k_uid == $ku?'k_br_act':'')?>" href="<?=$k_url(['cashier' => $ku])?>"><span><?=htmlspecialchars($kn)?></span></a>
						<? endforeach ?>
					</div>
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

            <!-- 1. Жалпы: сатылым, қайтару, таза түсім, отказ, жеңілдік -->
            <div class="table4">
				<table class="k_fmt_tb k_sum_tb">
                    <thead>
                        <tr class="kf_g kf_sub">
                            <td><b><?=t::w('Summary', 'Жалпы')?></b></td>
                            <td><?=t::w('Qty', 'Саны')?></td>
                            <td><?=t::w('Average check', 'Орташа чек')?></td>
                            <td><?=t::w('Sum', 'Сома')?></td>
                        </tr>
                        <tr class="<?=(!$ka['n']?'k_row_zero':'')?>" data-k="sales">
                            <td><?=t::w('Sales', 'Сатылым')?></td>
                            <td><?=$ka['n']?></td>
                            <td><?=$km(kas::avg($ka))?></td>
                            <td><?=$km($ka['sum'])?></td>
                        </tr>
                        <tr class="k_row_otk <?=(!$ka['r_n']?'k_row_zero':'')?>" data-k="ret">
                            <td><?=t::w('Returns', 'Қайтару')?></td>
                            <td><?=$ka['r_n']?></td>
                            <td></td>
                            <td><?=$km(-$ka['r_sum'])?></td>
                        </tr>
                        <tr class="k_row_all" data-k="net">
                            <td><?=t::w('Net revenue', 'Таза түсім')?></td>
                            <td></td>
                            <td></td>
                            <td><?=$km(kas::net($ka))?></td>
                        </tr>
                        <tr class="k_row_otk <?=(!$ka['o_n']?'k_row_zero':'')?>" data-k="otk">
                            <td><?=t::w('Cancelled sales', 'Бас тартылған сатылымдар')?></td>
                            <td><?=$ka['o_n']?></td>
                            <td></td>
                            <td><?=$km($ka['o_sum'])?></td>
                        </tr>
                        <tr class="<?=(!$ka['disc']?'k_row_zero':'')?>" data-k="disc">
                            <td><?=t::w('Discounts given', 'Берілген жеңілдік')?></td>
                            <td><?=$ka['disc_n']?></td>
                            <td></td>
                            <td><?=$km($ka['disc'])?></td>
                        </tr>
                        <? if ($ka['cashback']): ?>
                        <tr data-k="cashback">
                            <td><?=t::w('Paid with cashback', 'Кэшбэкпен төленді')?></td>
                            <td></td>
                            <td></td>
                            <td><?=$km($ka['cashback'])?></td>
                        </tr>
                        <? endif ?>
                    </thead>
                </table>
			</div>

            <!-- 2. Төлем түрлері: аралас төлем бөліктеріне бөлінген -->
            <div class="table4">
				<table class="k_fmt_tb k_pay_tb">
                    <thead>
                        <tr class="kf_g kf_sub">
                            <td><b><?=t::w('Payment type', 'Төлем түрі')?></b></td>
                            <td><?=t::w('Sales', 'Сатылым')?></td>
                            <td class="kf_s"><?=t::w('Returns', 'Қайтару')?></td>
                            <td class="kf_s"><?=t::w('Debt repaid', 'Қарыз өтеу')?></td>
                            <td class="kf_s"><?=t::w('Net', 'Таза')?></td>
                        </tr>
                        <? foreach ([
                            'cash' => [t::w('Cash', 'Қолма-қол'), $ka['cash'], $ka['r_cash'], $ka['dp_cash']],
                            'qr'   => ['Kaspi QR', $ka['qr'], $ka['r_qr'], $ka['dp_qr']],
                            'tr'   => [t::w('Card / transfer', 'Карта / аударым'), $ka['tr'], $ka['r_tr'], $ka['dp_tr']],
                            'debt' => [t::w('On debt', 'Қарызға'), $ka['debt'], $ka['r_debt'], -$k_dp],
                        ] as $pk => [$pn, $p_s, $p_r, $p_d]): ?>
                        <tr class="<?=(!$p_s && !$p_r && !$p_d?'k_row_zero':'')?>" data-k="pay_<?=$pk?>">
                            <td><?=$pn?></td>
                            <td><?=$km($p_s)?></td>
                            <td class="kf_s"><?=$km(-$p_r)?></td>
                            <td class="kf_s"><?=$km($p_d)?></td>
                            <td class="kf_s"><?=$km($p_s - $p_r + $p_d)?></td>
                        </tr>
                        <? endforeach ?>
                        <tr class="k_row_all" data-k="pay_all">
                            <td><?=t::w('Total', 'Барлығы')?></td>
                            <td><?=$km($ka['sum'])?></td>
                            <td class="kf_s"><?=$km(-$ka['r_sum'])?></td>
                            <td class="kf_s"></td>
                            <td class="kf_s"><?=$km(kas::net($ka))?></td>
                        </tr>
                    </thead>
                </table>
			</div>

            <!-- 3. Кассадағы қолма-қол: смена X/Z есебімен бірдей -->
            <div class="table4">
				<table class="k_fmt_tb k_cash_tb">
                    <thead>
                        <tr class="kf_g kf_sub"><td><b><?=t::w('Cash in the drawer', 'Кассадағы қолма-қол')?></b></td><td><?=t::w('Sum', 'Сома')?></td></tr>
                        <tr data-k="c_sales"><td><?=t::w('Cash sales', 'Қолма-қол сатылым')?></td><td><?=$km($ka['cash'])?></td></tr>
                        <tr class="<?=(!$ka['r_cash']?'k_row_zero':'')?>" data-k="c_ret"><td><?=t::w('Cash returns', 'Қолма-қол қайтару')?></td><td><?=$km(-$ka['r_cash'])?></td></tr>
                        <tr class="<?=(!$ka['dp_cash']?'k_row_zero':'')?>" data-k="c_debt"><td><?=t::w('Debt repaid in cash', 'Қарыз өтеу (қолма-қол)')?></td><td><?=$km($ka['dp_cash'])?></td></tr>
                        <tr class="<?=(!$ka['in']?'k_row_zero':'')?>" data-k="c_in"><td><?=t::w('Cash in', 'Енгізілді')?></td><td><?=$km($ka['in'])?></td></tr>
                        <tr class="<?=(!$ka['out']?'k_row_zero':'')?>" data-k="c_out"><td><?=t::w('Cash out', 'Алынды')?></td><td><?=$km(-$ka['out'])?></td></tr>
                        <tr class="k_row_all" data-k="drawer"><td><?=t::w('Cash added to the drawer', 'Кассаға қосылған қолма-қол')?></td><td><?=$km(kas::drawer($ka))?></td></tr>
                        <? if ($kz['n']): ?>
                        <tr data-k="z">
                            <td><?=t::w('By closed shifts (Z): expected − opening', 'Жабылған сменалар (Z): болуы тиіс − бастапқы')?> · <?=$kz['n']?></td>
                            <td><?=$km($kz['sum'])?>
                                <? if (!$kz['part']): ?><div class="k_cr_sub"><span class="<?=$kz['sum'] == kas::drawer($ka) ? 'k_cr_c' : 'ks_chg'?>"><?=$kz['sum'] == kas::drawer($ka) ? t::w('matches', 'сәйкес') : t::w('difference', 'айырма').' '.$km($kz['sum'] - kas::drawer($ka))?></span></div><? endif ?>
                            </td>
                        </tr>
                        <? endif ?>
                    </thead>
                </table>
			</div>

            <!-- 4. Кассирлер және точкалар бойынша -->
            <? foreach (['user' => [t::w('Cashier', 'Кассир'), $k_users], 'branch' => [t::w('Branch', 'Точка'), array_map(function ($b) { return $b['name']; }, $branches)]] as $kg => [$kgn, $kgl]): if (!$kc[$kg]) continue; ?>
            <div class="ksh_h"><?=$kg == 'user' ? t::w('By cashier', 'Кассирлер бойынша') : t::w('By branch', 'Точкалар бойынша')?></div>
            <div class="table4">
                <table class="k_fmt_tb ksh_tb k_grp_tb" data-k="by_<?=$kg?>">
                    <thead>
                        <tr class="ksh_hd">
                            <td><?=$kgn?></td><td><?=t::w('Receipts', 'Чек')?></td><td><?=t::w('Sales', 'Сатылым')?></td><td><?=t::w('Returns', 'Қайтару')?></td><td><?=t::w('Net', 'Таза түсім')?></td>
                            <td><?=t::w('Cash', 'Қолма-қол')?></td><td>Kaspi QR</td><td><?=t::w('Card / transfer', 'Карта / аударым')?></td><td><?=t::w('On debt', 'Қарызға')?></td><td><?=t::w('Cash to drawer', 'Кассаға қолма-қол')?></td>
                        </tr>
                        <? foreach ($kc[$kg] as $gk => $gr): ?>
                        <tr data-id="<?=(int)$gk?>">
                            <td><?=htmlspecialchars(isset($kgl[$gk]) ? $kgl[$gk] : ($gk ? '#'.$gk : '—'))?></td>
                            <td><?=$gr['n']?></td>
                            <td><?=$km($gr['sum'])?></td>
                            <td><?=$km(-$gr['r_sum'])?></td>
                            <td><?=$km(kas::net($gr))?></td>
                            <td><?=$km($gr['cash'])?></td>
                            <td><?=$km($gr['qr'])?></td>
                            <td><?=$km($gr['tr'])?></td>
                            <td><?=$km($gr['debt'])?></td>
                            <td><?=$km(kas::drawer($gr))?></td>
                        </tr>
                        <? endforeach ?>
                    </thead>
                </table>
            </div>
            <? endforeach ?>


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
                        <tr data-shift="<?=(int)$kr['id']?>">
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
