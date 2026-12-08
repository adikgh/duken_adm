<? include "../config/core.php";

	//
	if (!$user_id) { header('location: /'); exit(); }
	if ($user_right['positions_id'] == 3) { header('location: /kassa/'); exit(); }


	// сүзгілер (бәрі бір WHERE-ге жиналады)
	$f_status = intval(@$_GET['status']);
	$f_type = intval(@$_GET['type']);
	// Сату тізімі (2026-12-09): кезең d1..d2 (бір күндік ?time орнына), кассир, төлем түрі, сату күйі, чек нөмірі / телефон бойынша іздеу
	$dre = '/^\d{4}-\d{2}-\d{2}$/';
	$f_d1 = preg_match($dre, (string)@$_GET['d1']) ? $_GET['d1'] : '';
	$f_d2 = preg_match($dre, (string)@$_GET['d2']) ? $_GET['d2'] : '';
	if ($f_d1 || $f_d2) {
		if (!$f_d1) $f_d1 = $f_d2; if (!$f_d2 || $f_d2 < $f_d1) $f_d2 = $f_d1;
		$start_cdate = date('Y-m-d 06:00:00', strtotime($f_d1));
		$end_cdate = date('Y-m-d 06:00:00', strtotime($f_d2.' +1 day'));
	}
	$f_cashier = (int)@$_GET['cashier'];
	$f_pm = in_array(@$_GET['pm'], ['cash', 'qr', 'transfer', 'mixed', 'debt'], true) ? $_GET['pm'] : '';
	$f_ss = in_array(@$_GET['ss'], ['paid', 'returned', 'partial', 'debt'], true) ? $_GET['ss'] : '';
	$f_q = trim(mb_substr(strip_tags((string)@$_GET['q']), 0, 30));

	$where = "ins_dt BETWEEN '$start_cdate' and '$end_cdate' and company_id = '$company'";
	if ($f_status) $where .= " and order_status = '$f_status'";
	if ($f_type) $where .= " and order_type = '$f_type'";
	if (@$_GET['by_ubd']) $where .= " and ubd = 1";
	$f_branch = intval(@$_GET['branch']);
	if ($f_branch) $where .= " and branch_id = '$f_branch'";
	$o_branches = [];
	$o_br_code = [];
	$obq = db::query("select * from company_branch where company_id = '$company' order by number asc");
	while ($ob = mysqli_fetch_assoc($obq)) { $o_branches[] = $ob; $o_br_code[$ob['id']] = fun::onum_pfx($ob['id']); } // белгі тек order_num_mode = 2

	// Өзгертілген заказдар (retail_orders_log): құрамы (items) не сомасы (total) жасалғаннан кейін өзгерген. Төлем түрінің ауысуы есептелмейді.
	// ?sus=all — барлығы, ?sus=1 — заказ ашылғаннан 1 сағаттан кейін өзгергендер
	$or_lg_on = (bool)mysqli_num_rows(db::query("SHOW TABLES LIKE 'retail_orders_log'"));
	$f_sus = (string)@$_GET['sus']; if (!in_array($f_sus, ['all', '1'], true)) $f_sus = '';
	$sus_all = []; $sus_late = []; $sus_log = [];
	if ($or_lg_on) {
		$sus_where = preg_replace('/\b(ins_dt|company_id|order_status|order_type|branch_id|ubd)\b/u', 'o.$1', $where);
		$sus_q = db::query("select t.*, timestampdiff(second, t.c_dt, t.ins_dt) as dl from (
			select l.order_id, l.field, l.old_value, l.new_value, l.ins_dt,
				coalesce((select min(c.ins_dt) from retail_orders_log c where c.order_id = l.order_id and c.field = 'created'), o.ins_dt) as c_dt
			from retail_orders_log l join retail_orders o on o.id = l.order_id
			where $sus_where and l.field in ('items', 'total') and l.old_value is not null
		) t where t.ins_dt > t.c_dt order by t.ins_dt asc");
		while ($sus_q && $sl = mysqli_fetch_assoc($sus_q)) {
			$so = (int)$sl['order_id']; $sl['late'] = (int)$sl['dl'] >= 3600;
			$sus_all[$so] = 1; if ($sl['late']) $sus_late[$so] = 1; $sus_log[$so][] = $sl;
		}
		$sus_f_ids = $f_sus === 'all' ? $sus_all : ($f_sus === '1' ? $sus_late : null);
		if ($sus_f_ids !== null) $where .= " and id in (".($sus_f_ids ? implode(',', array_keys($sus_f_ids)) : '0').")";
	}

	// Сату тізімі сүзгілері (мәндер жоғарыда тексерілген: сан не тізімнен)
	$rr_on = (bool)mysqli_num_rows(db::query("SHOW TABLES LIKE 'retail_return'"));
	$rr_sum = "(select ifnull(sum(rr.total), 0) from retail_return rr where rr.order_id = retail_orders.id)";
	if ($f_cashier) $where .= " and user_id = '$f_cashier'";
	if ($f_pm) $where .= " and payment_method = '$f_pm'";
	if ($f_ss == 'debt') $where .= " and debt_sum > 0";
	elseif ($f_ss == 'returned') $where .= " and (order_status = 5".($rr_on ? " or ($rr_sum > 0 and $rr_sum >= total)" : '').")";
	elseif ($f_ss == 'partial') $where .= $rr_on ? " and $rr_sum > 0 and $rr_sum < total" : " and 0";
	elseif ($f_ss == 'paid') $where .= " and paid = 1 and number is not null and debt_sum = 0 and (order_status is null or order_status not in (5, 6, 10))".($rr_on ? " and $rr_sum = 0" : '');
	if ($f_q !== '') {
		$qd = preg_replace('/\D+/', '', $f_q);
		if (strlen($qd) == 11 && in_array($qd[0], ['7', '8'])) $qd = substr($qd, 1);
		$qc = [];
		if ($qd !== '' && strlen($qd) <= 9) $qc[] = "number = '".(int)$qd."'"; // чек нөмірі (точка белгісі алынып тасталады)
		if (strlen($qd) >= 4) $qc[] = "phone like '%$qd%'";
		$where .= $qc ? " and (".implode(' or ', $qc).")" : " and 0";
	}
	$cashiers = [];
	foreach (stk::all("select distinct u.id, u.name, u.surname from company_staff s join user u on u.id = s.user_id where s.company_id = ? order by u.name", [(int)$company]) as $cu) $cashiers[(int)$cu['id']] = trim($cu['name'].' '.$cu['surname']) ?: '#'.$cu['id'];
	// Тізімдегі заказдардың қайтарулары (бір сұраныспен)
	$o_ret = [];
	if ($rr_on) { $rq = db::query("select order_id, sum(total) t, sum(refund_sum) rf from retail_return where order_id in (select id from retail_orders where $where) group by order_id"); while ($rq && $rw = mysqli_fetch_assoc($rq)) $o_ret[(int)$rw['order_id']] = $rw; }

	// ұрылмаған (нөмірі жоқ) заказдар ең басында тұрады
	$orders = db::query("select * from retail_orders where $where order by (number is null) desc, number desc, id desc");


	// заказ түрлері (кассадағыдай кодтар)
	$types = [
		1 => ['name' => 'Жеткізу', 'key' => 'Жеткізу', 'icon' => 'fa-car'],
		2 => ['name' => 'Өзімен',  'key' => 'Собой',   'icon' => 'fa-shopping-bag'],
		3 => ['name' => 'Сервис',  'key' => 'Сервис',  'icon' => 'fa-motorcycle'],
		4 => ['name' => 'Кафе',    'key' => 'Кофе',    'icon' => 'fa-utensils'],
	];

	// статус түстері (кассадағыдай), тізімде жоқ болса базадағы түс
	if (!isset($st_colors_db)) { $st_colors_db = []; $stc_q = db::query("select name_ru, clr from retail_orders_status"); while ($stc = mysqli_fetch_assoc($stc_q)) $st_colors_db[trim($stc["name_ru"])] = $stc["clr"]; } $st_colors = $st_colors_db; // түстер базадан: retail_orders_status.clr

	// төлем түрлерінің аттары
	$pay_names = ['qr' => 'Kaspi QR', 'cash' => 'Қолма-қол', 'transfer' => 'Аударым', 'red' => 'RED', 'mixed' => 'Аралас', 'mix' => 'Аралас', 'unpaid' => t::w('Unpaid', 'Төленбеген'), 'debt' => t::w('Debt', 'Қарыз')];

	// карточка үшін (кассадағыдай): түрлер, статустар, курьерлер, тарих кестесі
	$cmp = mysqli_fetch_assoc(db::query("select * from company where id = '".(int)$company."'"));
	$t_ico = [1 => 'fa-car', 2 => 'fa-walking', 3 => 'fa-backpack', 4 => 'fa-utensils'];
	$o_types = []; $otq = db::query("select * from retail_orders_type order by number asc");
	while ($o_t = mysqli_fetch_assoc($otq)) { $o_t['on'] = !$cmp || !isset($cmp[$o_t['nms']]) || $cmp[$o_t['nms']] == 1; $o_types[] = $o_t; }
	$st_all = []; $q_st = db::query("select * from retail_orders_status order by number asc"); while ($r_st = mysqli_fetch_assoc($q_st)) $st_all[] = $r_st;

	$allorder = ['count' => 0, 'total' => 0, 'pay_qr' => 0, 'pay_cash' => 0, 'pay_transfer' => 0, 'pay_delivery' => 0, 'pay_red' => 0, 'pay_prepay' => 0, 'promo' => 0, 'ret' => 0, 'debt' => 0];
	require_once "../config/promo.php";


	// site setting
	$menu_name = 'orders';
	$pod_menu_name = 'main';
	$page_name = 'Тапсырыстар';
	$page_key = 'Orders';
	$site_set['view_dt'] = 1;
	$css = ['orders', 'orcard'];
	$js = ['orders', 'orcard'];
?>
<? include "../block/header.php"; ?>

	<div class="flex_clm_rev" data-ajx-nav=".flex_clm_rev">

		<div class="bl_c">

			<div class="uc_u adm_or">

				<? if ($orders && mysqli_num_rows($orders) != 0): ?>
					<? while ($buy_d = mysqli_fetch_assoc($orders)): ?>
						<?
							$order_sts = fun::order_sts($buy_d['order_status']);
							$st_name = trim(@$order_sts['name_ru']);
							$st_clr = $st_colors[$st_name] ?? ($st_colors[trim(@$order_sts['name_kz'])] ?? @$order_sts['clr']);
							$ot = (int)$buy_d['order_type']; // 1 Жеткізу, 2 Өзімен, 3 Сервис, 4 Кафе

							$pay_red = intval($buy_d['pay_red'] ?? 0);
							$pay_transfer = intval($buy_d['pay_transfer'] ?? 0);
							$pay_prepay = intval($buy_d['pay_prepay'] ?? 0);
							$pr_p = promo::on() ? promo::of($buy_d) : null; // акция жеңілдігі
							$service = $buy_d['service'] ?? '';
							$pm = $buy_d['payment_method'];
							$is_draft = ($buy_d['number'] === null || $buy_d['number'] === '');
							$is_closed = in_array((int)$buy_d['order_status'], [4, 5, 6, 10]);
						?>

						<div class="uc_ui or_card or_t<?=$ot?><?=($is_draft?' or_draft':'')?><?=($pm == 'unpaid' ? ' or_unpaid_c' : '')?>" data-oid="<?=$buy_d['id']?>" style="--st:<?=$st_clr?>;">
							<div class="uc_uil2">
								<div class="uc_uil2_top">
									<? if ($is_draft): ?>
										<div class="uc_uil2_nmb or_draft_nmb" title="<?=t::w('Not saved', 'Сақталмаған')?>"><i class="fal fa-pen"></i></div>
									<? else: ?>
										<div class="uc_uil2_nmb"><?=htmlspecialchars((string)@$o_br_code[$buy_d['branch_id']])?><?=$buy_d['number']?><? if (trim((string)@$buy_d['table_name']) !== ''): ?> <span class="or_tbl" style="display:inline-block;margin-left:6px;padding:1px 8px;border-radius:8px;background:#eef6f1;color:#1f7a4d;font-size:12px;font-weight:600;vertical-align:middle"><i class="fal fa-chair"></i> <?=htmlspecialchars($buy_d['table_name'])?></span><? endif ?></div>
									<? endif ?>
									<div class="uc_uil2_topc">
										<div class="uc_uil2_date or_meta">
											<? // Предзаказ: негізгі уақыт — қабылданған уақыт (тарихтағы «Жасалды»), жанында таймер + предзаказ уақыты
												$or_acc = $buy_d['ins_dt']; $or_pre = (string)@$buy_d['preorder_dt']; $or_acc_ok = false;
												if ($or_pre !== '' && $or_lg_on) { $or_lg = mysqli_fetch_assoc(db::query("select ins_dt from retail_orders_log where order_id = '".(int)$buy_d['id']."' and field = 'created' order by id asc limit 1")); if ($or_lg) { $or_acc = $or_lg['ins_dt']; $or_acc_ok = true; } }
												$or_pre_ts = $or_pre !== '' ? strtotime($or_pre) : 0; ?>
											<div class="or_dt<?=($or_pre !== '' && !$or_acc_ok ? ' or_dt_pre' : '')?>"<?=($or_pre !== '' ? ' title="'.t::w('Preorder', 'Предзаказ').'"' : '')?>><div class="or_tm_r"><b class="or_time"><?=date("H:i", strtotime($or_acc))?></b><? if ($or_acc_ok): ?><span class="or_pre_tm" title="<?=t::w('Preorder', 'Предзаказ')?>"><i class="far fa-stopwatch"></i><?=date("H:i", $or_pre_ts)?><? if (date('Y-m-d', $or_pre_ts) != date('Y-m-d', strtotime($or_acc))): ?><small><?=date("d.m", $or_pre_ts)?></small><? endif ?></span><? endif ?></div><span class="or_date"><?=date("d-m-Y", strtotime($or_acc))?></span></div>
											<span class="or_meta_r"><? if (!$is_draft): ?><i class="far fa-receipt or_rcpt" data-id="<?=$buy_d['id']?>" title="<?=t::w('Receipt', 'Чек')?>"></i> <? endif ?><i class="far fa-history or_hist" data-id="<?=$buy_d['id']?>" title="<?=t::w('Status history', 'Статус тарихы')?>"></i></span>
										</div>
									</div>
								</div>
								<div class="uc_uil2_topc1 or_sel">
									<div class="or_type">
										<select class="on_type on_stype" data-order-id="<?=$buy_d['id']?>" <?=($is_draft ? 'disabled' : '')?>>
											<? foreach ($o_types as $o_t): if (!$o_t['on'] && (int)$o_t['id'] != $ot) continue; ?>
												<option data-id="<?=$o_t['id']?>" data-ico="<?=@$t_ico[(int)$o_t['id']]?>" <?=((int)$o_t['id'] == $ot ? 'selected' : '')?> value=""><?=t::w('type:'.$o_t['name'], $o_t['name'])?></option>
											<? endforeach ?>
										</select>
									</div>
									<div class="or_status" style="background-color:<?=$st_clr?>;">
										<? if ($is_draft): ?>
											<select class="on_status" disabled><option><?=t::w('Not saved', 'Сақталмаған')?></option></select>
										<? else: // Admin: кез келген статусты қоя алады (аяқталған, жолдағы да) ?>
										<select class="on_status" data-order-id="<?=$buy_d['id']?>" title="<?=t::w('Change status (admin)', 'Статусты өзгерту (admin)')?>">
											<? foreach ($st_all as $s_o): $s_id = (int)$s_o['id']; $s_cur = $s_id == (int)$buy_d['order_status']; if (!$s_cur && ($s_id == 7 || !in_array((string)$ot, explode(',', (string)$s_o['types'])))) continue; $s_clr = $st_colors[trim($s_o['name_ru'])] ?? $s_o['clr']; ?>
												<option data-id="<?=$s_id?>" data-clr="<?=htmlspecialchars((string)$s_clr)?>" <?=(in_array($s_id, [5, 6, 10]) ? 'data-refuse="1"' : '')?> <?=($s_id == 10 ? 'data-kept="'.(int)($pay_prepay > 0 ? $pay_prepay : $buy_d['pay_qr']).'"' : '')?> <?=($s_cur ? 'selected' : '')?> value=""><?=htmlspecialchars(t::w('st:'.trim($s_o['name_ru']), $s_o['name_kz'] ?: $s_o['name_ru']))?></option>
											<? endforeach ?>
										</select>
										<? endif ?>
									</div>
								</div>
								<? if ($ot == 3 && $service): ?>
								<div class="uc_uil2_raz">
									<div class="uc_uil2_mi">
										<div class="uc_uil2_mi1"><?=t::w('Service:', 'Сервис:')?></div>
										<div class="uc_uil2_mi2"><?=htmlspecialchars($service)?></div>
									</div>
								</div>
								<? endif ?>
								<? if (!empty($sus_log[(int)$buy_d['id']])): // өзгертілген: не, қашан өзгерді (1 сағаттан кейінгісі қызыл) ?>
								<div class="uc_uil2_raz or_sus<?=(!empty($sus_late[(int)$buy_d['id']]) ? ' or_sus_late' : '')?>">
									<div class="or_sus_h"><i class="far fa-exclamation-triangle"></i> <?=t::w('Changed', 'Өзгертілген')?></div>
									<? foreach ($sus_log[(int)$buy_d['id']] as $sl): ?>
									<div class="or_sus_i<?=($sl['late'] ? ' or_sus_il' : '')?>"><span><?=date('d.m H:i', strtotime($sl['ins_dt']))?><?=($sl['late'] ? ' · '.t::w('after 1h', '1 сағаттан соң') : '')?></span> <b><?=($sl['field'] == 'total' ? t::w('Sum', 'Сома') : t::w('Items', 'Құрамы'))?>:</b> <?=htmlspecialchars((string)$sl['old_value'])?> → <?=htmlspecialchars((string)$sl['new_value'])?></div>
									<? endforeach ?>
								</div>
								<? endif ?>
								<div class="uc_uil2_raz or_items">
									<div class="uc_uil2_trt">
										<div class="uc_uil2_trt1"><?=t::w('Name', 'Атауы')?></div>
										<div class="uc_uil2_trt2"><?=t::w('Qty', 'Саны')?></div>
										<div class="uc_uil2_trt3"><?=t::w('Price', 'Бағасы')?></div>
									</div>
									<div class="uc_uil2_trc">
										<?
											$cashbox_id = $buy_d['id'];
											$cashboxp = db::query("select * from retail_orders_products where order_id = '$cashbox_id' order by ins_dt asc");
											$number = 0; $it_cnt = mysqli_num_rows($cashboxp); $it_fold = $it_cnt > 3 && $ot != 4; // 3-еуге дейін бәрі көрінеді
										?>
										<? while ($sel_d = mysqli_fetch_assoc($cashboxp)): ?>
											<? $number++; $product_d = product::product($sel_d['product_id']); ?>
											<div class="uc_uil2_trt<?=($it_fold && $number > 2 ? ' or_more_i' : '')?>">
												<div class="uc_uil2_trt1"><?=$number?>. <?=$product_d['name_ru']?></div>
												<div class="uc_uil2_trt2"><?=$sel_d['quantity']?> шт</div>
												<div class="uc_uil2_trt3 fr_price"><?=$sel_d['quantity'] * $sel_d['price']?></div>
											</div>
										<? endwhile ?>
										<? if ($it_fold): ?>
										<div class="or_more" data-more="+<?=$number - 2?> <?=t::w('more', 'тағы')?>" data-less="<?=t::w('Hide', 'Жасыру')?>"><span>+<?=$number - 2?> <?=t::w('more', 'тағы')?></span><i class="far fa-chevron-down"></i></div>
										<? endif ?>
										<? if ($ot == 1): ?>
										<div class="uc_uil2_trt">
											<div class="uc_uil2_trt1"><?=t::w('Delivery fee', 'Доставка')?></div>
											<div class="uc_uil2_trt3 fr_price"><?=$buy_d['pay_delivery']?></div>
										</div>
										<? endif ?>
										<? if ($pr_p): ?>
										<div class="uc_uil2_trt">
											<div class="uc_uil2_trt1"><i class="far fa-tags" style="color:#e9a23b"></i> <?=htmlspecialchars($pr_p['label'])?></div>
											<div class="uc_uil2_trt2">-</div>
											<div class="uc_uil2_trt3 fr_price"><?=$pr_p['sum']?></div>
										</div>
										<? endif ?>
										<? if ($pay_red): ?>
										<div class="uc_uil2_trt">
											<div class="uc_uil2_trt1">RED</div>
											<div class="uc_uil2_trt3 fr_price"><?=$pay_red?></div>
										</div>
										<? endif ?>
									</div>
									<? $o_rt = (int)@$o_ret[(int)$buy_d['id']]['t']; $o_db = (int)@$buy_d['debt_sum']; // қайтару, қарыз белгілері
									if ($o_rt || $o_db): ?>
									<div class="or_badges">
										<? if ($o_rt): ?><span class="or_bdg or_bdg_r"><i class="far fa-undo"></i> <?=($o_rt >= (int)$buy_d['total'] ? t::w('Returned', 'Қайтарылды') : t::w('Partial return', 'Жартылай қайтару'))?> −<?=number_format($o_rt, 0, '', ' ')?> ₸</span><? endif ?>
										<? if ($o_db): ?><span class="or_bdg or_bdg_d"><i class="far fa-hand-holding-usd"></i> <?=t::w('Debt', 'Қарыз')?> <?=number_format($o_db, 0, '', ' ')?> ₸</span><? endif ?>
									</div>
									<? endif ?>
									<div class="or_paybox">
										<div class="uc_uil2_trb">
											<div class="uc_uil2_trt1"><?=t::w('Total', 'Жалпы')?></div>
											<div class="uc_uil2_trt2"></div>
											<div class="uc_uil2_trt3 fr_price"><?=$buy_d['total']?></div>
										</div>
										<div class="uc_uil2_trc">
											<? if ($ot == 3): ?>
												<div class="uc_uil2_trt">
													<div class="uc_uil2_trt1"><?=t::w('Payment', 'Төлем')?></div>
													<div class="uc_uil2_trt2"></div>
													<div class="uc_uil2_trt3"><?=($service ? htmlspecialchars($service) : t::w('Service', 'Сервис'))?></div>
												</div>
											<? else: ?>
												<? if ($ot == 1 || $ot == 2 || $pay_prepay): ?>
												<div class="uc_uil2_trt">
													<div class="uc_uil2_trt1"><?=t::w('Prepayment', 'Предоплата')?><?=(@$buy_d['prepay_method'] ? ' ('.($pay_names[$buy_d['prepay_method']] ?? htmlspecialchars($buy_d['prepay_method'])).')' : '')?></div>
													<div class="uc_uil2_trt2">-</div>
													<div class="uc_uil2_trt3 fr_price"><?=($pay_prepay ?: (int)$buy_d['pay_qr'])?></div>
												</div>
												<? endif ?>
												<? if ($ot == 1 || $ot == 2): ?>
												<div class="uc_uil2_trt">
													<div class="uc_uil2_trt1"><?=t::w('On pickup', 'Алғанда төлейді')?></div>
													<div class="uc_uil2_trt2"></div>
													<div class="uc_uil2_trt3 fr_price"><?=$buy_d['pay_cash']?></div>
												</div>
												<? endif ?>
												<? if ($pay_transfer): ?>
												<div class="uc_uil2_trt">
													<div class="uc_uil2_trt1"><?=t::w('Transfer', 'Аударым')?></div>
													<div class="uc_uil2_trt2"></div>
													<div class="uc_uil2_trt3 fr_price"><?=$pay_transfer?></div>
												</div>
												<? endif ?>
												<? if ($pm): ?>
												<div class="uc_uil2_trt">
													<div class="uc_uil2_trt1"><?=t::w('Payment', 'Төлем')?></div>
													<div class="uc_uil2_trt2"></div>
													<div class="uc_uil2_trt3"><?=($pay_names[$pm] ?? htmlspecialchars($pm))?></div>
												</div>
												<? endif ?>
											<? endif ?>
										</div>
									</div>
									<? $rf_r = trim((string)@$buy_d['refuse_reason']); $rf_k = (int)@$buy_d['kept_sum'];
									if (in_array((int)$buy_d['order_status'], [5, 6, 10]) && ($rf_r !== '' || $rf_k > 0)): // Отказ: себебі және бізде қалған сома ?>
									<div class="or_refuse">
										<span class="or_rf_ic"><i class="far fa-ban"></i></span>
										<div class="or_rf_tx">
											<small><?=t::w('Refusal reason', 'Отказ себебі')?></small>
											<b><?=($rf_r !== '' ? htmlspecialchars($rf_r) : '—')?></b>
											<? if ($rf_k > 0): ?><span class="or_rf_k"><i class="far fa-wallet"></i><?=t::w('Kept by us', 'Бізде қалды')?>: <b><?=number_format($rf_k, 0, '', ' ')?> тг</b></span><? endif ?>
										</div>
									</div>
									<? endif ?>
								</div>
								<? $show_addr = $ot == 1 && trim((string)$buy_d['address']) !== ''; $show_ph = trim((string)$buy_d['phone']) !== ''; $show_add = trim((string)$buy_d['additional']) !== ''; ?>
								<? if ($show_addr || $show_ph || $show_add): ?>
								<div class="uc_uil2_raz or_addr">
									<div class="oa_box">
										<? if ($show_addr): $fa = trim((string)@$buy_d['floor_apt']); ?>
										<div class="oa_ad"><i class="far fa-map-marker-alt oa_ic"></i><div class="oa_txt"><b><?=htmlspecialchars($buy_d['address'])?></b><? if ($fa !== ''): ?><small><?=htmlspecialchars(str_replace(', ', ' · ', $fa))?></small><? endif ?></div></div>
										<? endif ?>
										<? if ($show_ph): ?>
										<div class="oa_ph"><i class="far fa-phone-alt oa_ic"></i><b class="fr_phone"><?=htmlspecialchars($buy_d['phone'])?></b></div>
										<? endif ?>
										<? if ($show_add): ?>
										<div class="oa_ph oa_note"><i class="far fa-comment-alt-lines oa_ic"></i><div class="oa_txt"><b><?=htmlspecialchars($buy_d['additional'])?></b></div></div>
										<? endif ?>
									</div>
								</div>
								<? endif ?>
							</div>
						</div>

						<?
							// «Отказ» (5) есепке кірмейді; 6, 10 — тек бізде қалған ақша
							if (!$is_draft && in_array((int)$buy_d['order_status'], [6, 10])) $allorder['total'] += (int)$buy_d['kept_sum'];
							elseif (!$is_draft && $buy_d['order_status'] != 5) {
								$allorder['count']++;
								$allorder['total'] += $buy_d['total'];
								$allorder['pay_qr'] += $buy_d['pay_qr'];
								$allorder['pay_cash'] += $buy_d['pay_cash'];
								$allorder['pay_transfer'] += $pay_transfer;
								$allorder['pay_delivery'] += $buy_d['pay_delivery'];
								$allorder['pay_red'] += $pay_red;
								$allorder['pay_prepay'] += $pay_prepay;
								$allorder['promo'] += $pr_p ? $pr_p['sum'] : 0;
								$allorder['ret'] += (int)@$o_ret[(int)$buy_d['id']]['t'];
								$allorder['debt'] += (int)@$buy_d['debt_sum'];
							}
						?>

					<? endwhile ?>
				<? else: ?> <div class="ds_nr"><i class="fal fa-inbox"></i><p><?=t::w('No orders this day', 'Бұл күні тапсырыс жоқ')?></p></div> <? endif ?>

			</div>

		</div>

		<div class="bl_c">

			<div class="uc_ui69">
				<? // Сату тізімі сүзгісі: кезең, кассир, төлем, күйі, іздеу (GET форма; басқа сүзгілер жасырын өрісте сақталады) ?>
				<form class="sl_f" method="get" action="">
					<? foreach (['branch', 'type', 'status', 'sus'] as $hk): if ((string)@$_GET[$hk] !== ''): ?><input type="hidden" name="<?=$hk?>" value="<?=htmlspecialchars((string)$_GET[$hk])?>"><? endif; endforeach ?>
					<div class="sl_row">
						<label><span><?=t::w('From', 'Бастап')?></span><input type="date" name="d1" value="<?=htmlspecialchars($f_d1 ?: date('Y-m-d', strtotime($start_cdate)))?>"></label>
						<label><span><?=t::w('To', 'Дейін')?></span><input type="date" name="d2" value="<?=htmlspecialchars($f_d2 ?: date('Y-m-d', strtotime($start_cdate)))?>"></label>
					</div>
					<div class="sl_row">
						<select name="cashier"><option value=""><?=t::w('All cashiers', 'Барлық кассир')?></option><? foreach ($cashiers as $cid => $cn): ?><option value="<?=$cid?>" <?=($f_cashier == $cid ? 'selected' : '')?>><?=htmlspecialchars($cn)?></option><? endforeach ?></select>
						<select name="pm"><option value=""><?=t::w('All payments', 'Барлық төлем')?></option><? foreach (['cash' => $pay_names['cash'], 'qr' => 'Kaspi QR', 'transfer' => t::w('Card / transfer', 'Карта / аударым'), 'mixed' => $pay_names['mixed'], 'debt' => $pay_names['debt']] as $pk => $pn): ?><option value="<?=$pk?>" <?=($f_pm == $pk ? 'selected' : '')?>><?=htmlspecialchars($pn)?></option><? endforeach ?></select>
					</div>
					<div class="sl_row">
						<select name="ss"><option value=""><?=t::w('Any state', 'Барлық күй')?></option><? foreach (['paid' => t::w('Paid', 'Төленген'), 'returned' => t::w('Returned', 'Қайтарылған'), 'partial' => t::w('Partial return', 'Жартылай қайтару'), 'debt' => t::w('Debt', 'Қарыз')] as $sk => $sn): ?><option value="<?=$sk?>" <?=($f_ss == $sk ? 'selected' : '')?>><?=$sn?></option><? endforeach ?></select>
						<input type="search" name="q" value="<?=htmlspecialchars($f_q)?>" placeholder="<?=t::w('Receipt № or phone', 'Чек № не телефон')?>">
					</div>
					<div class="sl_row">
						<button type="submit" class="btn sl_go"><i class="far fa-filter"></i> <?=t::w('Apply', 'Көрсету')?></button>
						<a class="btn btn_cl sl_rs" href="?"><?=t::w('Reset', 'Тазалау')?></a>
					</div>
				</form>
				<div class="dsp_n">
					<input class="form_dt on_sort_time" type="date" value="<?=date('Y-m-d', strtotime("$start_cdate"))?>">
				</div>
				<? if (count($o_branches) >= 2): ?>
				<div class="k_br">
					<a class="k_br_i <?=(!$f_branch?'k_br_act':'')?>" href="?<?=htmlspecialchars(http_build_query(array_merge($_GET, ['branch' => 0])))?>"><i class="fal fa-store"></i><span><?=t::w('Branch: all', 'Барлық точка')?></span></a>
					<? foreach ($o_branches as $ob): ?>
						<a class="k_br_i <?=($f_branch == $ob['id']?'k_br_act':'')?>" href="?<?=htmlspecialchars(http_build_query(array_merge($_GET, ['branch' => $ob['id']])))?>"><span><?=htmlspecialchars($ob['name'])?></span></a>
					<? endforeach ?>
				</div>
				<? endif ?>
				<div class="k_br or_ftp">
					<a class="k_br_i <?=(!$f_type?'k_br_act':'')?>" href="?<?=htmlspecialchars(http_build_query(array_merge($_GET, ['type' => 0])))?>"><i class="far fa-layer-group"></i><span><?=t::w('Type: all', 'Барлық формат')?></span></a>
					<? foreach ($o_types as $o_t): if (!$o_t['on'] && $f_type != $o_t['id']) continue; ?>
						<a class="k_br_i <?=($f_type == $o_t['id']?'k_br_act':'')?>" href="?<?=htmlspecialchars(http_build_query(array_merge($_GET, ['type' => $o_t['id']])))?>" title="<?=htmlspecialchars(t::w('type:'.$o_t['name'], $o_t['name']))?>"><i class="far <?=@$t_ico[(int)$o_t['id']]?>"></i><span><?=t::w('type:'.$o_t['name'], $o_t['name'])?></span></a>
					<? endforeach ?>
				</div>
				<div class="">
					<select name="status" class="on_sort_status">
						<option data-id="" value=""><?=t::w('Status: all', 'Барлық статус')?></option>
						<? $orders_status = db::query("select * from retail_orders_status order by number asc"); ?>
						<? while ($orders_status_d = mysqli_fetch_assoc($orders_status)): ?>
							<? if (trim($orders_status_d['name_ru']) == 'Вопрос' && $f_status != $orders_status_d['id']) continue; // базада қалады, тізімде шықпайды ?>
							<option data-id="<?=$orders_status_d['id']?>" data-clr="<?=htmlspecialchars((string)($st_colors[trim($orders_status_d['name_ru'])] ?? $orders_status_d['clr']))?>" <?=($f_status == $orders_status_d['id']?'selected':'')?> value="" ><?=t::w('st:'.trim($orders_status_d['name_ru']), $orders_status_d['name_kz'] ?: $orders_status_d['name_ru'])?></option>
						<? endwhile ?>
					</select>
				</div>
				<? if ($or_lg_on): // Күдікті: 1 / 2 сағаттан кейін құрамы не сомасы өзгерген заказдар ?>
				<div class="k_br or_fsus">
					<? foreach (['all' => [t::w('Changed', 'Өзгертілген'), $sus_all], '1' => [t::w('After 1 hour', '1 сағаттан соң'), $sus_late]] as $sk => $sv): ?>
						<a class="k_br_i <?=($f_sus === (string)$sk ? 'k_br_act' : '')?>" href="?<?=htmlspecialchars(http_build_query(array_merge($_GET, ['sus' => ($f_sus === (string)$sk ? '' : $sk)])))?>" title="<?=t::w('Items or sum changed', 'Құрамы не сомасы өзгерген')?>"><i class="far fa-exclamation-triangle"></i><span><?=$sv[0]?></span><?=($sv[1] ? ' <b>'.count($sv[1]).'</b>' : '')?></a>
					<? endforeach ?>
				</div>
				<style>
					.or_fsus .k_br_i i { color: #d9534f; }
					.or_fsus .k_br_i b { margin-left: 4px; color: #d9534f; }
					.or_sus { background: #f5f5f5; color: #444; border-radius: 10px; padding: 8px 10px; margin-bottom: 8px; font-size: 13px; }
					.or_sus_late { background: #fdecea; border-radius: 10px; padding: 8px 10px; margin-bottom: 8px; font-size: 13px; color: #8a1f17; }
					.or_sus_h { font-weight: 600; margin-bottom: 4px; }
					.or_sus_i { line-height: 1.4; word-break: break-word; }
					.or_sus_i span { opacity: .7; }
					.or_sus_il { color: #c0392b; font-weight: 600; }
				</style>
				<? endif ?>
			</div>

			<div class="or_sum">
				<div class="or_sum_i or_sum_main"><span><?=t::w('Total', 'Жалпы')?> (<?=$allorder['count']?>)</span><b class="fr_price"><?=$allorder['total']?></b></div>
				<div class="or_sum_i"><span>Kaspi QR</span><b class="fr_price"><?=$allorder['pay_qr']?></b></div>
				<div class="or_sum_i"><span><?=t::w('Cash', 'Қолма-қол')?></span><b class="fr_price"><?=$allorder['pay_cash']?></b></div>
				<? if ($allorder['pay_transfer']): ?><div class="or_sum_i"><span><?=t::w('Transfer', 'Аударым')?></span><b class="fr_price"><?=$allorder['pay_transfer']?></b></div><? endif ?>
				<? if ($allorder['pay_delivery']): ?><div class="or_sum_i"><span><?=t::w('Delivery', 'Жеткізу')?></span><b class="fr_price"><?=$allorder['pay_delivery']?></b></div><? endif ?>
				<? if ($allorder['pay_red']): ?><div class="or_sum_i"><span>RED</span><b class="fr_price"><?=$allorder['pay_red']?></b></div><? endif ?>
				<? if ($allorder['promo']): ?><div class="or_sum_i"><span><?=t::w('Promotions', 'Акция жеңілдігі')?></span><b class="fr_price"><?=$allorder['promo']?></b></div><? endif ?>
				<? if ($allorder['pay_prepay']): ?><div class="or_sum_i"><span><?=t::w('Prepayment', 'Предоплата')?></span><b class="fr_price"><?=$allorder['pay_prepay']?></b></div><? endif ?>
				<? if ($allorder['debt']): ?><div class="or_sum_i"><span><?=t::w('Debt', 'Қарыз')?></span><b class="fr_price"><?=$allorder['debt']?></b></div><? endif ?>
				<? if ($allorder['ret']): ?><div class="or_sum_i"><span><?=t::w('Returns', 'Қайтарулар')?></span><b>−<?=number_format($allorder['ret'], 0, '', ' ')?> ₸</b></div>
				<div class="or_sum_i or_sum_main"><span><?=t::w('Net', 'Таза түсім')?></span><b class="fr_price"><?=$allorder['total'] - $allorder['ret']?></b></div><? endif ?>
			</div>

		</div>

	<? // Чек терезесі: тауарлар, төлем, қайтарулар, тарих (orders/receipt.php) ?>
	<div class="rv_pop dsp_n" role="dialog" aria-modal="true"><div class="rv_box"><div class="rv_bar"><b><?=t::w('Receipt', 'Чек')?></b><a class="rv_print" href="#" target="_blank" rel="noopener"><i class="far fa-print"></i></a><span class="rv_x">&times;</span></div><div class="rv_c"></div></div></div>
	<style>
		.sl_f { display: flex; flex-direction: column; gap: 8px; padding: 12px; margin-bottom: 10px; background: #fff; border: 1px solid #e6e8e4; border-radius: 12px; }
		.sl_row { display: flex; gap: 8px; }
		.sl_row > * { flex: 1; min-width: 0; }
		.sl_row label { display: flex; flex-direction: column; gap: 2px; font-size: 12px; color: #767c78; }
		.sl_f input, .sl_f select { height: 40px; padding: 0 10px; border: 1px solid #e6e8e4; border-radius: 10px; background: #f6f7f5; font-size: 14px; width: 100%; }
		.sl_f .btn { height: 40px; justify-content: center; }
		.or_rcpt { cursor: pointer; margin-right: 6px; }
		.or_badges { display: flex; flex-wrap: wrap; gap: 6px; margin: 6px 0; }
		.or_bdg { padding: 3px 8px; border-radius: 8px; font-size: 12px; font-weight: 600; }
		.or_bdg_r { background: #fdecea; color: #b42318; }
		.or_bdg_d { background: #fff4e5; color: #b45309; }
		.rv_pop { position: fixed; inset: 0; z-index: 10050; background: rgba(15, 20, 18, .45); display: flex; align-items: center; justify-content: center; padding: 16px; }
		.rv_pop.dsp_n { display: none; }
		.rv_box { background: #fff; border-radius: 16px; width: 100%; max-width: 560px; max-height: 90vh; display: flex; flex-direction: column; box-shadow: 0 12px 40px rgba(0,0,0,.2); }
		.rv_bar { display: flex; align-items: center; gap: 12px; padding: 14px 18px; border-bottom: 1px solid #e6e8e4; }
		.rv_bar b { flex: 1; font-size: 17px; }
		.rv_x { font-size: 26px; line-height: 1; cursor: pointer; color: #767c78; }
		.rv_print { color: #0c8f59; }
		.rv_c { overflow: auto; padding: 14px 18px 18px; }
		.rv_h { display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: baseline; margin-bottom: 10px; color: #545a56; font-size: 13px; }
		.rv_h b { font-size: 20px; color: #1c1f1d; }
		.rv_t { width: 100%; border-collapse: collapse; font-size: 14px; }
		.rv_t th { text-align: left; font-size: 12px; color: #767c78; font-weight: 600; padding: 4px 0; border-bottom: 1px solid #e6e8e4; }
		.rv_t td { padding: 5px 0; border-bottom: 1px dashed #eef0ee; vertical-align: top; }
		.rv_t td:last-child, .rv_t th:last-child { text-align: right; white-space: nowrap; }
		.rv_t s { color: #9aa09c; font-size: 12px; }
		.rv_sub td { color: #545a56; }
		.rv_tot td { font-weight: 700; font-size: 16px; border-bottom: 0; }
		.rv_sec { margin: 14px 0 6px; font-weight: 600; }
		.rv_pay { display: flex; flex-wrap: wrap; gap: 6px; }
		.rv_pay span { padding: 6px 10px; background: #f1f3f0; border-radius: 8px; font-size: 13px; }
		.rv_ret { padding: 8px 10px; margin-bottom: 6px; background: #fdecea; border-radius: 10px; font-size: 13px; }
		.rv_ri { margin-left: 10px; color: #545a56; }
		.rv_log { font-size: 13px; color: #545a56; display: flex; flex-direction: column; gap: 3px; }
		.rv_log span { color: #9aa09c; }
	</style>
	<script>
		// Чек терезесі: «чек» белгісін басқанда жүктеледі
		document.addEventListener('click', function (e) {
			var b = e.target.closest && e.target.closest('.or_rcpt'), pop = document.querySelector('.rv_pop')
			if (b && pop) {
				var id = b.getAttribute('data-id')
				pop.querySelector('.rv_c').innerHTML = '…'
				pop.querySelector('.rv_print').href = '/orders/order_print.php?orderID=' + encodeURIComponent(id)
				pop.classList.remove('dsp_n')
				fetch('/orders/receipt.php?id=' + encodeURIComponent(id), { credentials: 'same-origin' }).then(function (r) { return r.text() }).then(function (t) { pop.querySelector('.rv_c').innerHTML = t })
				return
			}
			if (pop && (e.target === pop || (e.target.closest && e.target.closest('.rv_x')))) pop.classList.add('dsp_n')
		})
		document.addEventListener('keydown', function (e) { if (e.key == 'Escape') { var p = document.querySelector('.rv_pop'); if (p) p.classList.add('dsp_n') } })
	</script>

	</div>

<? include "../block/footer.php"; ?>
