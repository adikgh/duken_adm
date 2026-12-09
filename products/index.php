<? include "plib.php";

	// Тауар базасы: іздеу (атауы / артикул / штрихкод), санат сүзгісі, бет-бетімен жүктеу, жылдам форма, топтап өзгерту.
	// Жолдар мен сұраныстар: plib.php, act.php. Импорт: import.php, экспорт: export.php
	$q = trim((string)@$_GET['q']);
	$cat = isset($_GET['cat']) && $_GET['cat'] !== '' ? (string)(int)$_GET['cat'] : '';
	$arh = (int)@$_GET['arh'] ? 1 : 0;
	$rows = pl::rows($cmp, $q, $cat, $arh);
	$tot = pl::count($cmp, $q, $cat, $arh);
	$n_act = pl::count($cmp, '', '', 0); $n_arh = pl::count($cmp, '', '', 1);
	$cats = pl::cats($cmp);

	$menu_name = 'products';
	$pod_menu_name = 'main';
	$page_name = t::w('Goods', 'Тауарлар');
	$css = ['stock', 'products/photo', 'products/list'];
	$js = ['products/photo', 'products/list', 'products/label_pop'];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page pl_page" data-csrf="<?=pl::h($pl_csrf)?>" data-opt="<?=($pl_opt ? 1 : 0)?>">

	<? include "aheader.php"; ?>

	<div class="wb_bar">
		<div class="wb_range">
			<input class="wb_inp wb_search pr_search pl_q" type="search" value="<?=pl::h($q)?>" placeholder="<?=t::h('Name, article or barcode', 'Атауы, артикул не штрихкод')?>" autocomplete="off" aria-label="<?=t::h('Search', 'Іздеу')?>">
			<select class="wb_inp pl_cat_f" aria-label="<?=t::h('Category', 'Санаты')?>">
				<option value=""><?=t::h('All categories', 'Барлық санат')?></option>
				<? foreach ($cats as $c): ?><option value="<?=(int)$c['id']?>" <?=($cat === (string)$c['id'] ? 'selected' : '')?>><?=pl::h($c['name_kz'] ?: $c['name_ru'])?></option><? endforeach ?>
				<option value="0" <?=($cat === '0' ? 'selected' : '')?>><?=t::h('No category', 'Санатсыз')?></option>
			</select>
		</div>
		<div class="wb_range">
			<a class="wb_btn wb_btn_light" href="/products/import.php"><i class="fal fa-file-import"></i> <?=t::h('Import', 'Импорт')?></a>
			<button type="button" class="wb_btn wb_btn_light pl_gen_all" title="<?=t::h('Internal EAN-13 for all on-sale products without a barcode', 'Сатылымдағы штрихкоды жоқ барлық тауарға ішкі EAN-13')?>"><i class="fal fa-barcode"></i> <?=t::h('Create for products without barcode', 'Штрихкоды жоқтарға жасау')?></button>
			<a class="wb_btn wb_btn_light" href="/products/labels.php" title="<?=t::h('Print price labels and price tags', 'Баға жапсырмасы (этикетка) мен ценник басу')?>"><i class="fal fa-tags"></i> <?=t::h('Print labels', 'Жапсырма басу')?></a>
			<a class="wb_btn wb_btn_light pl_exp" href="/products/export.php" download><i class="fal fa-file-export"></i> <?=t::h('Export', 'Экспорт')?></a>
			<button type="button" class="wb_btn wb_btn_green pl_add"><i class="fal fa-plus"></i> <?=t::h('Add product', 'Тауар қосу')?></button>
		</div>
	</div>

	<div class="wb_bar">
		<div class="wb_tabs pl_tabs">
			<a class="wb_tab<?=(!$arh ? ' wb_tab_act' : '')?>" href="?arh=0" data-arh="0"><?=t::h('On sale', 'Сатылымда')?> <span class="pl_tc"><?=$n_act?></span></a>
			<a class="wb_tab<?=($arh ? ' wb_tab_act' : '')?>" href="?arh=1" data-arh="1"><i class="fal fa-archive"></i> <?=t::h('Archive', 'Архив')?> <span class="pl_tc"><?=$n_arh?></span></a>
		</div>
		<span class="wb_small pl_tot"><?=sprintf(t::h('%d products', '%d тауар'), $tot)?></span>
	</div>

	<div class="wb_box wb_table pl_tbl">
		<div class="wb_tr wb_th">
			<label class="wb_td pl_ck"><input type="checkbox" class="pl_all" aria-label="<?=t::h('Select all', 'Барлығын таңдау')?>"></label>
			<div class="wb_td pl_img"></div>
			<div class="wb_td wb_td_name"><?=t::h('Name', 'Атауы')?></div>
			<div class="wb_td pl_cat"><?=t::h('Category', 'Санаты')?></div>
			<div class="wb_td pl_unit"><?=t::h('Unit', 'Өлшемі')?></div>
			<div class="wb_td pl_num"><?=t::h('Purchase', 'Сатып алу')?></div>
			<div class="wb_td pl_num"><?=t::h('Sale', 'Сату')?></div>
			<? if ($pl_opt): ?><div class="wb_td pl_num"><?=t::h('Wholesale', 'Көтерме')?></div><? endif ?>
			<div class="wb_td pl_num"><?=t::h('Stock left', 'Қалдық')?></div>
			<div class="wb_td pl_bc"><?=t::h('Barcode', 'Штрихкод')?></div>
			<div class="wb_td pl_act"></div>
		</div>
		<div class="pl_rows"><? foreach ($rows as $r) echo pl::row_html($r, $pl_opt); ?></div>
		<div class="wb_empty pl_none"<?=($rows ? ' hidden' : '')?>><i class="fal fa-search"></i><div><?=($n_act + $n_arh ? t::h('No results', 'Ештеңе табылмады') : t::h('No products yet. Press «Add product» or «Import».', 'Тауар әлі жоқ. «Тауар қосу» не «Импорт» басыңыз.'))?></div></div>
		<div class="pl_more_w"<?=(count($rows) < $tot ? '' : ' hidden')?>><button type="button" class="wb_btn wb_btn_light pl_more" data-next="<?=count($rows)?>"><?=t::h('Show more', 'Тағы көрсету')?></button></div>
	</div>

	<!-- топтап өзгерту жолағы: жол таңдалғанда шығады -->
	<div class="pl_bulk" hidden>
		<b class="pl_bn">0</b> <span><?=t::h('selected', 'таңдалды')?></span>
		<button type="button" class="wb_btn wb_btn_light pl_bop" data-op="cat"><i class="fal fa-folder"></i> <?=t::h('Category', 'Санаты')?></button>
		<button type="button" class="wb_btn wb_btn_light pl_bop" data-op="price"><i class="fal fa-tags"></i> <?=t::h('Price', 'Бағасы')?></button>
		<button type="button" class="wb_btn wb_btn_light pl_lbl"><i class="fal fa-tags"></i> <?=t::h('Price tag / label', 'Ценник / жапсырма')?></button>
		<button type="button" class="wb_btn wb_btn_light pl_gen" title="<?=t::h('Internal EAN-13 for selected products without a barcode', 'Штрихкоды жоқ таңдалған тауарларға ішкі EAN-13')?>"><i class="fal fa-barcode"></i> <?=t::h('Create for products without barcode', 'Штрихкоды жоқтарға жасау')?></button>
		<button type="button" class="wb_btn wb_btn_red pl_bop" data-op="arh"><i class="fal fa-archive"></i> <?=t::h('To archive', 'Архивке')?></button>
		<button type="button" class="wb_ic pl_bx" title="<?=t::h('Clear selection', 'Таңдауды алып тастау')?>"><i class="fal fa-times"></i></button>
	</div>
</div>

<!-- жылдам форма: қосу / өзгерту -->
<div class="pop_bl pop_bl2 pl_pop">
	<div class="pop_bl_a pl_close"></div>
	<div class="pop_bl_c">
		<div class="head_c">
			<h4 class="pl_pop_h"><?=t::h('Add product', 'Тауар қосу')?></h4>
			<div class="btn btn_dd pl_close"><i class="fal fa-times"></i></div>
		</div>
		<div class="pop_bl_cl">
			<div class="pf">
				<input type="hidden" class="pf_id" value="0">
				<label class="wb_fld"><span class="wb_lbl"><?=t::h('Name', 'Атауы')?> *</span><input type="text" class="wb_inp pf_name" maxlength="250" autocomplete="off" data-f="name"></label>
				<div class="pf_2">
					<label class="wb_fld"><span class="wb_lbl"><?=t::h('Category', 'Санаты')?></span>
						<select class="wb_inp pf_cat" data-f="cat">
							<option value="0"><?=t::h('No category', 'Санатсыз')?></option>
							<? foreach ($cats as $c): ?><option value="<?=(int)$c['id']?>"><?=pl::h($c['name_kz'] ?: $c['name_ru'])?></option><? endforeach ?>
							<option value="new">+ <?=t::h('New category', 'Жаңа санат')?></option>
						</select>
						<input type="text" class="wb_inp pf_cat_new" maxlength="120" placeholder="<?=t::h('New category name', 'Жаңа санаттың аты')?>" data-f="cat_new" hidden>
					</label>
					<div class="wb_fld"><span class="wb_lbl"><?=t::h('Unit', 'Өлшемі')?></span>
						<div class="pf_seg pf_seg_w" role="radiogroup">
							<? foreach (un::LIST as $uc => $ur): ?><label title="<?=pl::h($ur[1])?>"><input type="radio" name="pf_unit" class="pf_unit" value="<?=($uc === '' ? 'pc' : $uc)?>"<?=($uc === '' ? ' checked' : '')?>><span><?=pl::h($ur[0])?></span></label><? endforeach ?>
						</div>
					</div>
				</div>
				<div class="pf_<?=($pl_opt ? 3 : 2)?>">
					<label class="wb_fld"><span class="wb_lbl"><?=t::h('Purchase price, ₸', 'Сатып алу бағасы, ₸')?></span><input type="text" class="wb_inp pf_cost" inputmode="decimal" placeholder="0" data-f="cost"></label>
					<label class="wb_fld"><span class="wb_lbl"><?=t::h('Sale price, ₸', 'Сату бағасы, ₸')?></span><input type="text" class="wb_inp pf_price" inputmode="decimal" placeholder="0" data-f="price"></label>
					<? if ($pl_opt): ?><label class="wb_fld"><span class="wb_lbl"><?=t::h('Wholesale price, ₸', 'Көтерме баға, ₸')?></span><input type="text" class="wb_inp pf_opt" inputmode="decimal" placeholder="<?=t::h('Optional', 'Міндетті емес')?>" data-f="opt"></label><? endif ?>
				</div>
				<div class="pf_2">
					<label class="wb_fld"><span class="wb_lbl"><?=t::h('Article', 'Артикул')?></span><input type="text" class="wb_inp pf_art" maxlength="64" autocomplete="off" placeholder="<?=t::h('Optional', 'Міндетті емес')?>" data-f="article"></label>
					<label class="wb_fld"><span class="wb_lbl"><?=t::h('Minimum stock', 'Ең аз қалдық')?></span><input type="text" class="wb_inp pf_min" inputmode="decimal" placeholder="<?=t::h('0 — no warning', '0 — ескертусіз')?>" data-f="min"></label>
				</div>
				<? if (bc::has_plu()): // салмақты тауардың таразыдағы коды ?>
				<label class="wb_fld pf_plu_w" hidden><span class="wb_lbl"><?=t::h('PLU (scale code)', 'PLU (таразыдағы код)')?></span><input type="text" class="wb_inp pf_plu" inputmode="numeric" maxlength="6" autocomplete="off" placeholder="<?=t::h('E.g. 12 — for the scale label', 'Мысалы 12 — таразы жапсырмасы үшін')?>" data-f="plu"></label>
				<? endif ?>
				<div class="wb_fld"><span class="wb_lbl"><?=t::h('Barcodes', 'Штрихкодтар')?></span>
					<div class="pf_bcs"></div>
					<div class="pf_bcadd">
						<input type="text" class="wb_inp pf_bc_in" maxlength="64" autocomplete="off" placeholder="<?=t::h('Scan or type, then Enter', 'Сканерлеңіз не жазып, Enter')?>" data-f="bc">
						<button type="button" class="wb_btn wb_btn_light pf_bc_add"><i class="fal fa-plus"></i> <?=t::h('Add', 'Қосу')?></button>
						<button type="button" class="wb_btn wb_btn_light pf_bc_gen"><i class="fal fa-barcode"></i> <?=t::h('Generate barcode', 'Штрихкод жасау')?></button>
					</div>
					<div class="wb_small pf_bc_err" hidden></div>
				</div>
				<div class="wb_fld"><span class="wb_lbl"><?=t::h('Photo (optional)', 'Фото (міндетті емес)')?></span>
					<div class="pf_img">
						<span class="pf_img_v"></span>
						<label class="wb_btn wb_btn_light"><i class="fal fa-camera"></i> <span><?=t::h('Choose', 'Таңдау')?></span><input type="file" class="pf_file" accept="image/jpeg,image/png,image/webp" hidden></label>
					</div>
				</div>
				<div class="pf_err wb_c_red" hidden></div>
				<div class="wb_actions">
					<button type="button" class="wb_btn wb_btn_green pf_save"><i class="far fa-check"></i> <?=t::h('Save', 'Сақтау')?></button>
					<button type="button" class="wb_btn wb_btn_light pf_save pf_more_b" data-more="1"><?=t::h('Save and add another', 'Сақтап, тағы қосу')?></button>
					<a class="wb_small pf_card" href="#" hidden><?=t::h('Full card', 'Толық карточка')?></a>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- топтап өзгерту терезесі -->
<div class="pop_bl pop_bl2 pl_bpop">
	<div class="pop_bl_a pl_bclose"></div>
	<div class="pop_bl_c">
		<div class="head_c">
			<h4 class="pl_bpop_h"><?=t::h('Bulk edit', 'Топтап өзгерту')?></h4>
			<div class="btn btn_dd pl_bclose"><i class="fal fa-times"></i></div>
		</div>
		<div class="pop_bl_cl">
			<div class="pf">
				<div class="wb_small pl_bpop_n"></div>
				<div class="pl_b_cat">
					<label class="wb_fld"><span class="wb_lbl"><?=t::h('New category', 'Жаңа санат')?></span>
						<select class="wb_inp pb_cat">
							<option value="0"><?=t::h('No category', 'Санатсыз')?></option>
							<? foreach ($cats as $c): ?><option value="<?=(int)$c['id']?>"><?=pl::h($c['name_kz'] ?: $c['name_ru'])?></option><? endforeach ?>
							<option value="new">+ <?=t::h('New category', 'Жаңа санат')?></option>
						</select>
						<input type="text" class="wb_inp pb_cat_new" maxlength="120" placeholder="<?=t::h('New category name', 'Жаңа санаттың аты')?>" hidden>
					</label>
				</div>
				<div class="pl_b_price">
					<label class="wb_fld"><span class="wb_lbl"><?=t::h('Which price', 'Қай баға')?></span>
						<select class="wb_inp pb_field">
							<option value="price"><?=t::h('Sale price', 'Сату бағасы')?></option>
							<option value="cost"><?=t::h('Purchase price', 'Сатып алу бағасы')?></option>
							<? if ($pl_opt): ?><option value="opt"><?=t::h('Wholesale price', 'Көтерме баға')?></option><? endif ?>
						</select>
					</label>
					<div class="wb_fld"><span class="wb_lbl"><?=t::h('How', 'Қалай')?></span>
						<div class="pf_seg pf_seg3" role="radiogroup">
							<label><input type="radio" name="pb_op" class="pb_op" value="set" checked><span><?=t::h('Set price', 'Орнату')?></span></label>
							<label><input type="radio" name="pb_op" class="pb_op" value="pct"><span>± %</span></label>
							<label><input type="radio" name="pb_op" class="pb_op" value="amt"><span>± ₸</span></label>
						</div>
					</div>
					<label class="wb_fld"><span class="wb_lbl pb_v_l"><?=t::h('New price, ₸', 'Жаңа баға, ₸')?></span><input type="text" class="wb_inp pb_v" inputmode="decimal" placeholder="0" autocomplete="off"></label>
					<div class="wb_small pb_hint"><?=t::h('E.g.: 10 — 10% more expensive, −5 — 5% cheaper', 'Мысалы: 10 — 10% қымбаттау, −5 — 5% арзандату')?></div>
				</div>
				<div class="pf_err wb_c_red pb_err" hidden></div>
				<div class="wb_actions"><button type="button" class="wb_btn wb_btn_green pb_go"><i class="far fa-check"></i> <?=t::h('Apply', 'Қолдану')?></button></div>
			</div>
		</div>
	</div>
</div>

<? include "../block/footer.php"; ?>
