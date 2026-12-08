<? include "../config/core.php";
	// Сату чегі (2026-12-09): тауарлар, төлем бөліктері, қайтарулар, тарих. Тапсырыстар бетіндегі «Чек» терезесі осыны жүктейді.
	if (!$user_id) exit;
	$id = (int)@$_GET['id'];
	$o = stk::row("select * from retail_orders where id = ? and company_id = ?", [$id, (int)$company]);
	if (!$o) { echo '<p class="rv_empty">'.t::w('Not found', 'Табылмады').'</p>'; exit; }
	$h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
	$m = function ($v) { return number_format((int)$v, 0, '', ' ').' ₸'; };
	$has_tbl = function ($t) { return (bool)mysqli_num_rows(db::query("SHOW TABLES LIKE '$t'")); };

	$lines = stk::all("select op.*, p.name_ru, p.name_kz from retail_orders_products op left join product p on p.id = op.product_id where op.order_id = ? order by op.id", [$id]);
	$br = $o['branch_id'] ? stk::row("select name from company_branch where id = ?", [(int)$o['branch_id']]) : null;
	$cs = $o['user_id'] ? stk::row("select name, surname from user where id = ?", [(int)$o['user_id']]) : null;
	$rets = $has_tbl('retail_return') ? stk::all("select r.*, u.name uname from retail_return r left join user u on u.id = r.user_id where r.order_id = ? and r.company_id = ? order by r.id", [$id, (int)$company]) : [];
	$ret_items = [];
	if ($rets) foreach (stk::all("select i.return_id, i.qty, i.price, i.sum, p.name_ru from retail_return_item i left join product p on p.id = i.product_id where i.return_id in (".implode(',', array_map(function ($r) { return (int)$r['id']; }, $rets)).") order by i.id") as $ri) $ret_items[(int)$ri['return_id']][] = $ri;
	$log = $has_tbl('retail_orders_log') ? stk::all("select l.*, u.name uname from retail_orders_log l left join user u on u.id = l.user_id where l.order_id = ? and l.field <> 'items' order by l.id", [$id]) : [];
	$pm_n = ['cash' => t::w('Cash', 'Қолма-қол'), 'qr' => 'Kaspi QR', 'transfer' => t::w('Card / transfer', 'Карта / аударым'), 'mixed' => t::w('Mixed', 'Аралас'), 'debt' => t::w('Debt', 'Қарыз'), 'unpaid' => t::w('Unpaid', 'Төленбеген')];
	$lf_n = ['created' => t::w('Created', 'Жасалды'), 'status' => t::w('Status', 'Статус'), 'debt' => t::w('Debt', 'Қарыз'), 'line_price' => t::w('Price changed', 'Баға өзгерді'), 'line_disc' => t::w('Line discount', 'Жол жеңілдігі'), 'receipt_disc' => t::w('Receipt discount', 'Чек жеңілдігі'), 'total' => t::w('Total', 'Жалпы'), 'payment_method' => t::w('Payment', 'Төлем')];
	$st_n = []; foreach (stk::all("select id, name_kz, name_ru from retail_orders_status") as $s) $st_n[(string)$s['id']] = $s['name_kz'] ?: $s['name_ru'];
	$lv = function ($f, $v) use ($st_n, $pm_n) { if ($f == 'status') return $st_n[(string)$v] ?? $v; if ($f == 'payment_method') return $pm_n[$v] ?? $v; return $v; };
	$items_sum = 0; foreach ($lines as $l) $items_sum += (int)$l['price'] * (int)$l['quantity'];
	$ret_sum = 0; foreach ($rets as $r) $ret_sum += (int)$r['total'];
?>
<div class="rv">
	<div class="rv_h">
		<b>#<?=$h(fun::onum_pfx($o['branch_id']).$o['number'])?></b>
		<span><?=$h(date('d.m.Y H:i', strtotime($o['upd_dt'] ?: $o['ins_dt'])))?></span>
		<? if ($br): ?><span><i class="fal fa-store"></i> <?=$h($br['name'])?></span><? endif ?>
		<? if ($cs): ?><span><i class="fal fa-user"></i> <?=$h(trim($cs['name'].' '.$cs['surname']))?></span><? endif ?>
		<? if (trim((string)$o['phone']) !== ''): ?><span><i class="fal fa-phone"></i> 8<?=$h($o['phone'])?></span><? endif ?>
	</div>

	<table class="rv_t">
		<tr><th><?=t::w('Item', 'Тауар')?></th><th><?=t::w('Qty', 'Саны')?></th><th><?=t::w('Price', 'Бағасы')?></th><th><?=t::w('Sum', 'Сома')?></th></tr>
		<? foreach ($lines as $l): $p0 = (int)@$l['price0']; ?>
		<tr>
			<td><?=$h(strip_tags((string)($l['name_ru'] ?: $l['name_kz'])))?></td>
			<td><?=((float)$l['weight'] > 0 ? $h(rtrim(rtrim(number_format((float)$l['weight'], 3, '.', ''), '0'), '.')).' кг' : (int)$l['quantity'])?></td>
			<td><? if ($p0 && $p0 != (int)$l['price']): ?><s><?=$m($p0)?></s> <? endif ?><?=$m($l['price'])?></td>
			<td><?=$m((int)$l['price'] * (int)$l['quantity'])?></td>
		</tr>
		<? endforeach ?>
		<tr class="rv_sub"><td colspan="3"><?=t::w('Goods sum', 'Тауар сомасы')?></td><td><?=$m($items_sum)?></td></tr>
		<? if ((int)$o['promo_discount'] > 0): ?><tr><td colspan="3"><?=($o['promo_id'] ? t::w('Promotion', 'Акция').': '.$h($o['promo_name']) : t::w('Discount', 'Жеңілдік').((float)$o['promo_percent'] > 0 ? ' '.$h(rtrim(rtrim($o['promo_percent'], '0'), '.')).'%' : ''))?></td><td>−<?=$m($o['promo_discount'])?></td></tr><? endif ?>
		<? if ((int)$o['gift_discount'] > 0): ?><tr><td colspan="3"><?=t::w('Gift', 'Сыйлық')?>: <?=$h($o['gift_name'])?></td><td>−<?=$m($o['gift_discount'])?></td></tr><? endif ?>
		<? if ((int)$o['pay_cashback'] > 0): ?><tr><td colspan="3"><?=t::w('Paid by cashback', 'Кэшбэкпен төленді')?></td><td>−<?=$m($o['pay_cashback'])?></td></tr><? endif ?>
		<tr class="rv_tot"><td colspan="3"><?=t::w('Total', 'Жалпы')?></td><td><?=$m($o['total'])?></td></tr>
	</table>

	<div class="rv_sec"><?=t::w('Payment', 'Төлем')?>: <b><?=$h($pm_n[$o['payment_method']] ?? ($o['payment_method'] ?: '—'))?></b></div>
	<div class="rv_pay">
		<? foreach (['pay_cash' => t::w('Cash', 'Қолма-қол'), 'pay_qr' => 'Kaspi QR', 'pay_transfer' => t::w('Card / transfer', 'Карта / аударым'), 'pay_received' => t::w('Received', 'Алынды'), 'pay_change' => t::w('Change', 'Қайтарым'), 'debt_sum' => t::w('Debt', 'Қарыз'), 'cashback_sum' => t::w('Cashback earned', 'Түскен кэшбэк')] as $k => $nm): if ((int)@$o[$k] <= 0 || ($k == 'pay_received' && (int)$o['pay_received'] == (int)$o['pay_cash'])) continue; ?>
			<span><?=$nm?> <b><?=$m($o[$k])?></b></span>
		<? endforeach ?>
	</div>

	<? if ($rets): ?>
	<div class="rv_sec"><?=t::w('Returns', 'Қайтарулар')?>: <b>−<?=$m($ret_sum)?></b></div>
	<? foreach ($rets as $r): ?>
		<div class="rv_ret">
			<div><b>№<?=(int)$r['number']?></b> · <?=$h(date('d.m.Y H:i', strtotime($r['ins_dt'])))?> · <?=$h($pm_n[$r['method']] ?? $r['method'])?> · <?=t::w('refund', 'қайтарылды')?> <?=$m($r['refund_sum'])?><?=((int)$r['debt_off'] ? ' · '.t::w('debt off', 'қарыздан').' '.$m($r['debt_off']) : '')?><?=($r['uname'] ? ' · '.$h($r['uname']) : '')?></div>
			<? foreach ((array)@$ret_items[(int)$r['id']] as $ri): ?><div class="rv_ri"><?=$h(strip_tags((string)$ri['name_ru']))?> × <?=(int)$ri['qty']?> = <?=$m($ri['sum'])?></div><? endforeach ?>
			<? if (trim((string)$r['reason']) !== ''): ?><div class="rv_ri"><i><?=$h($r['reason'])?></i></div><? endif ?>
		</div>
	<? endforeach ?>
	<? endif ?>

	<? if ($log): ?>
	<div class="rv_sec"><?=t::w('History', 'Тарих')?></div>
	<div class="rv_log">
		<? foreach ($log as $l): ?>
			<div><span><?=$h(date('d.m H:i', strtotime($l['ins_dt'])))?></span> <b><?=$h($lf_n[$l['field']] ?? $l['field'])?></b>: <?=($l['old_value'] !== null && $l['old_value'] !== '' ? $h($lv($l['field'], $l['old_value'])).' → ' : '')?><?=$h($lv($l['field'], $l['new_value']))?><?=($l['uname'] ? ' · '.$h($l['uname']) : '')?></div>
		<? endforeach ?>
	</div>
	<? endif ?>
</div>
