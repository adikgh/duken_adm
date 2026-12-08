<? include "../config/core.php";

	//
	if (!$user_id) { header('location: /'); exit(); }


	// Точка бойынша бөлек мәзір (company.branch_menu): ?br=id — сол точка, ?br=-1 — точкасы жоқтар, 0 — барлығы
	require_once __DIR__.'/../config/pbranch.php';
	$pbon = pbr::load($company);
	$pf = pbr::pick($user_id, true); // әдепкі — бірінші точка, таңдалғаны есте қалады (Каталог бетімен ортақ)
	$pf_p = $pf > 0 ? " and branch_id = '$pf'" : ($pf < 0 ? " and branch_id is null" : '');
	$pf_k = $pf > 0 ? " and (branch_id is null or branch_id = '$pf')" : '';
	$pb_null = $pbon ? (int)mysqli_fetch_row(db::query("select count(*) from product where company_id = '$company' and arh = 0 and branch_id is null"))[0] : 0;

	// тағамдар каталог бойынша топталады, каталогтар өз ретімен (number)
	$catalogs = [];
	$cq = db::query("select * from product_catalog where company_id = '$company' and (arh is null or arh = 0)$pf_k order by ".pbr::cat_order());
	while ($c = mysqli_fetch_assoc($cq)) { $c['items'] = []; $catalogs[$c['id']] = $c; }
	$cat_list = $catalogs; // попаптағы каталог тізімі үшін
	$no_catalog = ['id' => 0, 'name_kz' => 'Каталогсыз', 'name_ru' => 'Каталогсыз', 'color' => '#b3bac7', 'items' => []];
	$product = db::query("select * from product where company_id = '$company' and arh = 0$pf_p order by COALESCE(NULLIF(TRIM(name_kz), ''), name_ru) asc, id asc");
	$page_result = mysqli_num_rows($product);
	while ($pr_d = mysqli_fetch_assoc($product)) {
		if ($pr_d['catalog_id'] && isset($catalogs[$pr_d['catalog_id']])) $catalogs[$pr_d['catalog_id']]['items'][] = $pr_d;
		else $no_catalog['items'][] = $pr_d;
	}
	if ($no_catalog['items']) $catalogs[0] = $no_catalog;
	// архивтегі тағамдар бөлек «Архив» санатында (жалпы тізімде көрінбейді)
	$arh_items = [];
	$aq = db::query("select * from product where company_id = '$company' and arh = 1$pf_p order by COALESCE(NULLIF(TRIM(name_kz), ''), name_ru) asc, id asc");
	while ($aq && $x = mysqli_fetch_assoc($aq)) $arh_items[] = $x;
	// артикул мен штрихкод (004_barcode.sql): іздеу үшін әр тағамның кодтары
	require_once __DIR__.'/../config/barcode.php';
	$bc_map = [];
	if (bc::ok()) foreach (stk::all("select product_id, barcode from product_barcode where company_id = ? order by id", [(int)$company]) as $x) $bc_map[(int)$x['product_id']][] = $x['barcode'];
	// QR мәзірдегі «Ұсыныс» (★): тағам өзі не бүкіл санаты белгіленеді
	$rec_on = fun::has_col('product', 'recommend') && fun::has_col('product_catalog', 'recommend');
	$rec_n = 0; $rec_k = 0;
	foreach ($catalogs as $cat) { if (!$cat['id']) continue; if (!empty($cat['recommend'])) $rec_k++; foreach ($cat['items'] as $x) if (!empty($x['recommend'])) $rec_n++; }
	$coll = class_exists('Collator') ? new Collator('kk_KZ') : null;
	foreach ($catalogs as &$cat) usort($cat['items'], function ($a, $b) use ($coll) {
		$x = mb_strtolower(fun::name_text($a['name_kz'] ?: $a['name_ru'])); $y = mb_strtolower(fun::name_text($b['name_kz'] ?: $b['name_ru']));
		return $coll ? $coll->compare($x, $y) : strcmp($x, $y);
	});
	unset($cat);


	// site setting
	$menu_name = 'products';
	$pod_menu_name = 'main';
	$page_name = 'Тағамдар';
	$page_key = 'Dishes';
	$css = ['products/main', 'products/catalog', 'products/photo'];
	$js = ['products/main', 'name_ed', 'products/photo'];
?>
<? include "../block/header.php"; ?>

	<div class="bl_c pr_page" data-ajx-nav=".pr_page">

		<? if (!$page_result): // тағам болса, «Тағам қосу» сүзгі блогының ішінде тұрады ?>
		<div class="ucours_t">
			<div class="ucours_tl">
				<div class="ucours_tm">
					<div class="btn btn_cl product_add_pop">
						<i class="fal fa-plus"></i>
						<span><?=t::w('Add dish', 'Тағам қосу')?></span>
					</div>
				</div>
			</div>
		</div>
		<? endif ?>

		<? include "aheader.php"; ?>

		<? if ($page_result): ?>

			<div class="ctg_c">
				<div class="pr_tools">
					<!-- 1-қатар: іздеу | Тағам қосу -->
					<div class="pr_tr pr_tr_top">
						<div class="form_im pr_srch">
							<input type="text" placeholder="<?=t::w('Search dish', 'Тағам атауымен іздеу')?>" class="form_txt pr_search" title="<?=htmlspecialchars(t::w('Search by name, article or barcode', 'Атауы, артикулы не штрихкоды бойынша'))?>">
							<i class="fal fa-search form_icon"></i>
						</div>
						<button type="button" class="pr_ai_b pr_addon_b" title="<?=htmlspecialchars(t::w('Drink addon hint', 'Атаудағы «+ кола», «+ сок», «+ компот» бөлігін БАС ӘРІППЕН қызыл етеді (базада бір рет)'))?>"><i class="fal fa-tint"></i> <span><?=t::w('Highlight drinks', 'Сусынды ерекшелеу')?></span></button>
						<div class="btn btn_cl product_add_pop pr_add_b"><i class="fal fa-plus"></i><span><?=t::w('Add dish', 'Тағам қосу')?></span></div>
					</div>
					<? if ($pbon): ?>
					<div class="pr_tr">
						<span class="pr_lbl"><?=t::w('Branch', 'Точка')?>:</span>
						<div class="pr_seg">
							<? foreach (pbr::$list as $bid => $bn): ?><a class="pr_seg_b<?=($pf == $bid ? ' pr_seg_on' : '')?>" href="?br=<?=$bid?>"><i class="fal fa-store"></i> <?=htmlspecialchars($bn)?></a><? endforeach ?>
							<a class="pr_seg_b<?=(!$pf ? ' pr_seg_on' : '')?>" href="?br=0"><?=t::w('All branches', 'Барлық точка')?></a>
							<? if ($pb_null): ?><a class="pr_seg_b pr_seg_red<?=($pf < 0 ? ' pr_seg_on' : '')?>" href="?br=-1"><?=t::w('No branch', 'Точкасыз')?> <small><?=$pb_null?></small></a><? endif ?>
						</div>
						<? if ($pb_null): ?>
						<span class="pr_bind">
							<select class="form_txt pr_bind_sel"><? foreach (pbr::$list as $bid => $bn): ?><option value="<?=$bid?>"><?=htmlspecialchars($bn)?></option><? endforeach ?></select>
							<button type="button" class="pr_ai_b pr_bind_b" data-n="<?=$pb_null?>"><i class="fal fa-link"></i> <?=sprintf(t::w('Assign all %d to the branch', 'Барлығын (%d) точкаға бекіту'), $pb_null)?></button>
						</span>
						<? endif ?>
					<!-- 3-қатар: каталог + архив -->
					<div class="pr_tr">
						<span class="pr_lbl"><?=t::w('Catalog', 'Каталог')?>:</span>
						<div class="k_br pr_cat_chips">
							<a class="k_br_i k_br_act" href="#" data-cat=""><span><?=t::w('All', 'Барлығы')?></span></a>
							<? foreach ($catalogs as $cat): if (!$cat['items']) continue; ?>
								<a class="k_br_i" href="#cat=<?=$cat['id']?>" data-cat="<?=$cat['id']?>"><span><?=htmlspecialchars($cat['name_'.$lang] ?: $cat['name_ru'])?></span><small class="pr_cat_cnt"><?=count($cat['items'])?></small></a>
							<? endforeach ?>
						</div>
						<a class="k_br_i pr_arh_chip" href="#cat=arh" data-cat="arh"><i class="fal fa-archive"></i> <span><?=t::w('pl Archive', 'Архив')?></span><small class="pr_cat_cnt"><?=count($arh_items)?></small></a>
					</div>
					</div>
					<? endif ?>
					<? if ($rec_on): ?>
						<div class="pr_tr pr_rec_info">
							<i class="fas fa-star"></i>
							<span><?=str_replace(['{n}', '{k}'], ['<b class="pr_rec_cn">'.$rec_n.'</b>', '<b class="pr_rec_ck">'.$rec_k.'</b>'], htmlspecialchars(t::w('pl QR info', 'QR мәзірде тек ★ белгіленген тағамдар көрінеді (тағамның өзі не бүкіл санаты): қазір {n} тағам, {k} санат. Олар «Тағы қосасыз ба?» ұсынысына да шығады (12-ге дейін). Ештеңе белгіленбесе, мәзірде барлық тағам көрінеді. Каталогсыз тағам QR мәзірге шықпайды.')))?></span>
						</div>
					<? endif ?>
				</div>

				<? $number = 0; $gh_last = false; foreach ($catalogs as $cat): if (!$cat['items']) continue; $clr = $cat['color'] ?: '#b3bac7'; ?>
					<? // «Барлық точка» көрінісінде санаттар точка бойынша топталады, әр топтың тақырыбы
						if ($pbon && $pf == 0 && $cat['id'] && $gh_last !== ($gh = $cat['branch_id'] === null ? 'all' : (int)$cat['branch_id'])): $gh_last = $gh; ?>
						<div class="pr_bgh" data-bgh="<?=htmlspecialchars((string)$gh)?>"><i class="fal fa-store"></i> <?=htmlspecialchars($gh === 'all' ? t::w('All branches', 'Барлық точка') : pbr::name($gh))?></div>
					<? endif ?>
					<div class="pr_grp" data-cat="<?=$cat['id']?>">
						<span class="pr_grp_clr" style="background:<?=htmlspecialchars($clr)?>"></span>
						<span class="pr_grp_name"><?=htmlspecialchars($cat['name_'.$lang] ?: $cat['name_ru'])?></span>
						<span class="pr_grp_cnt"><?=count($cat['items'])?></span>
						<? if ($pbon && $cat['id']): ?><span class="pr_brb<?=($cat['branch_id'] === null ? ' pr_brb_all' : '')?>"><?=htmlspecialchars(pbr::name($cat['branch_id']))?></span><button type="button" class="pr_brc" data-cat="<?=$cat['id']?>" title="<?=htmlspecialchars(t::w('Copy the category with its dishes to another branch', 'Санатты тағамдарымен басқа точкаға көшіру'))?>"><i class="fal fa-share-square"></i><span><?=t::w('To branch', 'Точкаға көшіру')?></span></button><? endif ?>
						<? if ($rec_on && $cat['id']): ?><button type="button" class="pr_rec pr_rec_k<?=(!empty($cat['recommend']) ? ' pr_rec_on' : '')?>" data-id="<?=$cat['id']?>" title="Бүкіл санатты QR мәзірде көрсету"><i class="fa<?=(!empty($cat['recommend']) ? 's' : 'l')?> fa-star"></i><span>QR мәзірде</span></button><? endif ?>
					</div>
					<div class="ctg_list">
						<? foreach ($cat['items'] as $pr_d): $number++; ?>
							<div class="ctg_i pr_row<?=(!empty($cat['recommend']) ? ' pr_row_rk' : '')?>" data-id="<?=$pr_d['id']?>" data-cat="<?=$cat['id']?>"
								data-name="<?=htmlspecialchars(mb_strtolower(fun::name_text($pr_d['name_kz']).' '.fun::name_text($pr_d['name_ru']).' '.(string)@$pr_d['article'].' '.implode(' ', (array)@$bc_map[(int)$pr_d['id']])))?>"
								data-bc="<?=htmlspecialchars('|'.mb_strtolower(implode('|', (array)@$bc_map[(int)$pr_d['id']])).'|')?>"
								data-name-kz="<?=htmlspecialchars(fun::name_save($pr_d['name_kz']))?>"
								data-name-ru="<?=htmlspecialchars(fun::name_save($pr_d['name_ru']))?>"
								data-catalog="<?=(int)$pr_d['catalog_id']?>"<?=(!empty($pr_d['img']) || trim((string)@$pr_d['description']) !== '' ? ' data-pic="1"' : '')?>
								data-price="<?=(int)$pr_d['price']?>" data-br="<?=(int)@$pr_d['branch_id']?>"
								data-desc="<?=htmlspecialchars((string)@$pr_d['description'])?>">
								<div class="ctg_num"><?=$number?></div>
								<div class="ctg_clr pph<?=(!empty($pr_d['img']) ? ' pph_on' : '')?>" data-id="<?=$pr_d['id']?>" title="<?=t::w('Click to add photo', 'Басып фото қосыңыз')?>" style="background:<?=htmlspecialchars($clr)?>"><? if (!empty($pr_d['img'])): ?><img class="pph_img" src="<?=(preg_match('~^https?://~', $pr_d['img']) ? htmlspecialchars($pr_d['img']) : '/assets/uploads/products/'.rawurlencode($pr_d['img']))?>" alt="" loading="lazy" onerror="this.parentNode.classList.remove('pph_on');this.remove()"><? endif ?><i class="fal fa-camera pph_def"></i><span class="pph_ic"><i class="fal fa-camera"></i></span></div>
								<a class="ctg_name" href="item/?id=<?=$pr_d['id']?>">
									<div class="ctg_name_kz pr_nm_kz"><?=fun::name_html($pr_d['name_kz'] ?: $pr_d['name_ru'])?></div>
									<div class="ctg_name_ru pr_nm_ru"><?=($pr_d['name_ru'] && fun::name_text($pr_d['name_ru']) != fun::name_text($pr_d['name_kz']) ? fun::name_html($pr_d['name_ru']) : '')?></div>
										<? if (trim((string)@$pr_d['article']) !== ''): ?><div class="ctg_art"><?=t::w('Article', 'Артикул')?>: <?=htmlspecialchars($pr_d['article'])?></div><? endif ?>
									<? if ($pbon && $pf <= 0): ?><span class="pr_brb<?=($pr_d['branch_id'] === null ? ' pr_brb_none' : '')?>"><?=htmlspecialchars($pr_d['branch_id'] === null ? t::w('No branch', 'Точкасыз') : pbr::name($pr_d['branch_id']))?></span><? endif ?>
								</a>
								<div class="ctg_cnt pr_pr"><?=((int)$pr_d['price'] ? number_format((int)$pr_d['price'], 0, '', ' ').' тг' : '<m>'.t::w('No price', 'Бағасы жоқ').'</m>')?></div>
								<div class="ctg_btns">
									<? if ($rec_on && $cat['id']): ?><div class="ctg_b pr_rec pr_rec_p<?=(!empty($pr_d['recommend']) ? ' pr_rec_on' : '')?>" data-id="<?=$pr_d['id']?>" title="QR мәзірде көрсету (★)"><i class="fa<?=(!empty($pr_d['recommend']) ? 's' : 'l')?> fa-star"></i></div><? endif ?>
									<? if ($pbon): ?><div class="ctg_b pr_brc" data-id="<?=$pr_d['id']?>" title="<?=htmlspecialchars(t::w('Copy to another branch', 'Басқа точкаға көшіру'))?>"><i class="fal fa-share-square"></i></div><? endif ?>
									<div class="ctg_b product2_add_pop" data-id="<?=$pr_d['id']?>" title="<?=t::w('Make copy', 'Көшірме жасау')?>"><i class="fal fa-clone"></i></div>
									<div class="ctg_b pr_edit" title="<?=t::w('Edit', 'Өзгерту')?>"><i class="fal fa-pen"></i></div>
									<div class="ctg_b ctg_b_red pr_btn_delete" data-id="<?=$pr_d['id']?>" title="<?=t::w('Send to archive', 'Архивке жіберу')?>"><i class="fal fa-archive"></i></div>
								</div>
							</div>
						<? endforeach ?>
					</div>
				<? endforeach ?>
				<? if (!$arh_items): ?><div class="pr_row pr_row_arh pr_arh_empty" data-cat="arh" data-name="" style="display:none"><div class="ds_nr" style="width:100%"><i class="fal fa-archive"></i><p><?=t::w('pl Archive empty', 'Архив бос. Тағамның 🗄 кнопкасын басса, ол осында түседі.')?></p></div></div><? endif ?>
				<? if ($arh_items): ?>
					<div class="pr_grp pr_grp_arh" data-cat="arh">
						<span class="pr_grp_clr" style="background:#9aa1ab"></span>
						<span class="pr_grp_name"><?=t::w('pl Archive', 'Архив')?></span>
						<span class="pr_grp_cnt"><?=count($arh_items)?></span>
						<span class="pr_arh_note"><?=t::w('pl Archive note', 'Бұл тағамдар кассада, мәзірде сатылмайды. Қайтару үшін «Архивтен шығару» басыңыз.')?></span>
					</div>
					<div class="ctg_list">
						<? $an = 0; foreach ($arh_items as $pr_d): $an++; ?>
							<div class="ctg_i pr_row pr_row_arh" data-id="<?=$pr_d['id']?>" data-cat="arh" data-name="<?=htmlspecialchars(mb_strtolower(fun::name_text($pr_d['name_kz']).' '.fun::name_text($pr_d['name_ru'])))?>">
								<div class="ctg_num"><?=$an?></div>
								<div class="ctg_clr" style="background:#c3c8d0"><? if (!empty($pr_d['img'])): ?><img class="pph_img" src="<?=(preg_match('~^https?://~', $pr_d['img']) ? htmlspecialchars($pr_d['img']) : '/assets/uploads/products/'.rawurlencode($pr_d['img']))?>" alt="" loading="lazy" onerror="this.remove()"><? endif ?></div>
								<a class="ctg_name" href="item/?id=<?=$pr_d['id']?>">
									<div class="ctg_name_kz"><?=fun::name_html($pr_d['name_kz'] ?: $pr_d['name_ru'])?></div>
									<div class="ctg_name_ru"><?=($pr_d['name_ru'] && fun::name_text($pr_d['name_ru']) != fun::name_text($pr_d['name_kz']) ? fun::name_html($pr_d['name_ru']) : '')?></div>
								</a>
								<div class="ctg_cnt pr_pr"><?=((int)$pr_d['price'] ? number_format((int)$pr_d['price'], 0, '', ' ').' тг' : '—')?></div>
								<div class="ctg_btns">
									<div class="ctg_b pr_unarh" data-id="<?=$pr_d['id']?>" title="Архивтен шығарып, қайта сатуға қою"><i class="fal fa-box-open"></i><span><?=t::w('pl Unarchive', 'Архивтен шығару')?></span></div>
								</div>
							</div>
						<? endforeach ?>
					</div>
				<? endif ?>
				<div class="ds_nr pr_none" style="display:none"><i class="fal fa-search"></i><p><?=t::w('Nothing found', 'Ештеңе табылмады')?></p></div>
			</div>

		<? else: ?> <div class="ds_nr"><i class="fal fa-ghost"></i><p><?=t::w('No dishes yet', 'Тағам әлі жоқ')?></p></div> <? endif ?>

	</div>

	<!-- тағамды өзгерту (каталог попапының стилімен) -->
	<div class="pop_bl pop_bl2 pre_block">
		<div class="pop_bl_a pre_back"></div>
		<div class="pop_bl_c">
			<div class="head_c">
				<h4><?=t::w('Edit dish', 'Тағамды өзгерту')?></h4>
				<div class="btn btn_dd pre_back"><i class="fal fa-times"></i></div>
			</div>
			<div class="pop_bl_cl">
				<div class="form_c">
					<div class="form_im">
						<div class="form_span"><?=t::w('Name (kazakh)', 'Атауы (қазақша)')?>:</div>
						<div class="nm_ed">
							<div class="nm_tb"><button type="button" class="nm_red"><?=t::w('Bold red', 'Қалың қызыл')?></button><button type="button" class="nm_clr"><?=t::w('Clear', 'Тазалау')?></button></div>
							<div class="nm_ce" contenteditable="true"></div>
							<input type="hidden" class="pre_kz" value="">
						</div>
					</div>
					<div class="form_im">
						<div class="form_span"><?=t::w('Name (russian)', 'Атауы (орысша)')?>:</div>
						<div class="nm_ed">
							<div class="nm_tb"><button type="button" class="nm_red"><?=t::w('Bold red', 'Қалың қызыл')?></button><button type="button" class="nm_clr"><?=t::w('Clear', 'Тазалау')?></button></div>
							<div class="nm_ce" contenteditable="true" data-ph="<?=t::w('If empty, kazakh name is used', 'Бос қалса, қазақшасы жазылады')?>"></div>
							<input type="hidden" class="pre_ru" value="">
						</div>
					</div>
					<div class="form_im">
						<div class="form_span"><?=t::w('Catalog', 'Каталог')?>:</div>
						<input type="hidden" class="pre_cat" value="0">
						<div class="cat_pick">
							<button type="button" class="k_br_i cp_i" data-id="0"><span class="cp_sq" style="background:#b3bac7"></span><span><?=t::w('No catalog', 'Каталогсыз')?></span></button>
							<? foreach ($cat_list as $c): ?>
								<button type="button" class="k_br_i cp_i" data-id="<?=$c['id']?>"><span class="cp_sq" style="background:<?=htmlspecialchars($c['color'] ?: '#b3bac7')?>"></span><span><?=htmlspecialchars($c['name_'.$lang] ?: $c['name_ru'])?></span></button>
							<? endforeach ?>
						</div>
					</div>
					<? if ($pbon): ?>
					<div class="form_im">
						<div class="form_span"><?=t::w('Branch', 'Точка')?>:</div>
						<select class="form_txt pre_br"><? foreach (pbr::$list as $bid => $bn): ?><option value="<?=$bid?>"><?=htmlspecialchars($bn)?></option><? endforeach ?></select>
					</div>
					<? endif ?>
					<div class="form_im">
						<div class="form_span"><?=t::w('Price', 'Бағасы')?>, тг:</div>
						<input type="text" class="form_txt pre_price" inputmode="numeric" placeholder="0">
						<i class="fal fa-tenge form_icon"></i>
					</div>
					<div class="form_im">
						<div class="form_span"><?=t::w('Description', 'Сипаттамасы')?>:</div>
						<textarea class="form_txt pre_desc" rows="5" maxlength="1000" placeholder="<?=t::w('Description hint', 'Мысалы: тауық еті, сыр, помидор, соус. Кассада тағамды ұзақ басқанда көрінеді.')?>"></textarea>
					</div>
				</div>
				<div class="form_c">
					<div class="form_im">
						<div class="btn pre_save"><i class="far fa-check"></i><span><?=t::w('Save', 'Сақтау')?></span></div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<? if ($pbon): ?>
	<!-- басқа точкаға көшіру -->
	<div class="pop_bl pop_bl2 pbc_block">
		<div class="pop_bl_a pbc_back"></div>
		<div class="pop_bl_c">
			<div class="head_c">
				<h4 class="pbc_h"><?=t::w('Copy to another branch', 'Басқа точкаға көшіру')?></h4>
				<div class="btn btn_dd pbc_back"><i class="fal fa-times"></i></div>
			</div>
			<div class="pop_bl_cl">
				<div class="form_c">
					<div class="form_im">
						<div class="form_span"><?=t::w('Which branch', 'Қай точкаға')?>:</div>
						<select class="form_txt pbc_sel"><? foreach (pbr::$list as $bid => $bn): ?><option value="<?=$bid?>"><?=htmlspecialchars($bn)?></option><? endforeach ?></select>
					</div>
					<p class="cl_small"><?=t::w('A copy is made with the price and photo. Change the price of the copy for that branch.', 'Бағасы және фотосымен көшірме жасалады. Көшірменің бағасын сол точкаға қарай өзгертіңіз.')?></p>
				</div>
				<div class="form_c"><div class="form_im"><div class="btn pbc_go"><i class="far fa-check"></i><span><?=t::w('Copy', 'Көшіру')?></span></div></div></div>
			</div>
		</div>
	</div>
	<? endif ?>

<? include "../block/footer.php"; ?>

	<? include "pop_add.php"; ?>

	<style>
		.pr_brb{ display: inline-block; margin-top: 2px; padding: 1px 8px; border-radius: 20px; font-size: 11px; font-weight: 600; background: #eef4ff; color: #2f5bd3; white-space: nowrap; }
		.pr_brb_all{ background: #eefaf4; color: #08794b; } .pr_brb_none{ background: #fdecec; color: #c0392b; }
		.pr_grp .pr_brb{ margin: 0 0 0 8px; }
		.pr_bgh{ display: flex; align-items: center; gap: 8px; margin: 22px 0 0; padding: 10px 16px; border-radius: 10px; background: #eef4ff; color: #2f5bd3; font-size: 15px; font-weight: 700; }
		.pr_grp .pr_brc{ margin-left: 8px; height: 30px; padding: 0 10px; border: 0; border-radius: 8px; background: #f1f3f5; color: #5d6470; font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
		a.pr_seg_b{ text-decoration: none; }
		.pr_bind{ display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap; }
		.pr_bind_sel{ height: 40px; width: auto; min-width: 140px; padding: 0 10px; }
		.pr_tools{ background: #fff; border-radius: 16px; box-shadow: var(--bp-shadow, 0 6px 20px rgba(0,0,0,.07)); padding: 14px 16px; margin-bottom: 14px; display: flex; flex-direction: column; gap: 12px; }
		.pr_tr{ display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
		.pr_add_b{ margin-left: auto; height: 48px; display: inline-flex; align-items: center; gap: 8px; padding: 0 18px; border-radius: 12px; background: var(--bp-green, #0EA768) !important; color: #fff !important; font-weight:600; cursor: pointer; box-shadow: none; }
		.pr_add_b:hover{ background: var(--bp-green-h, #0c8f59) !important; }
		@media (max-width: 768px){ .pr_add_b{ margin-left: 0; width: 100%; justify-content: center; } }
		.pr_srch{ flex: 1 1 320px; max-width: 460px; margin: 0; }
		.pr_seg{ display: inline-flex; gap: 4px; padding: 4px; background: var(--bp-pill, #f5f5f5); border-radius: 12px; }
		.pr_seg_b{ height: 40px; padding: 0 14px; border: 0; border-radius: 9px; background: transparent; font: inherit; font-size: 14px; font-weight: 600; color: #5d6470; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
		.pr_seg_b small{ font-size: 12px; opacity: .6; }
		.pr_seg_on{ background: #fff; color: var(--bp-green, #0EA768); box-shadow: 0 1px 3px rgba(0,0,0,.08); }
		.pr_seg_red.pr_seg_on{ color: #dc2626; }
		.pr_lbl{ font-size: 13px; font-weight: 600; color: var(--bp-muted, #767c78); }
		.pr_cat_chips{ margin: 0; }
		.pr_legend{ display: flex; flex-wrap: wrap; gap: 6px 18px; font-size: 13px; color: var(--bp-muted, #767c78); padding-top: 10px; border-top: 1px solid var(--bp-line, #e7e7e7); }
		.pr_legend > span{ display: inline-flex; align-items: center; gap: 6px; }
		.pr_legend i{ color: var(--bp-blue, #0c8f59); }
		.pr_rec_info{ flex-wrap: nowrap; align-items: flex-start; gap: 8px; font-size: 13px; color: #5d6470; line-height: 1.45; padding: 8px 12px; background: #fff8e1; border-radius: 10px; }
		.pr_rec_info > i{ color: #f5a700; margin-top: 3px; }
		.pr_rec{ cursor: pointer; }
		.pr_seg_b[hidden]{ display: none; }
		.pr_arh_chip i{ font-size: 13px; opacity: .7; }
		.pr_arh_note{ margin-left: 12px; font-size: 13px; color: var(--bp-muted, #767c78); }
		.pr_row_arh{ opacity: .85; } .pr_row_arh .ctg_name{ color: #5d6470; }
		.pr_row_arh .ctg_clr{ position: relative; overflow: hidden; width: 44px; height: 44px; border-radius: 10px; flex-shrink: 0; } .pr_row_arh .ctg_clr .pph_img{ position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; border-radius: inherit; }
		.ctg_btns .pr_unarh{ width: auto; padding: 0 12px; gap: 6px; display: inline-flex; align-items: center; font-size: 13px; font-weight:600; color: var(--bp-green, #0EA768); background: #eefaf4; cursor: pointer; }
		.ctg_btns .pr_unarh i{ color: var(--bp-green, #0EA768); }
		@media (max-width: 700px){ .ctg_btns .pr_unarh span{ display: none; } .ctg_btns .pr_unarh{ width: 40px; padding: 0; justify-content: center; } .pr_arh_note{ display: block; margin: 4px 0 0; } }
		.pr_kt_busy{ opacity: .4 !important; pointer-events: none; }
		a.pr_ai_b{ text-decoration: none; display: inline-flex; align-items: center; }
		.pr_ai_b{ height: 38px; padding: 0 12px; border: 0; border-radius: 9px; background: #fff; color: #4a32b8; font: inherit; font-size: 13px; font-weight:600; cursor: pointer; white-space: nowrap; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
		.pr_ai_b:hover{ background: #ece6ff; } .pr_ai_b[disabled]{ opacity: .6; cursor: wait; } .pr_ai_b[hidden]{ display: none; }
		.pr_addon_b{ color: #B90000; border: 1px solid #f1d4d4; } .pr_addon_b:hover{ background: #fdeeee; }
		.pr_arh_chip{ margin-left: auto; height: 40px; padding: 0 12px; border: 1px solid var(--bp-line, #e6e9ef); border-radius: 10px; background: #fff; display: inline-flex; align-items: center; gap: 6px; }
		.pr_arh_chip.k_br_act{ background: #eef0f3; border-color: #cfd4db; }
		@media (max-width: 900px){ .pr_arh_chip{ margin-left: 0; } }
		.pr_rec_p i, .pr_rec_k i{ color: #e0a100; }
		.pr_rec_p.pr_rec_on{ background: #fff3c4; }
		.pr_rec_p.pr_rec_on i, .pr_rec_k.pr_rec_on i{ color: #f5a700; }
		.pr_row_rk .pr_rec_p:not(.pr_rec_on) i{ color: #f5c95c; }
		.pr_rec_k{ margin-left: 10px; height: 30px; padding: 0 10px; border: 1px solid var(--bp-line, #e6e9ef); border-radius: 8px; background: #fff; font: inherit; font-size: 12px; font-weight: 600; color: #5d6470; display: inline-flex; align-items: center; gap: 6px; vertical-align: middle; }
		.pr_rec_k.pr_rec_on{ background: #fff8e1; border-color: #f5d27a; color: #8a6400; }
		.pr_rec_busy{ opacity: .5; pointer-events: none; }
		.pr_cat_cnt{ font-size: 12px; font-weight: 600; opacity: .55; }
		.pr_grp{ margin-top: 16px; }
		.ctg_c .ctg_list{ margin-top: 8px; }
		.pr_row .ctg_name{ color: inherit; }
		.pr_row .ctg_cnt{ color: #1b1f27; font-weight: 600; }
		.pr_row .ctg_cnt m{ color: #dc2626; font-weight: 500; }
		.pre_save{ background: var(--bp-green, #0EA768) !important; }
		.pre_save:hover{ background: var(--bp-green-h, #0c8f59) !important; }
		.cat_pick{ display: flex; flex-wrap: wrap; gap: 6px; padding-top: 6px; }
		.cat_pick .cp_i{ height: 40px; padding: 0 12px; border: 1px solid var(--bp-line, #e6e9ef); background: #fff; font: inherit; font-size: 14px; cursor: pointer; }
		.cat_pick .cp_i.k_br_act{ border-color: transparent; }
		.cp_sq{ width: 14px; height: 14px; border-radius: 4px; flex-shrink: 0; }
		@media (max-width: 768px){
			.pr_srch{ flex: 1 1 100%; max-width: none; }
			.pr_seg{ width: 100%; } .pr_seg_b{ flex: 1; justify-content: center; padding: 0 8px; }
			.pr_lbl{ display: none; }
			.pr_cat_chips{ flex-wrap: nowrap; overflow-x: auto; -webkit-overflow-scrolling: touch; max-width: 100%; }
			.pr_cat_chips .k_br_i{ flex: 0 0 auto; white-space: nowrap; }
		}
		@media (max-width: 700px){
			.pr_row .ctg_cnt{ display: block; font-size: 13px; }
			.pr_row .product2_add_pop{ display: none; }
		}
	</style>
	<script>
		(function () {
			var T = <?=json_encode([
				'name' => t::w('Enter name', 'Атауын жазыңыз'),
				'saved' => t::w('Saved', 'Сақталды'),
				'err' => t::w('Error, try again', 'Қате, қайта көріңіз'),
				'ad_none' => t::w('Drink addon none', '«+ сусын» бөлігі бар, әлі белгіленбеген тағам жоқ'),
				'ad_ask' => t::w('Drink addon ask', '%n тағамның атауындағы «+ сусын» бөлігі БАС ӘРІППЕН қызыл болады. Мысалы: %ex. Ескі атаулар сақталады. Бастау керек пе?'),
				'ad_ok' => t::w('Drink addon done', 'Дайын: %n тағам белгіленді'),
				'ad_go' => t::w('Start', 'Бастау'),
			], JSON_UNESCAPED_UNICODE)?>;
			var msg = function (t) { if (window.mess) mess(t); else alert(t); };

			// каталог чиптері + іздеу (қайта жүктемей)
			var chips, inp, q0 = '';
			function grab() { chips = document.querySelectorAll('.pr_cat_chips .k_br_i, .pr_arh_chip'); inp = document.querySelector('.pr_search'); }
			grab();
			var cur = (location.hash.match(/cat=(\d+|arh)/) || [])[1] || '';
			if (cur && !document.querySelector('.pr_cat_chips [data-cat="' + cur + '"], .pr_arh_chip[data-cat="' + cur + '"]')) cur = '';
			function apply() {
				var q = inp ? inp.value.trim().toLowerCase() : '', shown = {}, any = false, exact = false;
					// дәл штрихкод сәйкес келсе — тек сол тағам (сканер); әйтпесе атауы / артикул / штрихкодтың бір бөлігі бойынша
					if (q) document.querySelectorAll('.pr_row[data-bc]').forEach(function (r) { if ((r.dataset.bc || '').indexOf('|' + q + '|') > -1) exact = true; });
				chips.forEach(function (c) { c.classList.toggle('k_br_act', c.dataset.cat === cur); });
				document.querySelectorAll('.pr_row').forEach(function (r) {
					var ok = (cur ? r.dataset.cat === cur : r.dataset.cat !== 'arh') && (!q || (exact ? (r.dataset.bc || '').indexOf('|' + q + '|') > -1 : r.dataset.name.indexOf(q) > -1));
					r.style.display = ok ? '' : 'none';
					if (ok) { shown[r.dataset.cat] = 1; any = true; }
				});
				document.querySelectorAll('.pr_grp[data-cat]').forEach(function (g) { g.style.display = shown[g.dataset.cat] ? '' : 'none'; });
				// точка тақырыбы: астындағы санаттың бірі көрінсе ғана
				document.querySelectorAll('.pr_bgh').forEach(function (h) {
					var v = false, n = h.nextElementSibling;
					for (; n && !n.classList.contains('pr_bgh'); n = n.nextElementSibling) if (n.classList.contains('pr_grp') && n.style.display !== 'none' && n.dataset.cat !== 'arh') { v = true; break; }
					h.style.display = v ? '' : 'none';
				});
				var none = document.querySelector('.pr_none'); if (none) none.style.display = any ? 'none' : '';
			}
			// оқиғалар document-те: тізім AJAX-пен жаңарса да жұмыс істейді
			document.addEventListener('click', function (e) {
				var c = e.target.closest('.pr_cat_chips .k_br_i, .pr_arh_chip'); if (!c) return;
				e.preventDefault();
				cur = c.dataset.cat;
				history.replaceState(null, '', cur ? '#cat=' + cur : location.pathname + location.search);
				apply();
			});
			document.addEventListener('input', function (e) { if (e.target.closest('.pr_search')) { q0 = e.target.value; apply(); } });
			// тізім AJAX-пен жаңарғанда (fun.js ajx): іздеу, каталог орнында қалады
			$(document).on('ajx:done', function () {
				grab(); if (inp) inp.value = q0;
				if (cur && !document.querySelector('.pr_cat_chips [data-cat="' + cur + '"], .pr_arh_chip[data-cat="' + cur + '"]')) cur = '';
				if (chips.length) apply();
			});
			if (chips.length) apply();

			// ★ Ұсыныс: тағам (products/get.php?rec) не бүкіл санат (catalog/get.php?rec), бет жаңармайды
			function recCnt() {
				var n = document.querySelector('.pr_rec_cn'), k = document.querySelector('.pr_rec_ck');
				if (n) n.textContent = document.querySelectorAll('.pr_rec_p.pr_rec_on').length;
				if (k) k.textContent = document.querySelectorAll('button.pr_rec_k.pr_rec_on').length;
			}
			function recSet(b, on) { b.classList.toggle('pr_rec_on', on); var i = b.querySelector('i'); i.className = (on ? 'fas' : 'fal') + ' fa-star'; }
			document.addEventListener('click', function (e) {
				var b = e.target.closest('.pr_rec'); if (!b || b.classList.contains('pr_rec_busy')) return;
				e.preventDefault(); e.stopPropagation();
				var cat = b.classList.contains('pr_rec_k'), on = !b.classList.contains('pr_rec_on');
				var fd = new FormData(); fd.append('id', b.dataset.id); if (on) fd.append('on', 1);
				b.classList.add('pr_rec_busy');
				fetch(cat ? '/products/catalog/get.php?rec' : '/products/get.php?rec', { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function (r) { return r.text(); })
					.then(function (t) {
						b.classList.remove('pr_rec_busy');
						if (t.trim() != 'yes') { msg(T.err); return; }
						recSet(b, on);
						if (cat) document.querySelectorAll('.pr_row[data-cat="' + b.dataset.id + '"]').forEach(function (r) { r.classList.toggle('pr_row_rk', on); });
						recCnt();
					})
					.catch(function () { b.classList.remove('pr_rec_busy'); msg(T.err); });
			});

			// архивтен шығару (products/get.php?product_restore), тізім бет жаңартпай жаңарады
			document.addEventListener('click', function (e) {
				var b = e.target.closest('.pr_unarh'); if (!b || b.classList.contains('pr_kt_busy')) return;
				e.preventDefault();
				var fd = new FormData(); fd.append('id', b.dataset.id);
				b.classList.add('pr_kt_busy');
				fetch('/products/get.php?product_restore', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) {
					b.classList.remove('pr_kt_busy');
					if (t.trim() != 'yes') { msg(T.err); return; }
					msg(<?=json_encode(t::w('pl Unarchived', 'Архивтен шығарылды'), JSON_UNESCAPED_UNICODE)?>); ajx('.pr_page');
				}).catch(function () { b.classList.remove('pr_kt_busy'); msg(T.err); });
			});

			// «+ кола / сок…» бөлігін бас әріппен қызыл ету (products/get.php?addon_hl): алдымен санап сұрайды, сосын бір сұраумен
			document.addEventListener('click', function (e) {
				var b = e.target.closest('.pr_addon_b'); if (!b || b.disabled) return;
				var go = function (dry) { var fd = new FormData(); if (dry) fd.append('dry', 1); b.disabled = true; return fetch('/products/get.php?addon_hl', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).finally(function () { b.disabled = false; }); };
				go(1).then(function (d) {
					if (!d.ok) { msg(T.err); return; }
					if (!d.n) { msg(T.ad_none); return; }
					ask(T.ad_ask.replace('%n', d.n).replace('%ex', d.ex.join(', ')), function () {
						go(0).then(function (x) { if (!x.ok) { msg(T.err); return; } msg(T.ad_ok.replace('%n', x.n)); ajx('.pr_page'); }).catch(function () { msg(T.err); });
					}, { ok: T.ad_go });
				}).catch(function () { msg(T.err); });
			});

			// каталог таңдағыш (чиптер, мәні жасырын input-та)
			function pick(box, id) {
				var b = box.querySelector('.cp_i[data-id="' + id + '"]') || box.querySelector('.cp_i[data-id="0"]');
				box.querySelectorAll('.cp_i').forEach(function (x) { x.classList.toggle('k_br_act', x === b); });
				box.previousElementSibling.value = b.dataset.id;
			}
			document.querySelectorAll('.cat_pick').forEach(function (box) {
				box.addEventListener('click', function (e) { var b = e.target.closest('.cp_i'); if (b) pick(box, b.dataset.id); });
			});

			// ✎ → попап бірден ашылады
			var pop = document.querySelector('.pre_block'), row = null, busy = false;
			var f = function (c) { return pop.querySelector(c); };
			document.addEventListener('click', function (e) {
					var b = e.target.closest('.pr_edit'); if (!b) return;
					row = b.closest('.pr_row');
					nameEd.set(f('.pre_kz').parentNode, row.dataset.nameKz);
					nameEd.set(f('.pre_ru').parentNode, row.dataset.nameRu);
					pick(pop.querySelector('.cat_pick'), row.dataset.catalog);
					f('.pre_price').value = row.dataset.price;
					f('.pre_desc').value = row.dataset.desc || '';
					if (f('.pre_br')) f('.pre_br').value = row.dataset.br && row.dataset.br !== '0' ? row.dataset.br : '<?=($pf > 0 ? $pf : (int)key(pbr::$list))?>';
					pop.classList.add('pop_bl_act');
					f('.pre_kz').parentNode.querySelector('.nm_ce').focus();
			});
			pop.querySelectorAll('.pre_back').forEach(function (b) { b.addEventListener('click', function () { pop.classList.remove('pop_bl_act'); }); });
			f('.pre_price').addEventListener('input', function () { this.value = this.value.replace(/\D+/g, ''); });
			f('.pre_save').addEventListener('click', function () {
				if (busy || !row) return;
				if (!nameEd.text(f('.pre_kz').value) && !nameEd.text(f('.pre_ru').value)) { msg(T.name); return; }
				var fd = new FormData();
				fd.append('card', 1);
				fd.append('id', row.dataset.id);
				fd.append('name_kz', f('.pre_kz').value);
				fd.append('name_ru', f('.pre_ru').value);
				fd.append('catalog', f('.pre_cat').value);
				fd.append('price', f('.pre_price').value);
				fd.append('description', f('.pre_desc').value);
				if (f('.pre_br')) fd.append('branch', f('.pre_br').value);
				var brMoved = f('.pre_br') && f('.pre_br').value != row.dataset.br;
				busy = true;
				fetch('/products/item/get.php?pr_upd', { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function (r) { return r.text(); })
					.then(function (t) {
						busy = false;
						if (t.trim() != 'yes') { msg(T.err); return; }
						msg(T.saved);
						pop.classList.remove('pop_bl_act');
						// каталог ауысса, топтау өзгереді — тізімді бет жаңартпай қайта аламыз
						if (f('.pre_cat').value != row.dataset.catalog || brMoved) { ajx('.pr_page'); return; }
						var kz = nameEd.clean(f('.pre_kz').value), ru = nameEd.clean(f('.pre_ru').value);
						if (!nameEd.text(kz)) kz = ru; if (!nameEd.text(ru)) ru = kz;
						var p = parseInt(f('.pre_price').value || '0', 10);
						row.dataset.nameKz = kz; row.dataset.nameRu = ru; row.dataset.price = p;
						row.dataset.desc = f('.pre_desc').value.replace(/<[^>]*>/g, '').trim();
						row.dataset.name = (nameEd.text(kz) + ' ' + nameEd.text(ru)).toLowerCase();
						row.querySelector('.pr_nm_kz').innerHTML = kz; // clean() тек рұқсат етілген тегтерді қалдырады
						row.querySelector('.pr_nm_ru').innerHTML = nameEd.text(ru) != nameEd.text(kz) ? ru : '';
						row.querySelector('.pr_pr').textContent = p ? p.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' тг' : '—';
					})
					.catch(function () { busy = false; msg(T.err); });
			});

			// Басқа точкаға көшіру (тағам не бүкіл санат) және точкасыздарды бекіту
			var pbc = document.querySelector('.pbc_block'), pbcData = null;
			if (pbc) {
				document.addEventListener('click', function (e) {
					var b = e.target.closest('.pr_brc'); if (!b) return;
					e.preventDefault();
					pbcData = b.dataset.cat ? { cat: b.dataset.cat } : { id: b.dataset.id };
					pbc.classList.add('pop_bl_act');
				});
				pbc.querySelectorAll('.pbc_back').forEach(function (b) { b.addEventListener('click', function () { pbc.classList.remove('pop_bl_act'); }); });
				pbc.querySelector('.pbc_go').addEventListener('click', function () {
					if (busy || !pbcData) return;
					var fd = new FormData(); fd.append('br', pbc.querySelector('.pbc_sel').value);
					if (pbcData.cat) fd.append('cat', pbcData.cat); else fd.append('id', pbcData.id);
					busy = true;
					fetch('/products/get.php?br_copy', { method: 'POST', body: fd, credentials: 'same-origin' })
						.then(function (r) { return r.text(); })
						.then(function (t) { busy = false; if (t.trim() != 'yes') { msg(T.err); return; } msg(T.saved); pbc.classList.remove('pop_bl_act'); ajx('.pr_page'); })
						.catch(function () { busy = false; msg(T.err); });
				});
			}
			document.addEventListener('click', function (e) {
				var b = e.target.closest('.pr_bind_b'); if (!b || busy) return;
				var s = document.querySelector('.pr_bind_sel');
				if (!confirm(<?=json_encode(t::w('Assign all dishes without a branch to «%s»?', 'Точкасы жоқ барлық тағамды «%s» точкасына бекітеміз бе?'), JSON_UNESCAPED_UNICODE)?>.replace('%s', s.options[s.selectedIndex].text))) return;
				var fd = new FormData(); fd.append('br', s.value); busy = true;
				fetch('/products/get.php?br_bind', { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function (r) { return r.text(); })
					.then(function (t) { busy = false; if (t.trim() != 'yes') { msg(T.err); return; } msg(T.saved); location.href = '?br=' + s.value; })
					.catch(function () { busy = false; msg(T.err); });
			});
		})();
	</script>
