<? include "../config/core.php";

	//
	if (!$user_id) { header('location: /'); exit(); }
	if ($user_right['positions_id'] == 3) { header('location: /kassa/'); exit(); }


	// Сату тізімі: сүзгі, жолдар, панель — orders/sl_lib.php (касса беттерімен ортақ)
	require_once __DIR__.'/sl_lib.php';
	[$f, $where] = sl::where($_GET, ['company' => (int)$company]);
	$f_status = $f['status']; $f_branch = $f['branch'];
	$d_all = sl::load($where);
	$o_rows = $d_all['rows']; $o_ret = $d_all['ret']; $o_open = $d_all['open']; $o_cnt = $d_all['cnt'];
	$o_branches = []; $o_br_code = [];
	$obq = db::query("select * from company_branch where company_id = '$company' order by number asc");
	while ($ob = mysqli_fetch_assoc($obq)) { $o_branches[] = $ob; $o_br_code[$ob['id']] = fun::onum_pfx($ob['id']); }
	$cashiers = sl::cashiers($company);
	$or_lg_on = false;
	// Көрініс: тізім (әдепкі) не карточка — cookie or_view
	$o_view = @$_COOKIE['or_view'] === 'card' ? 'card' : 'list';
	$pay_names = sl::pm_names();
	// статус түстері, тізімде жоқ болса базадағы түс
	if (!isset($st_colors_db)) { $st_colors_db = []; $stc_q = db::query("select name_ru, clr from retail_orders_status"); while ($stc = mysqli_fetch_assoc($stc_q)) $st_colors_db[trim($stc["name_ru"])] = $stc["clr"]; } $st_colors = $st_colors_db;
	$st_all = []; $q_st = db::query("select * from retail_orders_status where id in (4, 5) order by number asc"); while ($r_st = mysqli_fetch_assoc($q_st)) $st_all[] = $r_st; // 013: тек Сатылды, Бас тарту

	$allorder = ['count' => 0, 'total' => 0, 'pay_qr' => 0, 'pay_cash' => 0, 'pay_transfer' => 0, 'pay_red' => 0, 'promo' => 0, 'ret' => 0, 'debt' => 0];
	require_once "../config/promo.php";
	foreach ($o_rows as $buy_d) {
		// «Бас тарту» (5) есепке кірмейді
		$is_draft = ($buy_d['number'] === null || $buy_d['number'] === '');
		if (!$is_draft && $buy_d['order_status'] != 5) {
			$pr_p = promo::on() ? promo::of($buy_d) : null;
			$allorder['count']++;
			$allorder['total'] += $buy_d['total'];
			$allorder['pay_qr'] += $buy_d['pay_qr'];
			$allorder['pay_cash'] += $buy_d['pay_cash'];
			$allorder['pay_transfer'] += (int)@$buy_d['pay_transfer'];
			$allorder['pay_red'] += (int)@$buy_d['pay_red'];
			$allorder['promo'] += $pr_p ? $pr_p['sum'] : 0;
			$allorder['ret'] += (int)@$o_ret[(int)$buy_d['id']]['t'];
			$allorder['debt'] += (int)@$buy_d['debt_sum'];
		}
	}


	// site setting
	$menu_name = 'orders';
	$pod_menu_name = 'main';
	$page_name = 'Тапсырыстар';
	$page_key = 'Orders';
	$site_set['view_dt'] = 1;
	$css = ['orders', 'orcard', 'saleslist'];
	$js = ['orders', 'orcard', 'saleslist'];
?>
<? include "../block/header.php"; ?>

	<div class="flex_clm_rev" data-ajx-nav=".flex_clm_rev">

		<div class="bl_c">

			<div class="uc_u adm_or<?=($o_rows && $o_view == 'list' ? ' sl_list' : '')?>">

				<? if ($o_rows && $o_view == 'list'): echo sl::table($d_all, $cashiers); elseif ($o_rows): ?>
					<? foreach ($o_rows as $buy_d): ?>
						<?
							$oid = (int)$buy_d['id'];
							$order_sts = fun::order_sts($buy_d['order_status']);
							$st_name = trim(@$order_sts['name_ru']);
							$st_clr = $st_colors[$st_name] ?? ($st_colors[trim(@$order_sts['name_kz'])] ?? @$order_sts['clr']);
							$pay_red = intval($buy_d['pay_red'] ?? 0);
							$pr_p = promo::on() ? promo::of($buy_d) : null; // акция жеңілдігі
							$is_draft = ($buy_d['number'] === null || $buy_d['number'] === '');
							$is_open = $is_draft || !(int)$buy_d['paid']; // ашық (төленбеген) себет: статус таңдалмайды
							$o_rt = (int)@$o_ret[$oid]['t']; $o_db = (int)@$buy_d['debt_sum']; // қайтару, қарыз белгілері
							$o_rs = or_ret_state($o_rt, $buy_d['total'], isset($o_open[$oid]));
						?>

						<div class="uc_ui or_card<?=($is_draft?' or_draft':'')?>" data-oid="<?=$oid?>" style="--st:<?=$st_clr?>;">
							<div class="uc_uil2">
								<div class="uc_uil2_top">
									<? if ($is_draft): ?>
										<div class="uc_uil2_nmb or_draft_nmb" title="Сақталмаған"><i class="fal fa-pen"></i></div>
									<? else: ?>
										<div class="uc_uil2_nmb"><?=htmlspecialchars((string)@$o_br_code[$buy_d['branch_id']])?><?=$buy_d['number']?></div>
									<? endif ?>
									<div class="uc_uil2_topc">
										<div class="uc_uil2_date or_meta">
											<div class="or_dt"><div class="or_tm_r"><b class="or_time"><?=date("H:i", strtotime($buy_d['ins_dt']))?></b></div><span class="or_date"><?=date("d-m-Y", strtotime($buy_d['ins_dt']))?></span></div>
											<span class="or_meta_r"><? if (!$is_draft): ?><i class="far fa-receipt sl_open_id" data-id="<?=$oid?>" title="Чек"></i> <? endif ?><i class="far fa-history or_hist" data-id="<?=$oid?>" title="Статус тарихы"></i></span>
										</div>
									</div>
								</div>
								<div class="uc_uil2_topc1 or_sel">
									<div class="or_status" style="background-color:<?=$st_clr?>;">
										<? if ($is_open): ?>
											<select class="on_status" disabled><option><?=($is_draft ? 'Сақталмаған' : 'Қалдырылған')?></option></select>
										<? else: // Admin: тек «Сатылды» мен «Бас тарту» (013) ?>
										<select class="on_status" data-order-id="<?=$oid?>" title="Статусты өзгерту (admin)">
											<? foreach ($st_all as $s_o): $s_id = (int)$s_o['id']; $s_clr = $st_colors[trim($s_o['name_ru'])] ?? $s_o['clr']; ?>
												<option data-id="<?=$s_id?>" data-clr="<?=htmlspecialchars((string)$s_clr)?>" <?=($s_id == 5 ? 'data-refuse="1"' : '')?> <?=($s_id == (int)$buy_d['order_status'] ? 'selected' : '')?> value=""><?=htmlspecialchars($s_o['name_kz'])?></option>
											<? endforeach ?>
										</select>
										<? endif ?>
									</div>
									<? if ($o_rs): ?><div class="or_rbd"><span class="or_bdg <?=($o_rs == 2 ? 'or_bdg_r' : 'or_bdg_p')?>"><i class="far fa-undo"></i> <?=or_ret_name($o_rs)?></span></div><? endif ?>
								</div>
								<div class="uc_uil2_raz or_items">
									<div class="uc_uil2_trt">
										<div class="uc_uil2_trt1">Атауы</div>
										<div class="uc_uil2_trt2">Саны</div>
										<div class="uc_uil2_trt3">Бағасы</div>
									</div>
									<div class="uc_uil2_trc">
										<?
											$cashboxp = db::query("select * from retail_orders_products where order_id = '$oid' order by ins_dt asc");
											$number = 0; $items_sum = 0; $it_cnt = mysqli_num_rows($cashboxp); $it_fold = $it_cnt > 3; // 3-еуге дейін бәрі көрінеді
										?>
										<? while ($sel_d = mysqli_fetch_assoc($cashboxp)): ?>
											<? $number++; $product_d = product::product($sel_d['product_id']); $items_sum += $sel_d['quantity'] * $sel_d['price']; ?>
											<div class="uc_uil2_trt<?=($it_fold && $number > 2 ? ' or_more_i' : '')?>">
												<div class="uc_uil2_trt1"><?=$number?>. <?=htmlspecialchars((string)$product_d['name_ru'])?></div>
												<div class="uc_uil2_trt2"><?=$sel_d['quantity']?> дана</div>
												<div class="uc_uil2_trt3"><?=or_money($sel_d['quantity'] * $sel_d['price'])?></div>
											</div>
										<? endwhile ?>
										<? if ($it_fold): ?>
										<div class="or_more" data-more="+<?=$number - 2?> тағы" data-less="Жасыру"><span>+<?=$number - 2?> тағы</span><i class="far fa-chevron-down"></i></div>
										<? endif ?>
									</div>
									<? if ($o_db): ?>
									<div class="or_badges">
										<span class="or_bdg or_bdg_d"><i class="far fa-hand-holding-usd"></i> Қарыз <?=or_money($o_db)?></span>
									</div>
									<? endif ?>
									<div class="or_paybox">
										<?=or_tot_html(or_tot($buy_d, $items_sum, $o_rt))?>
									</div>
									<? $rf_r = trim((string)@$buy_d['refuse_reason']);
									if ((int)$buy_d['order_status'] == 5 && $rf_r !== ''): // Бас тарту себебі ?>
									<div class="or_refuse">
										<span class="or_rf_ic"><i class="far fa-ban"></i></span>
										<div class="or_rf_tx">
											<small>Бас тарту себебі</small>
											<b><?=htmlspecialchars($rf_r)?></b>
										</div>
									</div>
									<? endif ?>
								</div>
								<? $show_ph = trim((string)$buy_d['phone']) !== ''; $show_add = trim((string)$buy_d['additional']) !== ''; ?>
								<? if ($show_ph || $show_add): ?>
								<div class="uc_uil2_raz or_addr">
									<div class="oa_box">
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

					<? endforeach ?>
				<? else: ?> <div class="ds_nr"><i class="fal fa-inbox"></i><p><?=t::w('No orders this day', 'Бұл күні тапсырыс жоқ')?></p></div> <? endif ?>

			</div>

		</div>

		<div class="bl_c">

			<div class="uc_ui69">
				<? // Сату тізімі сүзгісі: кезең, кассир, төлем, күйі, іздеу (GET форма; басқа сүзгілер жасырын өрісте сақталады) ?>
				<div class="sl_vw" role="group" aria-label="<?=t::w('View', 'Көрініс')?>">
					<button type="button" class="sl_vw_i <?=($o_view == 'list' ? 'sl_vw_act' : '')?>" data-v="list"><i class="far fa-list"></i> <?=t::w('List', 'Тізім')?></button>
					<button type="button" class="sl_vw_i <?=($o_view == 'card' ? 'sl_vw_act' : '')?>" data-v="card"><i class="far fa-th-large"></i> <?=t::w('Cards', 'Карточка')?></button>
				</div>
				<?=sl::form($f, $cashiers, ['branch' => $f_branch, 'status' => $f_status])?>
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
				<div class="">
					<select name="status" class="on_sort_status">
						<option data-id="" value=""><?=t::w('Status: all', 'Барлық статус')?></option>
						<? $orders_status = db::query("select * from retail_orders_status where id in (4, 5) order by number asc"); // дүкен (013): Сатылды, Бас тарту ?>
						<? while ($orders_status_d = mysqli_fetch_assoc($orders_status)): ?>
							<option data-id="<?=$orders_status_d['id']?>" data-clr="<?=htmlspecialchars((string)($st_colors[trim($orders_status_d['name_ru'])] ?? $orders_status_d['clr']))?>" <?=($f_status == $orders_status_d['id']?'selected':'')?> value="" ><?=htmlspecialchars($orders_status_d['name_kz'])?></option>
						<? endwhile ?>
					</select>
				</div>
			</div>

			<div class="or_sum">
				<div class="or_sum_i or_sum_main"><span><?=t::w('Total', 'Жалпы')?> (<?=$allorder['count']?>)</span><b><?=or_money($allorder['total'])?></b></div>
				<div class="or_sum_i"><span>Kaspi QR</span><b><?=or_money($allorder['pay_qr'])?></b></div>
				<div class="or_sum_i"><span><?=t::w('Cash', 'Қолма-қол')?></span><b><?=or_money($allorder['pay_cash'])?></b></div>
				<? if ($allorder['pay_transfer']): ?><div class="or_sum_i"><span><?=t::w('Transfer', 'Аударым')?></span><b><?=or_money($allorder['pay_transfer'])?></b></div><? endif ?>
				<? if ($allorder['pay_red']): ?><div class="or_sum_i"><span>RED</span><b><?=or_money($allorder['pay_red'])?></b></div><? endif ?>
				<? if ($allorder['promo']): ?><div class="or_sum_i"><span><?=t::w('Promotions', 'Акция жеңілдігі')?></span><b><?=or_money($allorder['promo'])?></b></div><? endif ?>
				<? if ($allorder['debt']): ?><div class="or_sum_i"><span><?=t::w('Debt', 'Қарыз')?></span><b><?=or_money($allorder['debt'])?></b></div><? endif ?>
				<? if ($allorder['ret']): ?><div class="or_sum_i"><span><?=t::w('Returns', 'Қайтарулар')?></span><b>−<?=or_money($allorder['ret'])?></b></div>
				<div class="or_sum_i or_sum_main"><span><?=t::w('Net', 'Таза түсім')?></span><b><?=or_money($allorder['total'] - $allorder['ret'])?></b></div><? endif ?>
			</div>

		</div>

	<?=sl::shell()?>
	<style>
		.or_badges { display: flex; flex-wrap: wrap; gap: 6px; margin: 6px 0; }
		.or_bdg { padding: 3px 8px; border-radius: 8px; font-size: 12px; font-weight: 600; }
		.or_bdg_r { background: #fdecea; color: #b42318; }
		.or_bdg_d { background: #fff4e5; color: #b45309; }
		.or_bdg_p { background: #fff1e6; color: #c2410c; }
		.or_card .or_sel > .or_rbd { flex: 0 0 auto; display: flex; align-items: center; }
		.or_rbd .or_bdg { white-space: nowrap; }
		.or_sub .uc_uil2_trt1 { padding-left: 12px; font-size: 13px; }
		.or_sub .uc_uil2_trt3 { font-size: 13px; }
		.uc_u.adm_or.sl_list { display: block; background: transparent; box-shadow: none; }
		.uc_ui69 .sl_f { flex: 1 1 100%; flex-direction: row; flex-wrap: wrap; align-items: flex-end; margin-bottom: 0; }
		.uc_ui69 .sl_row { flex: 1 1 300px; }
		.uc_ui69 .sl_row:last-child { flex: 0 1 240px; }
		.sl_vw { display: flex; gap: 4px; padding: 4px; background: #f1f3f0; border-radius: 12px; flex: 1 1 100%; max-width: 280px; }
		.sl_vw_i { flex: 1; height: 36px; border: 0; border-radius: 9px; background: transparent; font: inherit; font-size: 14px; color: #545a56; cursor: pointer; }
		.sl_vw_act { background: #fff; color: #1c1f1d; font-weight: 600; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
	</style>
	<script>
		// Тізім / Карточка: таңдау cookie-де сақталады
		document.querySelectorAll('.sl_vw_i').forEach(function (b) { b.addEventListener('click', function () {
			document.cookie = 'or_view=' + b.getAttribute('data-v') + '; path=/; max-age=31536000; samesite=lax'
			location.reload()
		}) })
	</script>

	</div>

<? include "../block/footer.php"; ?>
