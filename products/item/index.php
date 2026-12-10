<? include "../../config/core.php";

	// 
	if (!$user_id) { header('location: /'); exit(); }

	// product
	if (intval(@$_GET['id'])) {
		$product_id = intval($_GET['id']);
		$product = db::query("select * from product where id = '$product_id' and company_id = '$company'");
		if (mysqli_num_rows($product)) {
			$product_d = mysqli_fetch_assoc($product);

			// catalog
			$catalog_id = $product_d['catalog_id'];
			$catalog_d = product::pr_catalog($product_d['catalog_id']);
			
		} else { header('location: /products/'); exit(); }
	} else { header('location: /products/'); exit(); }


	// штрихкодтар (product_barcode) + CSRF (склад бөлімімен ортақ сессия токені)
	require_once __DIR__.'/../../config/barcode.php';
	if (empty($_SESSION['stk_csrf'])) $_SESSION['stk_csrf'] = bin2hex(random_bytes(16));
	$bc_on = bc::ok();
	$bc_list = $bc_on ? bc::codes($company, $product_id) : [];

	// site setting
	$menu_name = 'products';
	$pod_menu_name = 'main';
	$page_name = fun::name_text($product_d['name_kz'] ?: $product_d['name_ru']);
	$site_set['header'] = true;
	$site_set['menu'] = true;
	$site_set['atops'] = true;
	$site_set['footer'] = false;
	$site_set['utop_bk'] = 'products';
	$site_set['utop_type'] = 'item';
	$site_set['utop_nm'] = $page_name;
	$css = ['products/main', 'products/item', 'products/photo'];
	$js = ['products/main', 'products/item', 'name_ed', 'products/photo', 'products/label_pop'];
?>
<? include "../../block/header.php"; ?>

	<div class="bl_c it_page" data-ajx-nav=".it_page">

		<? include "../aheader.php"; ?>

		<? // жиынтық (сет): product.is_set белгісі не құрамы бар (product_set_item). Жиынтық сатылғанда қоймадан ішіндегі тауарлар шығады (config/stock.php)
			$is_set = !empty($product_d['is_set']);
			if (!$is_set && ($stq = db::query("select id from product_set_item where set_id = '$product_id' limit 1"))) $is_set = mysqli_num_rows($stq) > 0;
		?>

		<div class="pitem">

			<? $pc_cats = db::query("select id, name_kz, name_ru, color from product_catalog where company_id = '$company' and (arh is null or arh = 0) order by number asc, id asc"); ?>
			<div class="pcard" data-id="<?=$product_id?>">
				<div class="pcard_top">
					<div class="pcard_clr pph<?=(!empty($product_d['img']) ? ' pph_on' : '')?>" data-id="<?=$product_id?>" title="<?=t::w('Click to add photo', 'Басып фото қосыңыз')?>" style="background:<?=htmlspecialchars(($catalog_d['color'] ?? '') ?: '#b3bac7')?>"><? if (!empty($product_d['img'])): ?><img class="pph_img" src="<?=(preg_match('~^https?://~', $product_d['img']) ? htmlspecialchars($product_d['img']) : '/assets/uploads/products/'.rawurlencode($product_d['img']))?>" alt="" onerror="this.parentNode.classList.remove('pph_on');this.remove()"><? endif ?><i class="fal fa-camera pph_def"></i><span class="pph_ic"><i class="fal fa-camera"></i></span><span class="pph_del" title="<?=t::w('Delete photo', 'Фотоны өшіру')?>"><i class="fal fa-trash-alt"></i></span></div>
					<div class="pcard_ttl">
						<div class="pcard_name"><?=fun::name_html($product_d['name_kz'] ?: $product_d['name_ru'])?></div>
						<div class="pcard_sub">
							<span><i class="fal fa-folder"></i> <?=($catalog_d ? htmlspecialchars($catalog_d['name_'.$lang] ?: $catalog_d['name_ru']) : t::w('No catalog', 'Каталогсыз'))?></span>
							<? // баға режимі (037, company.price_mode): 0 — бөлшек + көтерме баға, 1 — әр точкаға бөлек баға
								$pc_mode = fun::has_col('company', 'price_mode') ? (int)@mysqli_fetch_assoc(db::query("select price_mode from company where id = '".(int)$company."'"))['price_mode'] : 0;
								$pc_opt = $pc_mode != 1 && fun::has_col('product', 'opt_price'); // көтерме баға (008): Оптом точкасы осы бағамен сатады ?>
							<span class="pcard_price"><?=($pc_opt ? t::w('Retail', 'Бөлшек').' ' : '')?><?=number_format((int)$product_d['price'], 0, '', ' ')?> ₸</span>
							<? if ($pc_opt && (int)$product_d['opt_price'] > 0): ?><span class="pcard_price"><?=t::w('Wholesale', 'Көтерме')?> <?=number_format((int)$product_d['opt_price'], 0, '', ' ')?> ₸</span><? endif ?>
							<? if ($product_d['arh']): ?><span class="pcard_arh"><i class="fal fa-archive"></i> <?=t::w('In archive', 'Архивте')?></span><? endif ?>
						</div>
					</div>
				</div>
				<div class="pcard_form">
					<div class="pcard_f">
						<span class="pcard_l"><?=t::w('Name (kazakh)', 'Атауы (қазақша)')?></span>
						<div class="nm_ed">
							<div class="nm_tb"><button type="button" class="nm_red"><?=t::w('Bold red', 'Қалың қызыл')?></button><button type="button" class="nm_clr"><?=t::w('Clear', 'Тазалау')?></button></div>
							<div class="nm_ce" contenteditable="true"><?=fun::name_html($product_d['name_kz'])?></div>
							<input type="hidden" class="pc_name_kz" value="<?=htmlspecialchars(fun::name_save($product_d['name_kz']))?>">
						</div>
					</div>
					<div class="pcard_f">
						<span class="pcard_l"><?=t::w('Name (russian)', 'Атауы (орысша)')?></span>
						<div class="nm_ed">
							<div class="nm_tb"><button type="button" class="nm_red"><?=t::w('Bold red', 'Қалың қызыл')?></button><button type="button" class="nm_clr"><?=t::w('Clear', 'Тазалау')?></button></div>
							<div class="nm_ce" contenteditable="true" data-ph="<?=t::w('If empty, kazakh name is used', 'Бос қалса, қазақшасы жазылады')?>"><?=fun::name_html($product_d['name_ru'])?></div>
							<input type="hidden" class="pc_name_ru" value="<?=htmlspecialchars(fun::name_save($product_d['name_ru']))?>">
						</div>
					</div>
					<div class="pcard_f pcard_f_wide">
						<span class="pcard_l"><?=t::w('Catalog', 'Каталог')?></span>
						<? $pc_sel = 0; $pc_html = ''; while ($pc = mysqli_fetch_assoc($pc_cats)) {
							$on = $pc['id'] == $product_d['catalog_id']; if ($on) $pc_sel = (int)$pc['id'];
							$pc_html .= '<button type="button" class="k_br_i cp_i'.($on ? ' k_br_act' : '').'" data-id="'.$pc['id'].'"><span class="cp_sq" style="background:'.htmlspecialchars($pc['color'] ?: '#b3bac7').'"></span><span>'.htmlspecialchars($pc['name_'.$lang] ?: $pc['name_ru']).'</span></button>';
						} ?>
						<input type="hidden" class="pc_catalog" value="<?=$pc_sel?>">
						<div class="cat_pick">
							<button type="button" class="k_br_i cp_i<?=(!$pc_sel ? ' k_br_act' : '')?>" data-id="0"><span class="cp_sq" style="background:#b3bac7"></span><span><?=t::w('No catalog', 'Каталогсыз')?></span></button>
							<?=$pc_html?>
						</div>
					</div>
					<label class="pcard_f">
						<span class="pcard_l"><?=($pc_opt ? t::w('Retail price', 'Бөлшек бағасы (розница)') : ($pc_mode == 1 ? t::w('Base price', 'Негізгі баға') : t::w('Price', 'Бағасы')))?>, ₸</span>
						<input type="text" class="pcard_in pc_price" inputmode="numeric" value="<?=(int)$product_d['price']?>">
					</label>
					<? if ($pc_opt): ?>
						<label class="pcard_f">
							<span class="pcard_l"><?=t::w('Wholesale price', 'Көтерме бағасы (оптом)')?>, ₸</span>
							<input type="text" class="pcard_in pc_opt" inputmode="numeric" value="<?=((int)$product_d['opt_price'] > 0 ? (int)$product_d['opt_price'] : '')?>" placeholder="<?=htmlspecialchars(t::w('Empty: retail price', 'Бос болса — бөлшек баға'))?>">
						</label>
					<? endif ?>
					<? // Әр точканың өз бағасы (037): 2+ точкалы компанияда. Бос — точканың әдепкі бағасы (көтерме точкада оптом, әйтпесе бөлшек)
						$pc_bp = [];
						if ($pc_mode == 1 && mysqli_num_rows(db::query("SHOW TABLES LIKE 'product_branch_price'"))) {
							$q = db::query("select id, name".(fun::has_col('company_branch', 'price_type') ? ", price_type" : ", 0 price_type")." from company_branch where company_id = '".(int)$company."' order by number, id");
							while ($q && $b = mysqli_fetch_assoc($q)) $pc_bp[(int)$b['id']] = $b + ['own' => ''];
							if (count($pc_bp) < 2) $pc_bp = [];
							$q = $pc_bp ? db::query("select branch_id, price from product_branch_price where product_id = '".(int)$product_id."' and price > 0") : null;
							while ($q && $x = mysqli_fetch_assoc($q)) if (isset($pc_bp[(int)$x['branch_id']])) $pc_bp[(int)$x['branch_id']]['own'] = (int)$x['price'];
						} ?>
					<? if ($pc_bp): ?>
						<div class="pcard_f pcard_f_wide">
							<span class="pcard_l"><?=t::w('Point prices', 'Точка бағалары')?></span>
							<div class="pc_bp">
								<? foreach ($pc_bp as $bid => $b): $def = (int)$product_d['price']; ?>
									<label class="pc_bp_i"><span><?=htmlspecialchars($b['name'])?>, ₸</span><input type="text" class="pcard_in pc_bp_in" inputmode="numeric" data-b="<?=$bid?>" value="<?=$b['own']?>" placeholder="<?=number_format($def, 0, '', ' ')?>"></label>
								<? endforeach ?>
							</div>
							<span class="pc_bp_n"><?=t::w('point_price_note', 'Бос қалса, точка негізгі бағамен сатады (сұр сан).')?></span>
						</div>
						<style>
							.pc_bp{ display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 10px; }
							.pc_bp_i{ display: flex; flex-direction: column; gap: 4px; }
							.pc_bp_i span{ font-size: 13px; color: var(--bp-muted, #767c78); }
							.pc_bp_n{ display: block; margin-top: 6px; font-size: 12px; color: var(--bp-muted, #767c78); }
						</style>
					<? endif ?>
					<? if (fun::has_col('product', 'unit')): // кг-мен сату — баға 1 кг үшін, кассада салмағы жазылады ?>
						<label class="pcard_f">
							<span class="pcard_l"><?=t::w('Sold by', 'Қалай сатылады')?></span>
							<select class="pcard_in pc_unit">
								<option value=""><?=t::w('By piece', 'Данамен')?></option>
								<option value="kg"<?=(@$product_d['unit'] == 'kg' ? ' selected' : '')?>><?=t::w('By weight (price per kg)', 'Салмақпен (баға 1 кг үшін)')?></option>
							</select>
						</label>
					<? endif ?>
					<? if (fun::has_col('product', 'description')): ?>
						<label class="pcard_f pcard_f_wide">
							<span class="pcard_l"><?=t::w('Description', 'Сипаттамасы')?></span>
							<textarea class="pcard_in pcard_ta pc_desc" rows="3" maxlength="1000" placeholder="<?=t::w('Description hint', 'Мысалы: тауық еті, сыр, помидор, соус. Кассада тағамды ұзақ басқанда көрінеді.')?>"><?=htmlspecialchars((string)$product_d['description'])?></textarea>
						</label>
					<? endif ?>
					<? if (fun::has_col('product', 'article')): ?>
							<label class="pcard_f">
								<span class="pcard_l"><?=t::w('Article', 'Артикул')?></span>
								<input type="text" class="pcard_in pc_article" maxlength="64" value="<?=htmlspecialchars((string)@$product_d['article'])?>" autocomplete="off">
							</label>
						<? endif ?>
						<? if ($bc_on): ?>
							<div class="pcard_f pcard_f_wide pc_bc" data-csrf="<?=htmlspecialchars($_SESSION['stk_csrf'])?>">
								<span class="pcard_l"><?=t::w('Barcodes', 'Штрихкодтар')?></span>
								<div class="bc_list">
									<? foreach ($bc_list as $x): ?><span class="bc_chip" data-bid="<?=(int)$x['id']?>"><b><?=htmlspecialchars($x['barcode'])?></b><button type="button" class="bc_x" title="<?=htmlspecialchars(t::w('Remove', 'Алып тастау'))?>"><i class="fal fa-times"></i></button></span><? endforeach ?>
								</div>
								<div class="bc_add">
									<input type="text" class="pcard_in bc_in" maxlength="64" inputmode="text" autocomplete="off" placeholder="<?=htmlspecialchars(t::w('Scan or type a barcode', 'Штрихкодты сканерлеңіз не жазыңыз'))?>">
									<button type="button" class="btn bc_add_b"><i class="far fa-plus"></i><span><?=t::w('Add', 'Қосу')?></span></button>
									<button type="button" class="btn btn_cl bc_gen_b"><i class="fal fa-barcode"></i><span><?=t::w('Generate barcode', 'Штрихкод жасау')?></span></button>
								</div>
							</div>
						<? endif ?>
				</div>
				<div class="pcard_btns">
					<div class="btn pc_save"><i class="far fa-check"></i><span><?=t::w('Save', 'Сақтау')?></span></div>
					<div class="btn btn_cl" role="button" tabindex="0" data-lbpop="<?=$product_id?>"><? // Жапсырма басу терезесі (assets/js/products/label_pop.js): өлшем, сан, көрініс, басу ?><i class="fal fa-tags"></i><span><?=t::w('Print labels', 'Жапсырма басу')?></span></div>
					<? if (!$product_d['arh']): ?><div class="btn btn_cl pit_del pr_delete" data-id="<?=$product_id?>"><i class="fal fa-archive"></i><span><?=t::w('Send to archive', 'Архивке жіберу')?></span></div><? endif ?>
				</div>
			</div>


			<?
				$has_cost = fun::has_col('product', 'cost_price');
				$d_price = (int)$product_d['price'];
				$fmt = function ($n) { return number_format((int)$n, 0, '', ' '); };
				// 0.500 → 0,5; 2.000 → 2
				$qfmt = function ($q) { return str_replace('.', ',', rtrim(rtrim(number_format((float)$q, 3, '.', ''), '0'), '.')); };
				$si_rows = []; $si_cost = 0; $si_opts = null;
				if ($is_set) {
					$q = db::query("select si.*, d.name_ru d_ru, d.name_kz d_kz".($has_cost ? ", d.cost_price d_cost" : "")." from product_set_item si join product d on d.id = si.product_id where si.set_id = '$product_id' order by si.id");
					while ($q && $r = mysqli_fetch_assoc($q)) {
						$r['nm'] = strip_tags((string)($r['d_kz'] ?: $r['d_ru']));
						$r['unit_c'] = (float)@$r['d_cost'];
						$r['cost'] = $r['unit_c'] * $r['quantity'];
						$si_cost += $r['cost'];
						$si_rows[] = $r;
					}
					$si_profit = $d_price - $si_cost;
					$si_opts = db::query("select id, name_ru, name_kz from product where company_id = '$company' and arh = 0 and id <> '$product_id' and ifnull(is_set, 0) = 0 order by name_ru");
				}
			?>
			<div class="item_c pk_c">
				<div class="item_is"><?=t::w('Product kind', 'Бұл не?')?></div>
				<div class="pk_seg">
					<button type="button" class="pk_b<?=(!$is_set ? ' pk_on' : '')?>" data-v="0"><i class="fal fa-box"></i><b><?=t::w('Single item', 'Жеке тауар')?></b><small><?=t::w('Single item hint', 'Қоймада өз қалдығы бар, бір данамен сатылады.')?></small></button>
					<button type="button" class="pk_b pk_set<?=($is_set ? ' pk_on' : '')?>" data-v="1"><i class="fal fa-box-full"></i><b><?=t::w('Set', 'Жиынтық (сет)')?></b><small><?=t::w('Set hint', 'Бірнеше тауардың жиынтығы. Сатылғанда қоймадан ішіндегі тауарлар шығады.')?></small></button>
				</div>
			</div>
			<style>
				.pk_seg{ display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-top: 12px; }
				.pk_b{ text-align: left; padding: 14px 16px; border: 2px solid var(--bp-line, #e7e7e7); border-radius: 14px; background: #fff; font: inherit; cursor: pointer; display: grid; grid-template-columns: 34px 1fr; column-gap: 8px; align-items: center; color: #1b1f27; }
				.pk_b i{ grid-row: 1 / 3; font-size: 22px; color: #767c78; }
				.pk_b b{ font-size: 16px; } .pk_b small{ font-size: 12px; color: #6b717c; line-height: 1.4; margin-top: 2px; }
				.pk_b:hover{ border-color: #cfd5dd; }
				.pk_b.pk_on{ border-color: var(--bp-green, #0EA768); background: #eefaf4; } .pk_b.pk_on i{ color: var(--bp-green, #0EA768); }
				.pk_b.pk_set.pk_on{ border-color: #2f5bd3; background: #eef3ff; } .pk_b.pk_set.pk_on i{ color: #2f5bd3; }
				.pk_busy{ opacity: .5; pointer-events: none; }
				@media (max-width: 600px){ .pk_seg{ grid-template-columns: 1fr; } }
			</style>
			<script>
				(function () {
					if (window.__pk_on) return; window.__pk_on = 1;
					document.addEventListener('click', function (e) {
						var b = e.target.closest('.pk_b'); if (!b || b.classList.contains('pk_on')) return;
						var box = b.closest('.pk_c'), pid = document.querySelector('.pcard') ? document.querySelector('.pcard').dataset.id : 0;
						var fd = new FormData(); fd.append('id', pid); fd.append('v', b.dataset.v);
						box.classList.add('pk_busy');
						fetch('/products/item/get.php?set_flag', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) {
							box.classList.remove('pk_busy');
							if (t.trim() == 'yes') location.reload(); /* блоктардың скрипті бет ашылғанда ғана іске қосылады */ else (window.mess || alert)('Қате, қайта көріңіз');
						}).catch(function () { box.classList.remove('pk_busy'); });
					});
				})();
			</script>
			<? if ($is_set): ?>
			<div class="item_c ci_c si_c">
				<div class="ci_head">
					<div class="item_is"><?=t::w('Set contents', 'Жиынтықтың ішінде')?> <small class="pk_sub"><?=t::w('Set contents hint', 'қандай тауарлар, қанша дана')?></small></div>
					<? if ($si_rows && $has_cost): ?>
						<div class="ci_sum">
							<span><?=t::w('Cost', 'Өзіндік құны')?>: <b><?=$fmt($si_cost)?> ₸</b></span>
							<span><?=t::w('Price', 'Бағасы')?>: <b><?=$fmt($d_price)?> ₸</b></span>
							<span class="<?=($si_profit >= 0 ? 'ci_pos' : 'ci_neg')?>"><?=t::w('Profit', 'Пайда')?>: <b><?=$fmt($si_profit)?> ₸<?=($d_price ? ' ('.round($si_profit * 100 / $d_price).'%)' : '')?></b></span>
						</div>
					<? endif ?>
				</div>
				<? if ($si_rows): ?>
					<div class="ci_tbl">
						<div class="ci_tr ci_th"><div>#</div><div><?=t::w('Name', 'Атауы')?></div><div><?=t::w('Quantity', 'Саны')?></div><div><?=t::w('Cost', 'Өзіндік құны')?></div><div></div></div>
						<? foreach ($si_rows as $i => $r): ?>
							<div class="ci_tr" data-id="<?=$r['id']?>" data-qty="<?=$qfmt($r['quantity'])?>">
								<div class="ci_n"><?=$i + 1?></div>
								<div class="ci_nm"><a href="/products/item/?id=<?=(int)$r['product_id']?>"><?=htmlspecialchars($r['nm'])?></a>
									<? if ($has_cost): ?><small><?=$fmt($r['unit_c'])?> ₸ / шт</small><? endif ?></div>
								<div class="ci_q"><b><?=$qfmt($r['quantity'])?></b> шт</div>
								<div class="ci_cost"><?=$fmt($r['cost'])?> ₸</div>
								<div class="ci_btns">
									<div class="ctg_b si_edit" title="<?=t::w('Edit', 'Өзгерту')?>"><i class="fal fa-pen"></i></div>
									<div class="ctg_b ctg_b_red si_del" title="<?=t::w('Remove', 'Алып тастау')?>"><i class="fal fa-times"></i></div>
								</div>
							</div>
						<? endforeach ?>
					</div>
				<? else: ?>
					<div class="ci_hint"><i class="fal fa-info-circle"></i> <?=t::w('Set empty hint', 'Жиынтыққа кіретін тауарларды қосыңыз.')?></div>
				<? endif ?>
				<form class="si_add">
					<select class="si_sel" required>
						<option value=""><?=t::w('Choose item', 'Тауар таңдаңыз')?></option>
						<? while ($o = mysqli_fetch_assoc($si_opts)): ?><option value="p<?=$o['id']?>"><?=htmlspecialchars(strip_tags($o['name_ru'] ?: $o['name_kz']))?></option><? endwhile ?>
					</select>
					<input class="si_qty" type="text" inputmode="decimal" value="1" title="<?=t::w('Quantity', 'Саны')?>">
					<button type="submit" class="btn si_add_b"><i class="far fa-plus"></i><span><?=t::w('Add to set', 'Жиынтыққа қосу')?></span></button>
				</form>
			</div>
			<style>
				.si_add{ display: flex; gap: 8px; margin-top: 14px; flex-wrap: wrap; }
				.si_sel{ flex: 1; min-width: 220px; height: 46px; padding: 0 12px; border: 1px solid var(--bp-line, #e7e7e7); border-radius: 10px; background: #fff; font: inherit; font-size: 15px; }
				.si_qty{ width: 80px; height: 46px; padding: 0 12px; border: 1px solid var(--bp-line, #e7e7e7); border-radius: 10px; font: inherit; font-size: 15px; text-align: center; }
				.si_add_b{ height: 46px; border: 0; cursor: pointer; font: inherit; font-weight:600; display: flex; align-items: center; gap: 8px; background: var(--bp-green, #0EA768) !important; color: #fff; }
				.si_c .ci_nm a{ color: inherit; } .si_c .ci_nm a:hover{ color: var(--bp-blue, #0c8f59); }
				.pk_sub{ font-size: 13px; font-weight: 500; color: var(--bp-muted, #767c78); margin-left: 6px; }
			</style>
			<script>
				(function () {
					// оқиғалар document-те: блок AJAX-пен жаңарса да жұмыс істейді
					var PID = <?=(int)$product_id?>;
					var msg = function (t) { if (window.mess) mess(t); else alert(t); };
					var send = function (act, data) {
						var fd = new FormData(); for (var k in data) fd.append(k, data[k]);
						return fetch('/products/item/get.php?' + act, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) {
							t = t.trim(); if (t == 'yes') ajx('.it_page'); else msg(t == 'qty' ? 'Санын дұрыс жазыңыз' : 'Қате, қайта көріңіз');
						});
					};
					document.addEventListener('submit', function (e) {
						var fm = e.target.closest('.si_add'); if (!fm) return;
						e.preventDefault();
						var v = fm.querySelector('.si_sel').value; if (!v) return;
						send('si_add', { id: PID, item: v, quantity: fm.querySelector('.si_qty').value });
					});
					document.addEventListener('click', function (e) {
						var b = e.target.closest('.si_c .si_edit');
						if (b) { var tr = b.closest('.ci_tr'); askIn('Саны', tr.dataset.qty, function (q) { send('si_qty', { id: tr.dataset.id, quantity: q }); }, { mode: 'decimal' }); return; }
						b = e.target.closest('.si_c .si_del');
						if (b) ask('Жиынтықтан алып тастау керек пе?', function () { send('si_del', { id: b.closest('.ci_tr').dataset.id }); }, { ok: 'Алып тастау' });
					});
				})();
			</script>
			<? endif ?>

		</div>
	</div>

<? include "../../block/footer.php"; ?>

   <!-- тағам карточкасын сақтау (ескі «Обновить вид товара» панелінің орнына) -->
   <script>
      (function () {
         // оқиғалар document-те: карточка AJAX-пен жаңарса да жұмыс істейді
         var card = document.querySelector('.pcard'), busy = false;
         if (!card) return;
         var msg = function (t) { if (window.mess) mess(t); else alert(t); };
         var val = function (c) { return card.querySelector(c).value; };
         document.addEventListener('click', function (e) {
            var b = e.target.closest('.pcard .cat_pick .cp_i'); if (!b) return;
            var box = b.closest('.cat_pick'); card = b.closest('.pcard');
            box.querySelectorAll('.cp_i').forEach(function (x) { x.classList.toggle('k_br_act', x === b); });
            card.querySelector('.pc_catalog').value = b.dataset.id;
         });
         document.addEventListener('input', function (e) { if (e.target.closest('.pcard .pc_price, .pcard .pc_opt, .pcard .pc_bp_in')) e.target.value = e.target.value.replace(/\D+/g, ''); });
         document.addEventListener('click', function (e) {
            var sb = e.target.closest('.pcard .pc_save'); if (!sb) return;
            card = sb.closest('.pcard');
            if (busy) return;
            if (!nameEd.text(val('.pc_name_kz')) && !nameEd.text(val('.pc_name_ru'))) { msg(<?=json_encode(t::w('Enter name', 'Атауын жазыңыз'), JSON_UNESCAPED_UNICODE)?>); return; }
            var fd = new FormData();
            fd.append('card', 1);
            fd.append('id', card.dataset.id);
            fd.append('name_kz', val('.pc_name_kz'));
            fd.append('name_ru', val('.pc_name_ru'));
            fd.append('catalog', val('.pc_catalog'));
            fd.append('price', val('.pc_price'));
            if (card.querySelector('.pc_opt')) fd.append('opt_price', val('.pc_opt'));
            card.querySelectorAll('.pc_bp_in').forEach(function (x) { fd.append('bp[' + x.dataset.b + ']', x.value) });
            if (card.querySelector('.pc_desc')) fd.append('description', val('.pc_desc'));
            if (card.querySelector('.pc_unit')) fd.append('unit', val('.pc_unit'));
            if (card.querySelector('.pc_article')) fd.append('article', val('.pc_article'));
            busy = true;
            fetch('/products/item/get.php?pr_upd', { method: 'POST', body: fd, credentials: 'same-origin' })
               .then(function (r) { return r.text(); })
               .then(function (t) {
                  busy = false;
                  if (t.trim() == 'yes') { msg(<?=json_encode(t::w('Saved', 'Сақталды'), JSON_UNESCAPED_UNICODE)?>); ajx('.it_page'); }
                  else msg(<?=json_encode(t::w('Error, try again', 'Қате, қайта көріңіз'), JSON_UNESCAPED_UNICODE)?>);
               })
               .catch(function () { busy = false; msg(<?=json_encode(t::w('Error, try again', 'Қате, қайта көріңіз'), JSON_UNESCAPED_UNICODE)?>); });
         });
      })();
   </script>


   <!-- upd item -->
	<div class="pop_bl pop_bl2 pitem_upd_block">
      <div class="pop_bl_a pitem_upd_back"></div>
      <div class="pop_bl_c">
         <div class="head_c">
            <h4>Обновить вид товара</h4>
            <div class="btn btn_dd pitem_upd_back"><i class="fal fa-times"></i></div>
         </div>
         <div class="pop_bl_cl lazy_c"></div>
      </div>
   </div>

	<!-- upd item quantity -->
	<div class="pop_bl pop_bl2 pitem_updq_block">
      <div class="pop_bl_a pitem_updq_back"></div>
      <div class="pop_bl_c">
         <div class="head_c">
            <h4>Корректировка количество</h4>
            <div class="btn btn_dd pitem_updq_back"><i class="fal fa-times"></i></div>
         </div>
         <div class="pop_bl_cl lazy_c"></div>
      </div>
   </div>

   <!-- view_add_pop -->
   <div class="pop_bl pop_bl2 view_add_block">
      <div class="pop_bl_a view_add_back"></div>
      <div class="pop_bl_c">
         <div class="head_c">
            <h4>Добавить вид товара</h4>
            <div class="btn btn_dd view_add_back"><i class="fal fa-times"></i></div>
         </div>
         <div class="pop_bl_cl">
            <div class="form_c">
               <div class="form_im form_sel">
                  <div class="form_span">Склады:</div>
                  <i class="fal fa-warehouse-alt form_icon"></i>
                  <div class="form_im_txt sel_clc views_warehouses" data-val="">Выберите склад</div>
                  <i class="fal fa-caret-down form_icon_sel"></i>
                  <div class="form_im_sel sel_clc_i">
                     <? $warehouses = mysqli_num_rows(db::query("SHOW TABLES LIKE 'product_warehouses'")) ? db::query("select * from product_warehouses") : false; ?>
                     <? while ($warehouses && $warehouses_d = mysqli_fetch_assoc($warehouses)): // product_warehouses кестесі жоқ базада бос ?>
                        <div class="form_im_seli" data-val="<?=$warehouses_d['id']?>"><?=$warehouses_d['name']?></div>
                     <? endwhile ?>
                  </div>
               </div>
               <div class="form_im">
                  <div class="form_span">Количество:</div>
                  <i class="fal fa-hashtag form_icon"></i>
                  <input type="tel" class="form_im_txt fr_number views_quantity" placeholder="0" data-lenght="1">
               </div>
               <div class="form_im">
                  <div class="form_span">Комментарий:</div>
                  <i class="fal fa-text form_icon"></i>
                  <input type="text" class="form_im_txt views_comment" placeholder="" data-lenght="1">
               </div>
            </div>
            <div class="form_c">
					<div class="form_im">
						<div class="btn view_add" data-product-id="<?=$product_id?>" data-item-id=""><span>Добавить</span></div>
					</div>
				</div>
         </div>
      </div>
   </div>


   <!-- imgs b -->
   <div class="pop_bl pop_bl2 imgs_add_block">
      <div class="pop_bl_a imgs_add_back"></div>
      <div class="pop_bl_c">
         <div class="head_c">
            <h4>Добавить фото товара</h4>
            <div class="btn btn_dd imgs_add_back"><i class="fal fa-times"></i></div>
         </div>
         <div class="pop_bl_cl lazy_c">
            <div class="form_c">
               <div class="form_head">Добавить изображение товара:</div>
               <div class="uacc_ic">
                  <div class="upl_logo upl_logo2">
                     <input type="file" class="item_file2 file" multiple accept=".png, .jpeg, .jpg" data-id="<?=$product_id?>" data-item-id="">
                     <div class="upl_logo_c item_ava_clc2">Добавить фото</div>
                  </div>
                  <div class="upl_lv lazy_c"></div>
               </div>
            </div>
         </div>
      </div>
   </div>
