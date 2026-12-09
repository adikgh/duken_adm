<? include "lib.php";

	// Қалдықтар: склад, іздеу, «барлары», «аз қалғандар» (product.stock_min)
	$whs = stk::warehouses($cmp);
	if (!$whs) { stk::wh_default($cmp, (int)@$user_right['branch_id']); $whs = stk::warehouses($cmp); }
	$wh = (int)@$_GET['wh'];
	if ($wh && !stk::warehouse($wh, $cmp)) $wh = 0;
	$f = in_array(@$_GET['f'], ['in', 'low', 'neg'], true) ? $_GET['f'] : '';
	$s = trim((string)@$_GET['s']);

	// Тауар қалдығы: таңдалған склад не барлығы. Архивтегі тауар көрінбейді, жиынтық (is_set) — өз қалдығы жоқ
	$where = "p.company_id = ? and ifnull(p.arh, 0) = 0 and ifnull(p.is_set, 0) = 0";
	$p = [$cmp];
	if ($s !== '') { $where .= " and (p.name_kz like ? or p.name_ru like ?)"; $p[] = '%'.$s.'%'; $p[] = '%'.$s.'%'; }
	$bj = $wh ? "left join stock_balance b on b.product_id = p.id and b.warehouse_id = ".(int)$wh
		: "left join (select product_id, sum(qty) qty, sum(qty * cost) / nullif(sum(qty), 0) cost from stock_balance where company_id = ".(int)$cmp." group by product_id) b on b.product_id = p.id";
	$having = ['in' => ' having qty > 0', 'low' => ' having p_min > 0 and qty <= p_min', 'neg' => ' having qty < 0'][$f] ?? '';
	$rows = stk::all("select p.id, p.name_kz, p.name_ru, p.unit, p.price, p.cost_price, p.stock_min p_min, c.name_kz cat_kz, c.name_ru cat_ru,
			ifnull(b.qty, 0) qty, ifnull(b.cost, 0) cost
		from product p left join product_catalog c on c.id = p.catalog_id $bj
		where $where$having order by p.name_kz limit 1000", $p);

	// карточкалар: барлық тауар бойынша (сүзгісіз)
	$wsql = $wh ? " and warehouse_id = ".(int)$wh : '';
	$tot = stk::row("select count(distinct product_id) n, ifnull(sum(case when qty > 0 then qty * cost end), 0) cost_sum from stock_balance where company_id = ?$wsql", [$cmp]);
	$sell = stk::row("select ifnull(sum(case when b.qty > 0 then b.qty * p.price end), 0) s from stock_balance b join product p on p.id = b.product_id where b.company_id = ?".($wh ? " and b.warehouse_id = ".(int)$wh : ''), [$cmp]);
	$low = stk::row("select count(*) n from product p $bj where p.company_id = ? and ifnull(p.arh, 0) = 0 and p.stock_min > 0 and ifnull(b.qty, 0) <= p.stock_min", [$cmp]);

	$q = function ($k, $v) { $g = $_GET; if ($v === '' || $v === null) unset($g[$k]); else $g[$k] = $v; return '/stock/'.($g ? '?'.http_build_query($g) : ''); };

	$menu_name = 'stock';
	$page_name = t::w('k:Склад', 'Склад');
	$css = ['stock'];
	$js = ['stock'];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page stk_page" data-csrf="<?=stk::h($stk_csrf)?>">

	<? stk_tabs('index'); ?>

	<div class="wb_cards">
		<div class="wb_card"><div class="wb_card_h"><?=t::h('k:Тауар түрі складта', 'Тауар түрі складта')?></div><div class="wb_card_v"><?=(int)$tot['n']?></div></div>
		<div class="wb_card"><div class="wb_card_h"><?=t::h('k:Сатып алу бағасымен', 'Сатып алу бағасымен')?></div><div class="wb_card_v"><?=stk::sum($tot['cost_sum'])?></div></div>
		<div class="wb_card"><div class="wb_card_h"><?=t::h('k:Сату бағасымен', 'Сату бағасымен')?></div><div class="wb_card_v"><?=stk::sum($sell['s'])?></div></div>
		<a class="wb_card wb_card_link" href="<?=stk::h($q('f', 'low'))?>"><div class="wb_card_h"><?=t::h('k:Аз қалғандар', 'Аз қалғандар')?></div><div class="wb_card_v <?=((int)$low['n'] ? 'wb_c_red' : '')?>"><?=(int)$low['n']?></div><div class="wb_card_s"><?=t::h('k:ең аз қалдықтан төмен', 'ең аз қалдықтан төмен')?></div></a>
	</div>

	<form class="wb_bar" method="get" action="/stock/">
		<div class="wb_range">
			<select class="wb_inp" name="wh" onchange="this.form.submit()">
				<option value="0"><?=t::h('k:Барлық склад', 'Барлық склад')?></option>
				<? foreach ($whs as $w): ?><option value="<?=$w['id']?>" <?=($wh == $w['id'] ? 'selected' : '')?>><?=stk::h($w['name'])?></option><? endforeach ?>
			</select>
			<input class="wb_inp wb_search" type="search" name="s" value="<?=stk::h($s)?>" placeholder="<?=t::h('k:Тауар атауы', 'Тауар атауы')?>">
			<? if ($f): ?><input type="hidden" name="f" value="<?=stk::h($f)?>"><? endif ?>
		</div>
		<div class="wb_tabs">
			<a class="wb_tab <?=(!$f ? 'wb_tab_act' : '')?>" href="<?=stk::h($q('f', ''))?>"><?=t::h('k:Барлығы', 'Барлығы')?></a>
			<a class="wb_tab <?=($f == 'in' ? 'wb_tab_act' : '')?>" href="<?=stk::h($q('f', 'in'))?>"><?=t::h('k:Барлары', 'Барлары')?></a>
			<a class="wb_tab <?=($f == 'low' ? 'wb_tab_act' : '')?>" href="<?=stk::h($q('f', 'low'))?>"><?=t::h('k:Аз қалғандар', 'Аз қалғандар')?></a>
			<a class="wb_tab <?=($f == 'neg' ? 'wb_tab_act' : '')?>" href="<?=stk::h($q('f', 'neg'))?>"><?=t::h('k:Минуста', 'Минуста')?></a>
		</div>
	</form>

	<div class="wb_box wb_table">
		<div class="wb_tr wb_th">
			<div class="wb_td wb_td_name"><?=t::h('k:Тауар', 'Тауар')?></div>
			<div class="wb_td wb_td_unit"><?=t::h('k:Өлшемі', 'Өлшемі')?></div>
			<div class="wb_td"><?=t::h('k:Қалдық', 'Қалдық')?></div>
			<div class="wb_td"><?=t::h('k:Сатып алу', 'Сатып алу')?></div>
			<div class="wb_td"><?=t::h('k:Сату бағасы', 'Сату бағасы')?></div>
			<div class="wb_td"><?=t::h('k:Ең аз қалдық', 'Ең аз қалдық')?></div>
			<div class="wb_td wb_td_x"></div>
		</div>
		<? foreach ($rows as $r): $qty = (float)$r['qty']; $min = (float)$r['p_min']; $cost = (float)$r['cost'] ?: (float)$r['cost_price']; ?>
			<div class="wb_tr">
				<div class="wb_td wb_td_name">
					<div class="wb_name"><?=stk::h(stk::pname($r))?></div>
					<div class="wb_small"><?=stk::h($r['cat_kz'] ?: $r['cat_ru'])?></div>
				</div>
				<div class="wb_td wb_td_unit" data-h="<?=t::h('k:Өлшемі', 'Өлшемі')?>"><?=stk::h($r['unit'] ?: t::w('k:дана', 'дана'))?></div>
				<div class="wb_td" data-h="<?=t::h('k:Қалдық', 'Қалдық')?>"><b class="<?=($qty < 0 ? 'wb_c_red' : ($min > 0 && $qty <= $min ? 'wb_c_orange' : ''))?>"><?=stk::qty($qty)?></b></div>
				<div class="wb_td" data-h="<?=t::h('k:Сатып алу', 'Сатып алу')?>"><?=($cost > 0 ? stk::sum($cost) : '<span class="wb_small">—</span>')?></div>
				<div class="wb_td" data-h="<?=t::h('k:Сату бағасы', 'Сату бағасы')?>"><?=stk::sum($r['price'])?></div>
				<div class="wb_td" data-h="<?=t::h('k:Ең аз қалдық', 'Ең аз қалдық')?>"><input class="wb_inp stk_min" type="number" min="0" step="any" value="<?=($min > 0 ? stk::h(stk::qty($min)) : '')?>" placeholder="—" data-id="<?=$r['id']?>" aria-label="<?=t::h('k:Ең аз қалдық', 'Ең аз қалдық')?>"></div>
				<div class="wb_td wb_td_x"><a class="wb_ic" title="<?=t::h('k:Журнал', 'Журнал')?>" href="/stock/moves.php?p=<?=$r['id']?><?=($wh ? '&wh='.$wh : '')?>"><i class="fal fa-history"></i></a></div>
			</div>
		<? endforeach ?>
		<? if (!$rows): ?><div class="wb_empty"><i class="fal fa-boxes-alt"></i><div><?=($s !== '' || $f ? t::w('k:Ештеңе табылмады', 'Ештеңе табылмады') : t::w('k:Тауар әлі жоқ. Алдымен тауар қосып, приемка жасаңыз.', 'Тауар әлі жоқ. Алдымен тауар қосып, приемка жасаңыз.'))?></div></div><? endif ?>
	</div>

</div>

<? include "../block/footer.php"; ?>
