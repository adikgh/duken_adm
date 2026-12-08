<? include "lib.php";

	// Құжаттар тізімі: ?t=receive | transfer | writeoff | supplier_return | count | oprih
	$t = (string)@$_GET['t'];
	if (!isset(stk::DOCS[$t])) $t = 'receive';
	$st = @$_GET['st'] === '0' ? 0 : (@$_GET['st'] === '1' ? 1 : -1);

	$rows = stk::all("select d.*, w.name wh_name, w2.name wh2_name, s.name sup_name, u.name u_name,
			(select count(*) from stock_doc_item i where i.doc_id = d.id) items
		from stock_doc d
		left join stock_warehouse w on w.id = d.warehouse_id
		left join stock_warehouse w2 on w2.id = d.warehouse_to_id
		left join supplier s on s.id = d.supplier_id
		left join user u on u.id = d.user_id
		where d.company_id = ? and d.type = ?".($st >= 0 ? " and d.status = ".(int)$st : '')."
		order by d.id desc limit 300", [$cmp, $t]);

	$dn = stk::DOCS[$t][0];
	$menu_name = 'stock';
	$page_name = $dn;
	$css = ['waybill', 'stock'];
	$js = ['stock'];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page stk_page" data-csrf="<?=stk::h($stk_csrf)?>">

	<? stk_tabs($t); ?>

	<div class="wb_bar">
		<div class="wb_tabs">
			<a class="wb_tab <?=($st < 0 ? 'wb_tab_act' : '')?>" href="/stock/docs.php?t=<?=$t?>">Барлығы</a>
			<a class="wb_tab <?=($st === 0 ? 'wb_tab_act' : '')?>" href="/stock/docs.php?t=<?=$t?>&st=0">Жоба</a>
			<a class="wb_tab <?=($st === 1 ? 'wb_tab_act' : '')?>" href="/stock/docs.php?t=<?=$t?>&st=1">Өткізілген</a>
		</div>
		<a class="wb_btn wb_btn_green" href="/stock/doc.php?t=<?=$t?>"><i class="fal fa-plus"></i> Жаңа: <?=stk::h(mb_strtolower($dn))?></a>
	</div>

	<div class="wb_box wb_table">
		<div class="wb_tr wb_th">
			<div class="wb_td wb_td_n">№</div>
			<div class="wb_td wb_td_name">Склад</div>
			<div class="wb_td"><?=(in_array($t, ['receive', 'supplier_return']) ? 'Жеткізуші' : ($t == 'transfer' ? 'Қайда' : 'Түсініктеме'))?></div>
			<div class="wb_td">Тауар</div>
			<div class="wb_td">Сомасы</div>
			<div class="wb_td">Күні</div>
			<div class="wb_td wb_td_st">Күйі</div>
		</div>
		<? foreach ($rows as $d): ?>
			<a class="wb_tr" href="/stock/doc.php?id=<?=$d['id']?>">
				<div class="wb_td wb_td_n"><?=(int)$d['number']?></div>
				<div class="wb_td wb_td_name"><div class="wb_name"><?=stk::h($d['wh_name'])?></div><div class="wb_small"><?=stk::h($d['u_name'])?></div></div>
				<div class="wb_td" data-h="<?=($t == 'transfer' ? 'Қайда' : 'Кім / не')?>"><?=stk::h($t == 'transfer' ? $d['wh2_name'] : (in_array($t, ['receive', 'supplier_return']) ? $d['sup_name'] : trim($d['reason'].' '.$d['comment'])))?></div>
				<div class="wb_td" data-h="Тауар"><?=(int)$d['items']?></div>
				<div class="wb_td" data-h="Сомасы"><b><?=stk::sum($d['total'])?></b></div>
				<div class="wb_td" data-h="Күні"><?=stk::h(date('d.m.Y', strtotime($d['doc_date'] ?: $d['ins_dt'])))?></div>
				<div class="wb_td wb_td_st"><span class="wb_st <?=((int)$d['status'] ? 'wb_st_ok' : 'wb_st_draft')?>"><?=((int)$d['status'] ? 'Өткізілді' : 'Жоба')?></span></div>
			</a>
		<? endforeach ?>
		<? if (!$rows): ?><div class="wb_empty"><i class="fal fa-file-alt"></i><div>Құжат әлі жоқ</div></div><? endif ?>
	</div>

</div>

<? include "../block/footer.php"; ?>
