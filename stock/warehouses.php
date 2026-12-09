<? include "lib.php";

	// Складтар: точкаға байлау, әдепкі (касса осыдан сатады), архив
	if (!stk::warehouses($cmp, true)) stk::wh_default($cmp, (int)@$user_right['branch_id']);
	$whs = stk::all("select w.*, b.name br_name, (select ifnull(sum(qty), 0) from stock_balance s where s.warehouse_id = w.id and s.qty > 0) qty,
			(select count(*) from stock_balance s where s.warehouse_id = w.id and s.qty <> 0) items
		from stock_warehouse w left join company_branch b on b.id = w.branch_id where w.company_id = ? order by w.archive, w.is_default desc, w.name", [$cmp]);
	$brs = stk::all("select id, name from company_branch where company_id = ? order by number is null, number, id", [$cmp]);

	$menu_name = 'stock';
	$page_name = t::w('k:Складтар', 'Складтар');
	$css = ['stock'];
	$js = ['stock'];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page stk_page" data-csrf="<?=stk::h($stk_csrf)?>">

	<? stk_tabs('wh'); ?>

	<div class="wb_box stk_wh_form" data-id="0">
		<div class="wb_box_h"><div class="stk_wh_form_h"><?=t::h('k:Жаңа склад', 'Жаңа склад')?></div></div>
		<div class="wb_grid">
			<label class="wb_fld wb_fld_2"><span class="wb_lbl"><?=t::h('k:Аты', 'Аты')?></span><input type="text" class="wb_inp stk_wh_name" maxlength="120" placeholder="<?=t::h('k:Мысалы: Негізгі склад, Дүкен сөресі', 'Мысалы: Негізгі склад, Дүкен сөресі')?>"></label>
			<label class="wb_fld"><span class="wb_lbl"><?=t::h('k:Точка', 'Точка')?></span>
				<select class="wb_inp stk_wh_br"><option value="0"><?=t::h('k:Ортақ', 'Ортақ')?></option><? foreach ($brs as $b): ?><option value="<?=$b['id']?>"><?=stk::h($b['name'])?></option><? endforeach ?></select>
			</label>
			<label class="wb_fld"><span class="wb_lbl"><?=t::h('k:Касса осыдан сатады', 'Касса осыдан сатады')?></span>
				<select class="wb_inp stk_wh_def"><option value="0"><?=t::h('k:Жоқ', 'Жоқ')?></option><option value="1"><?=t::h('k:Иә (точканың әдепкі складі)', 'Иә (точканың әдепкі складі)')?></option></select>
			</label>
		</div>
		<div class="wb_actions">
			<div class="wb_btn wb_btn_green stk_wh_save"><i class="fal fa-check"></i> <?=t::h('k:Сақтау', 'Сақтау')?></div>
			<div class="wb_btn wb_btn_light stk_wh_cancel dsp_n"><?=t::h('k:Болдырмау', 'Болдырмау')?></div>
		</div>
	</div>

	<div class="wb_box wb_table">
		<div class="wb_tr wb_th">
			<div class="wb_td wb_td_name"><?=t::h('k:Склад', 'Склад')?></div>
			<div class="wb_td"><?=t::h('k:Точка', 'Точка')?></div>
			<div class="wb_td"><?=t::h('k:Тауар түрі', 'Тауар түрі')?></div>
			<div class="wb_td"><?=t::h('k:Барлық саны', 'Барлық саны')?></div>
			<div class="wb_td wb_td_act"></div>
		</div>
		<? foreach ($whs as $w): ?>
			<div class="wb_tr <?=($w['archive'] ? 'wb_tr_mut' : '')?>" data-id="<?=$w['id']?>" data-name="<?=stk::h($w['name'])?>" data-br="<?=(int)$w['branch_id']?>" data-def="<?=(int)$w['is_default']?>">
				<div class="wb_td wb_td_name"><div class="wb_name"><?=stk::h($w['name'])?></div><div class="wb_small"><?=($w['is_default'] ? t::w('k:Касса осыдан сатады', 'Касса осыдан сатады') : '').($w['archive'] ? t::w('k: Архивте', ' Архивте') : '')?></div></div>
				<div class="wb_td" data-h="<?=t::h('k:Точка', 'Точка')?>"><?=stk::h($w['br_name'] ?: t::w('k:Ортақ', 'Ортақ'))?></div>
				<div class="wb_td" data-h="<?=t::h('k:Тауар түрі', 'Тауар түрі')?>"><?=(int)$w['items']?></div>
				<div class="wb_td" data-h="<?=t::h('k:Барлық саны', 'Барлық саны')?>"><?=stk::qty($w['qty'])?></div>
				<div class="wb_td wb_td_act">
					<a class="wb_ic" title="<?=t::h('k:Қалдықтар', 'Қалдықтар')?>" href="/stock/?wh=<?=$w['id']?>"><i class="fal fa-boxes-alt"></i></a>
					<div class="wb_ic stk_wh_edit" title="<?=t::h('k:Өзгерту', 'Өзгерту')?>"><i class="fal fa-pen"></i></div>
					<div class="wb_ic stk_wh_arch" data-v="<?=($w['archive'] ? 0 : 1)?>" title="<?=($w['archive'] ? t::w('k:Архивтен қайтару', 'Архивтен қайтару') : t::w('k:Архивке', 'Архивке'))?>"><i class="fal <?=($w['archive'] ? 'fa-box-open' : 'fa-archive')?>"></i></div>
				</div>
			</div>
		<? endforeach ?>
	</div>

</div>

<? include "../block/footer.php"; ?>
