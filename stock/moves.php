<? include "lib.php";

	// Қозғалыс журналы: әр өзгеріс кім, қашан, қай құжат не тапсырыс бойынша. ?p=тауар &wh=склад &type=түрі
	$pid = (int)@$_GET['p'];
	$wh = (int)@$_GET['wh'];
	$type = isset(stk::MOVES[@$_GET['type']]) ? $_GET['type'] : '';
	$prod = $pid ? stk::row("select id, name_kz, name_ru, unit from product where id = ? and company_id = ?", [$pid, $cmp]) : null;
	if ($pid && !$prod) $pid = 0;
	if ($wh && !stk::warehouse($wh, $cmp)) $wh = 0;

	$w = "m.company_id = ?"; $p = [$cmp];
	if ($pid) { $w .= " and m.product_id = ?"; $p[] = $pid; }
	if ($wh) { $w .= " and m.warehouse_id = ?"; $p[] = $wh; }
	if ($type) { $w .= " and m.type = ?"; $p[] = $type; }
	$rows = stk::all("select m.*, p.name_kz, p.name_ru, p.unit, w.name wh_name, u.name u_name, d.type d_type, d.number d_number, o.number o_number
		from stock_move m
		left join product p on p.id = m.product_id
		left join stock_warehouse w on w.id = m.warehouse_id
		left join user u on u.id = m.user_id
		left join stock_doc d on d.id = m.doc_id
		left join retail_orders o on o.id = m.order_id
		where $w order by m.id desc limit 500", $p);
	$bal = $pid ? stk::row("select ifnull(sum(qty), 0) q from stock_move where company_id = ? and product_id = ?".($wh ? " and warehouse_id = ".(int)$wh : ''), [$cmp, $pid]) : null;
	$whs = stk::warehouses($cmp, true);

	$menu_name = 'stock';
	$page_name = t::w('k:Склад журналы', 'Склад журналы');
	$css = ['stock'];
	$js = ['stock'];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page stk_page" data-csrf="<?=stk::h($stk_csrf)?>">

	<? stk_tabs('moves'); ?>

	<form class="wb_bar" method="get" action="/stock/moves.php">
		<div class="wb_range">
			<? if ($pid): ?><input type="hidden" name="p" value="<?=$pid?>"><? endif ?>
			<select class="wb_inp" name="wh" onchange="this.form.submit()">
				<option value="0"><?=t::h('k:Барлық склад', 'Барлық склад')?></option>
				<? foreach ($whs as $x): ?><option value="<?=$x['id']?>" <?=($wh == $x['id'] ? 'selected' : '')?>><?=stk::h($x['name'])?></option><? endforeach ?>
			</select>
			<select class="wb_inp" name="type" onchange="this.form.submit()">
				<option value=""><?=t::h('k:Барлық түрі', 'Барлық түрі')?></option>
				<? foreach (stk::MOVES as $k => $n): ?><option value="<?=$k?>" <?=($type == $k ? 'selected' : '')?>><?=stk::h($n)?></option><? endforeach ?>
			</select>
		</div>
		<? if ($prod): ?>
			<div class="wb_small">
				<b><?=stk::h(stk::pname($prod))?></b> · <?=t::h('k:қалдық (журнал қосындысы):', 'қалдық (журнал қосындысы):')?> <b><?=stk::qty($bal['q'])?> <?=stk::h($prod['unit'] ?: t::w('k:дана', 'дана'))?></b>
				· <a href="/stock/moves.php<?=($wh ? '?wh='.$wh : '')?>"><?=t::h('k:барлық тауар~2', 'барлық тауар')?></a>
			</div>
		<? endif ?>
	</form>

	<div class="wb_box wb_table">
		<div class="wb_tr wb_th">
			<div class="wb_td"><?=t::h('k:Уақыты', 'Уақыты')?></div>
			<div class="wb_td wb_td_name"><?=t::h('k:Тауар', 'Тауар')?></div>
			<div class="wb_td"><?=t::h('k:Склад', 'Склад')?></div>
			<div class="wb_td"><?=t::h('k:Түрі', 'Түрі')?></div>
			<div class="wb_td"><?=t::h('k:Саны', 'Саны')?></div>
			<div class="wb_td"><?=t::h('k:Құжат', 'Құжат')?></div>
			<div class="wb_td"><?=t::h('k:Кім', 'Кім')?></div>
		</div>
		<? foreach ($rows as $m): $q = (float)$m['qty']; ?>
			<div class="wb_tr">
				<div class="wb_td" data-h="<?=t::h('k:Уақыты', 'Уақыты')?>"><?=stk::h(date('d.m.Y H:i', strtotime($m['ins_dt'])))?></div>
				<div class="wb_td wb_td_name"><a class="wb_name" href="/stock/moves.php?p=<?=(int)$m['product_id']?>"><?=stk::h(stk::pname($m))?></a></div>
				<div class="wb_td" data-h="<?=t::h('k:Склад', 'Склад')?>"><?=stk::h($m['wh_name'])?></div>
				<div class="wb_td" data-h="<?=t::h('k:Түрі', 'Түрі')?>"><?=stk::h(stk::MOVES[$m['type']] ?? $m['type'])?></div>
				<div class="wb_td" data-h="<?=t::h('k:Саны', 'Саны')?>"><b class="<?=($q < 0 ? 'wb_c_red' : 'wb_c_green')?>"><?=($q > 0 ? '+' : '').stk::qty($q)?></b></div>
				<div class="wb_td" data-h="<?=t::h('k:Құжат', 'Құжат')?>">
					<? if ($m['doc_id']): ?><a href="/stock/doc.php?id=<?=(int)$m['doc_id']?>"><?=stk::h(stk::DOCS[$m['d_type']][0] ?? t::w('k:Құжат', 'Құжат'))?> № <?=(int)$m['d_number']?></a>
					<? elseif ($m['order_id']): ?><?=t::h('k:Сатылым №', 'Сатылым №')?> <?=stk::h($m['o_number'] ?: $m['order_id'])?>
					<? else: ?>—<? endif ?>
				</div>
				<div class="wb_td" data-h="<?=t::h('k:Кім', 'Кім')?>"><?=stk::h($m['u_name'] ?: '—')?></div>
			</div>
		<? endforeach ?>
		<? if (!$rows): ?><div class="wb_empty"><i class="fal fa-history"></i><div><?=t::h('k:Қозғалыс әлі жоқ', 'Қозғалыс әлі жоқ')?></div></div><? endif ?>
	</div>

</div>

<? include "../block/footer.php"; ?>
