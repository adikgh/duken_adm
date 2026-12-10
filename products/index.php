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
	$page_name = 'Тауарлар';
	$css = ['stock', 'products/photo', 'products/list'];
	$js = ['products/photo', 'products/list', 'products/label_pop'];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page pl_page" data-csrf="<?=pl::h($pl_csrf)?>" data-opt="<?=($pl_opt ? 1 : 0)?>">

	<? include "aheader.php"; ?>

	<div class="wb_bar">
		<div class="wb_range">
			<input class="wb_inp wb_search pr_search pl_q" type="search" value="<?=pl::h($q)?>" placeholder="Атауы, артикул не штрихкод" autocomplete="off" aria-label="Іздеу">
			<select class="wb_inp pl_cat_f" aria-label="Санат">
				<option value="">Барлық санат</option>
				<? foreach ($cats as $c): ?><option value="<?=(int)$c['id']?>" <?=($cat === (string)$c['id'] ? 'selected' : '')?>><?=pl::h($c['name_kz'] ?: $c['name_ru'])?></option><? endforeach ?>
				<option value="0" <?=($cat === '0' ? 'selected' : '')?>>Санатсыз</option>
			</select>
		</div>
		<div class="wb_range">
			<a class="wb_btn wb_btn_light" href="/products/import.php"><i class="fal fa-file-import"></i> Импорт</a>
			<button type="button" class="wb_btn wb_btn_light pl_gen_all" title="Сатылымдағы штрихкоды жоқ барлық тауарға ішкі EAN-13"><i class="fal fa-barcode"></i> Штрихкоды жоқтарға жасау</button>
			<a class="wb_btn wb_btn_light" href="/products/labels.php" title="Баға жапсырмасы (этикетка) мен ценник басу"><i class="fal fa-tags"></i> Жапсырма басу</a>
			<a class="wb_btn wb_btn_light pl_exp" href="/products/export.php" download><i class="fal fa-file-export"></i> Экспорт</a>
			<button type="button" class="wb_btn wb_btn_green pl_add"><i class="fal fa-plus"></i> Тауар қосу</button>
		</div>
	</div>

	<div class="wb_bar">
		<div class="wb_tabs pl_tabs">
			<a class="wb_tab<?=(!$arh ? ' wb_tab_act' : '')?>" href="?arh=0" data-arh="0">Сатылымда <span class="pl_tc"><?=$n_act?></span></a>
			<a class="wb_tab<?=($arh ? ' wb_tab_act' : '')?>" href="?arh=1" data-arh="1"><i class="fal fa-archive"></i> Архив <span class="pl_tc"><?=$n_arh?></span></a>
		</div>
		<span class="wb_small pl_tot"><?=$tot?> тауар</span>
	</div>

	<div class="wb_box wb_table pl_tbl">
		<div class="wb_tr wb_th">
			<label class="wb_td pl_ck"><input type="checkbox" class="pl_all" aria-label="Барлығын таңдау"></label>
			<div class="wb_td pl_img"></div>
			<div class="wb_td wb_td_name">Атауы</div>
			<div class="wb_td pl_cat">Санат</div>
			<div class="wb_td pl_unit">Өлшем</div>
			<div class="wb_td pl_num">Сатып алу</div>
			<div class="wb_td pl_num">Сату</div>
			<? if ($pl_opt): ?><div class="wb_td pl_num">Көтерме</div><? endif ?>
			<div class="wb_td pl_num">Қалдық</div>
			<div class="wb_td pl_bc">Штрихкод</div>
			<div class="wb_td pl_act"></div>
		</div>
		<div class="pl_rows"><? foreach ($rows as $r) echo pl::row_html($r, $pl_opt); ?></div>
		<div class="wb_empty pl_none"<?=($rows ? ' hidden' : '')?>><i class="fal fa-search"></i><div><?=($n_act + $n_arh ? 'Ештеңе табылмады' : 'Тауар әлі жоқ. «Тауар қосу» не «Импорт» басыңыз.')?></div></div>
		<div class="pl_more_w"<?=(count($rows) < $tot ? '' : ' hidden')?>><button type="button" class="wb_btn wb_btn_light pl_more" data-next="<?=count($rows)?>">Тағы көрсету</button></div>
	</div>

	<!-- топтап өзгерту жолағы: жол таңдалғанда шығады -->
	<div class="pl_bulk" hidden>
		<b class="pl_bn">0</b> <span>таңдалды</span>
		<button type="button" class="wb_btn wb_btn_light pl_bop" data-op="cat"><i class="fal fa-folder"></i> Санат</button>
		<button type="button" class="wb_btn wb_btn_light pl_bop" data-op="price"><i class="fal fa-tags"></i> Баға</button>
		<button type="button" class="wb_btn wb_btn_light pl_lbl"><i class="fal fa-tags"></i> Ценник / жапсырма</button>
		<button type="button" class="wb_btn wb_btn_light pl_gen" title="Штрихкоды жоқ таңдалған тауарларға ішкі EAN-13"><i class="fal fa-barcode"></i> Штрихкоды жоқтарға жасау</button>
		<button type="button" class="wb_btn wb_btn_red pl_bop" data-op="arh"><i class="fal fa-archive"></i> Архивке</button>
		<button type="button" class="wb_ic pl_bx" title="Таңдауды алып тастау"><i class="fal fa-times"></i></button>
	</div>
</div>

<!-- жылдам форма: қосу / өзгерту -->
<div class="pop_bl pop_bl2 pl_pop">
	<div class="pop_bl_a pl_close"></div>
	<div class="pop_bl_c">
		<div class="head_c">
			<h4 class="pl_pop_h">Тауар қосу</h4>
			<div class="btn btn_dd pl_close"><i class="fal fa-times"></i></div>
		</div>
		<div class="pop_bl_cl">
			<div class="pf">
				<input type="hidden" class="pf_id" value="0">
				<label class="wb_fld"><span class="wb_lbl">Атауы *</span><input type="text" class="wb_inp pf_name" maxlength="250" autocomplete="off" data-f="name"></label>
				<div class="pf_2">
					<label class="wb_fld"><span class="wb_lbl">Санат</span>
						<select class="wb_inp pf_cat" data-f="cat">
							<option value="0">Санатсыз</option>
							<? foreach ($cats as $c): ?><option value="<?=(int)$c['id']?>"><?=pl::h($c['name_kz'] ?: $c['name_ru'])?></option><? endforeach ?>
							<option value="new">+ Жаңа санат</option>
						</select>
						<input type="text" class="wb_inp pf_cat_new" maxlength="120" placeholder="Жаңа санаттың аты" data-f="cat_new" hidden>
					</label>
					<div class="wb_fld"><span class="wb_lbl">Өлшем</span>
						<div class="pf_seg pf_seg_w" role="radiogroup">
							<? foreach (un::LIST as $uc => $ur): ?><label title="<?=pl::h($ur[1])?>"><input type="radio" name="pf_unit" class="pf_unit" value="<?=($uc === '' ? 'pc' : $uc)?>"<?=($uc === '' ? ' checked' : '')?>><span><?=pl::h($ur[0])?></span></label><? endforeach ?>
						</div>
					</div>
				</div>
				<div class="pf_<?=($pl_opt ? 3 : 2)?>">
					<label class="wb_fld"><span class="wb_lbl">Сатып алу бағасы, ₸</span><input type="text" class="wb_inp pf_cost" inputmode="decimal" placeholder="0" data-f="cost"></label>
					<label class="wb_fld"><span class="wb_lbl">Сату бағасы, ₸</span><input type="text" class="wb_inp pf_price" inputmode="decimal" placeholder="0" data-f="price"></label>
					<? if ($pl_opt): ?><label class="wb_fld"><span class="wb_lbl">Көтерме баға, ₸</span><input type="text" class="wb_inp pf_opt" inputmode="decimal" placeholder="Міндетті емес" data-f="opt"></label><? endif ?>
				</div>
				<? if ($pl_bp): // 037: әр точкаға бөлек баға, бос болса — сату бағасы ?>
				<div class="pf_<?=min(3, count($pl_bp))?>">
					<? foreach ($pl_bp as $bid => $bn): ?><label class="wb_fld"><span class="wb_lbl"><?=pl::h($bn)?>, ₸</span><input type="text" class="wb_inp pf_bp" inputmode="decimal" placeholder="Сату бағасы" data-b="<?=$bid?>"></label><? endforeach ?>
				</div>
				<? endif ?>
				<div class="pf_2">
					<label class="wb_fld"><span class="wb_lbl">Артикул</span><input type="text" class="wb_inp pf_art" maxlength="64" autocomplete="off" placeholder="Міндетті емес" data-f="article"></label>
					<label class="wb_fld"><span class="wb_lbl">Ең аз қалдық</span><input type="text" class="wb_inp pf_min" inputmode="decimal" placeholder="0 — ескертусіз" data-f="min"></label>
				</div>
				<? if (bc::has_plu()): // салмақты тауардың таразыдағы коды ?>
				<label class="wb_fld pf_plu_w" hidden><span class="wb_lbl">PLU (таразыдағы код)</span><input type="text" class="wb_inp pf_plu" inputmode="numeric" maxlength="6" autocomplete="off" placeholder="Мысалы 12 — таразы жапсырмасы үшін" data-f="plu"></label>
				<? endif ?>
				<div class="wb_fld"><span class="wb_lbl">Штрихкодтар</span>
					<div class="pf_bcs"></div>
					<div class="pf_bcadd">
						<input type="text" class="wb_inp pf_bc_in" maxlength="64" autocomplete="off" placeholder="Сканерлеңіз не жазып, Enter" data-f="bc">
						<button type="button" class="wb_btn wb_btn_light pf_bc_add"><i class="fal fa-plus"></i> Қосу</button>
						<button type="button" class="wb_btn wb_btn_light pf_bc_gen"><i class="fal fa-barcode"></i> Штрихкод жасау</button>
					</div>
					<div class="wb_small pf_bc_err" hidden></div>
				</div>
				<div class="wb_fld"><span class="wb_lbl">Фото (міндетті емес)</span>
					<div class="pf_img">
						<span class="pf_img_v"></span>
						<label class="wb_btn wb_btn_light"><i class="fal fa-camera"></i> <span>Таңдау</span><input type="file" class="pf_file" accept="image/jpeg,image/png,image/webp" hidden></label>
					</div>
				</div>
				<div class="pf_err wb_c_red" hidden></div>
				<div class="wb_actions">
					<button type="button" class="wb_btn wb_btn_green pf_save"><i class="far fa-check"></i> Сақтау</button>
					<button type="button" class="wb_btn wb_btn_light pf_save pf_more_b" data-more="1">Сақтап, тағы қосу</button>
					<a class="wb_small pf_card" href="#" hidden>Толық карточка</a>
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
			<h4 class="pl_bpop_h">Топтап өзгерту</h4>
			<div class="btn btn_dd pl_bclose"><i class="fal fa-times"></i></div>
		</div>
		<div class="pop_bl_cl">
			<div class="pf">
				<div class="wb_small pl_bpop_n"></div>
				<div class="pl_b_cat">
					<label class="wb_fld"><span class="wb_lbl">Жаңа санат</span>
						<select class="wb_inp pb_cat">
							<option value="0">Санатсыз</option>
							<? foreach ($cats as $c): ?><option value="<?=(int)$c['id']?>"><?=pl::h($c['name_kz'] ?: $c['name_ru'])?></option><? endforeach ?>
							<option value="new">+ Жаңа санат</option>
						</select>
						<input type="text" class="wb_inp pb_cat_new" maxlength="120" placeholder="Жаңа санаттың аты" hidden>
					</label>
				</div>
				<div class="pl_b_price">
					<label class="wb_fld"><span class="wb_lbl">Қай баға</span>
						<select class="wb_inp pb_field">
							<option value="price">Сату бағасы</option>
							<option value="cost">Сатып алу бағасы</option>
							<? if ($pl_opt): ?><option value="opt">Көтерме баға</option><? endif ?>
						</select>
					</label>
					<div class="wb_fld"><span class="wb_lbl">Қалай</span>
						<div class="pf_seg pf_seg3" role="radiogroup">
							<label><input type="radio" name="pb_op" class="pb_op" value="set" checked><span>Орнату</span></label>
							<label><input type="radio" name="pb_op" class="pb_op" value="pct"><span>± %</span></label>
							<label><input type="radio" name="pb_op" class="pb_op" value="amt"><span>± ₸</span></label>
						</div>
					</div>
					<label class="wb_fld"><span class="wb_lbl pb_v_l">Жаңа баға, ₸</span><input type="text" class="wb_inp pb_v" inputmode="decimal" placeholder="0" autocomplete="off"></label>
					<div class="wb_small pb_hint">Мысалы: 10 — 10% қымбаттау, −5 — 5% арзандату</div>
				</div>
				<div class="pf_err wb_c_red pb_err" hidden></div>
				<div class="wb_actions"><button type="button" class="wb_btn wb_btn_green pb_go"><i class="far fa-check"></i> Қолдану</button></div>
			</div>
		</div>
	</div>
</div>

<? include "../block/footer.php"; ?>
