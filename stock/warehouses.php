<? include "lib.php";

	// Складтар: точкаға байлау, әдепкі (касса осыдан сатады), архив
	if (!stk::warehouses($cmp, true)) stk::wh_default($cmp, (int)@$user_right['branch_id']);
	$whs = stk::all("select w.*, b.name br_name, (select ifnull(sum(qty), 0) from stock_balance s where s.warehouse_id = w.id and s.qty > 0) qty,
			(select count(*) from stock_balance s where s.warehouse_id = w.id and s.qty <> 0) items
		from stock_warehouse w left join company_branch b on b.id = w.branch_id where w.company_id = ? order by w.archive, w.is_default desc, w.name", [$cmp]);
	$brs = stk::all("select id, name from company_branch where company_id = ? order by number is null, number, id", [$cmp]);
	// 037: точка өз складын таңдайды (company_branch.warehouse_id). Бетте әр складтан қай точкалар сататыны көрінеді
	$bw = (bool)stk::row("SHOW COLUMNS FROM company_branch LIKE 'warehouse_id'");
	$sells = []; // склад => [точка аттары]
	if ($bw) foreach ($brs as $b) $sells[stk::wh_default($cmp, $b['id'])][] = $b['name'];

	$menu_name = 'stock';
	$page_name = 'Складтар';
	$css = ['stock'];
	$js = ['stock'];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page stk_page" data-csrf="<?=stk::h($stk_csrf)?>">

	<? stk_tabs('wh'); ?>

	<div class="wb_box stk_wh_form" data-id="0">
		<div class="wb_box_h"><div class="stk_wh_form_h">Жаңа склад</div></div>
		<div class="wb_grid">
			<label class="wb_fld wb_fld_2"><span class="wb_lbl">Аты</span><input type="text" class="wb_inp stk_wh_name" maxlength="120" placeholder="Мысалы: Негізгі склад, Дүкен сөресі"></label>
			<? if ($bw): ?>
			<label class="wb_fld"><span class="wb_lbl">Негізгі склад</span>
				<select class="wb_inp stk_wh_def"><option value="0">Жоқ</option><option value="1">Иә</option></select>
			</label>
			<div class="wb_fld wb_fld_2"><span class="wb_lbl">Қай точкалар осыдан сатады</span>
				<div class="stk_wh_pts"><? foreach ($brs as $b): ?><label class="stk_wh_pt"><input type="checkbox" value="<?=$b['id']?>"> <span><?=stk::h($b['name'])?></span></label><? endforeach ?></div>
				<span class="wb_small">Белгіленбеген точка негізгі складтан сатады. Бірнеше точка бір складтан сата алады.</span>
			</div>
			<? else: ?>
			<label class="wb_fld"><span class="wb_lbl">Точка</span>
				<select class="wb_inp stk_wh_br"><option value="0">Ортақ</option><? foreach ($brs as $b): ?><option value="<?=$b['id']?>"><?=stk::h($b['name'])?></option><? endforeach ?></select>
			</label>
			<label class="wb_fld"><span class="wb_lbl">Касса осыдан сатады</span>
				<select class="wb_inp stk_wh_def"><option value="0">Жоқ</option><option value="1">Иә (точканың әдепкі складі)</option></select>
			</label>
			<? endif ?>
		</div>
		<div class="wb_actions">
			<div class="wb_btn wb_btn_green stk_wh_save"><i class="fal fa-check"></i> Сақтау</div>
			<div class="wb_btn wb_btn_light stk_wh_cancel dsp_n">Болдырмау</div>
		</div>
	</div>

	<div class="wb_box wb_table">
		<div class="wb_tr wb_th">
			<div class="wb_td wb_td_name">Склад</div>
			<div class="wb_td"><?=($bw ? 'Осыдан сатады' : 'Точка')?></div>
			<div class="wb_td">Тауар түрі</div>
			<div class="wb_td">Барлық саны</div>
			<div class="wb_td wb_td_act"></div>
		</div>
		<? foreach ($whs as $w): ?>
			<div class="wb_tr <?=($w['archive'] ? 'wb_tr_mut' : '')?>" data-id="<?=$w['id']?>" data-name="<?=stk::h($w['name'])?>" data-br="<?=(int)$w['branch_id']?>" data-def="<?=(int)$w['is_default']?>" data-pts="<?=($bw ? implode(',', array_column(stk::all("select id from company_branch where company_id = ? and warehouse_id = ?", [$cmp, $w['id']]), 'id')) : '')?>">
				<div class="wb_td wb_td_name"><div class="wb_name"><?=stk::h($w['name'])?></div><div class="wb_small"><?=($w['is_default'] ? ($bw ? 'Негізгі склад' : 'Касса осыдан сатады') : '').($w['archive'] ? ' Архивте' : '')?></div></div>
				<? if ($bw): ?>
				<div class="wb_td" data-h="Осыдан сатады"><?=(!empty($sells[$w['id']]) ? stk::h(implode(', ', $sells[$w['id']])) : '<span class="wb_small">—</span>')?></div>
				<? else: ?>
				<div class="wb_td" data-h="Точка"><?=stk::h($w['br_name'] ?: 'Ортақ')?></div>
				<? endif ?>
				<div class="wb_td" data-h="Тауар түрі"><?=(int)$w['items']?></div>
				<div class="wb_td" data-h="Барлық саны"><?=stk::qty($w['qty'])?></div>
				<div class="wb_td wb_td_act">
					<a class="wb_ic" title="Қалдықтар" href="/stock/?wh=<?=$w['id']?>"><i class="fal fa-boxes-alt"></i></a>
					<div class="wb_ic stk_wh_edit" title="Өзгерту"><i class="fal fa-pen"></i></div>
					<div class="wb_ic stk_wh_arch" data-v="<?=($w['archive'] ? 0 : 1)?>" title="<?=($w['archive'] ? 'Архивтен қайтару' : 'Архивке')?>"><i class="fal <?=($w['archive'] ? 'fa-box-open' : 'fa-archive')?>"></i></div>
				</div>
			</div>
		<? endforeach ?>
	</div>

</div>

<style>
	.stk_wh_pts{ display: flex; flex-wrap: wrap; gap: 8px; }
	.stk_wh_pt{ display: inline-flex; align-items: center; gap: 6px; padding: 9px 14px; border: 1px solid #e3e6e4; border-radius: 10px; cursor: pointer; }
	.stk_wh_pt:has(input:checked){ border-color: #18a058; background: #eef9f2; }
</style>
<? include "../block/footer.php"; ?>
