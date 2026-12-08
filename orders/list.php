<? // Сатулар тізімі (кесте): бір жол — бір чек. orders/index.php ішінен қосылады ($o_rows, $o_cnt, $o_ret, $cashiers, $pay_names, $o_br_code, $pos_url)
	if (!isset($o_rows)) exit;
	$lh = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
	$lm = function ($v) { return number_format((int)$v, 0, '', ' ').' ₸'; };
	$pm_short = ['cash' => 'Қолма-қол', 'qr' => 'Kaspi QR', 'transfer' => 'Карта'];
?>
<div class="sl_tw">
<table class="sl_t">
	<thead><tr>
		<th>№</th><th><?=t::w('sale:Date', 'Күні')?></th><th><?=t::w('sale:Cashier', 'Кассир')?></th><th><?=t::w('sale:Client', 'Клиент')?></th>
		<th><?=t::w('sale:Payment', 'Төлем')?></th><th class="sl_r"><?=t::w('sale:Qty', 'Саны')?></th><th class="sl_r"><?=t::w('sale:Total', 'Сома')?></th><th>Күйі</th><th></th>
	</tr></thead>
	<tbody>
	<? foreach ($o_rows as $o): $oid = (int)$o['id']; $is_draft = ($o['number'] === null || $o['number'] === '');
		$rt = (int)@$o_ret[$oid]['t']; $db = (int)@$o['debt_sum']; $os = (int)$o['order_status'];
		// күйі: қалдырылған / бас тарту / сатылды (статус тек 4 не 5, 013) + қайтару белгісі (retail_return-нен) + қарыз
		if ($is_draft || !$o['paid']) $bd = ['sl_b_w', 'Қалдырылған'];
		elseif ($os == 5) $bd = ['sl_b_r', 'Бас тарту'];
		else $bd = ['sl_b_ok', 'Сатылды'];
		$rs = or_ret_state($rt, $o['total'], isset($o_open[$oid]));
		// төлем: аралас болса бөліктері
		$pm = (string)$o['payment_method'];
		if ($pm == 'mixed' || $pm == 'mix') { $pp = []; foreach ($pm_short as $k => $n) if ((int)@$o['pay_'.$k] > 0) $pp[] = $n.' '.$lm($o['pay_'.$k]); $pm_t = implode(' · ', $pp); }
		else $pm_t = $pay_names[$pm] ?? $pm;
		$ph = trim((string)$o['phone']);
		$can_ret = !$is_draft && $o['paid'] && $os != 5 && $rs != 2;
	?>
		<tr class="sl_row_o" data-oid="<?=$oid?>" tabindex="0">
			<td class="sl_n"><?=($is_draft ? '<i class="fal fa-pen"></i>' : $lh(@$o_br_code[$o['branch_id']]).(int)$o['number'])?></td>
			<td class="sl_dt"><?=$lh(date('d.m.Y', strtotime($o['ins_dt'])))?> <b><?=$lh(date('H:i', strtotime($o['ins_dt'])))?></b></td>
			<td><?=$lh($cashiers[(int)$o['user_id']] ?? '—')?></td>
			<td><?=($ph !== '' ? '<span class="fr_phone">'.$lh($ph).'</span>' : '<span class="sl_mut">—</span>')?></td>
			<td class="sl_pm"><?=$lh($pm_t ?: '—')?></td>
			<td class="sl_r"><?=$lh(rtrim(rtrim(number_format((float)@$o_cnt[$oid], 3, '.', ''), '0'), '.') ?: '0')?></td>
			<td class="sl_r sl_sum"><?=$lm($o['total'])?></td>
			<td><div class="sl_st"><span class="sl_b <?=$bd[0]?>"><?=$lh($bd[1])?></span><? if ($rs): ?><span class="sl_b <?=($rs == 2 ? 'sl_b_r' : 'sl_b_p')?>"><?=or_ret_name($rs)?></span><? endif ?><? if ($db): ?><span class="sl_b sl_b_d">Қарыз <?=$lm($db)?></span><? endif ?></div></td>
			<td class="sl_act">
				<button type="button" class="sl_a sl_open" title="<?=t::w('sale:Details', 'Толығырақ')?>"><i class="far fa-chevron-down"></i></button>
				<? if (!$is_draft): ?><a class="sl_a" href="/orders/order_print.php?orderID=<?=$oid?>" target="_blank" rel="noopener" title="<?=t::w('sale:Receipt', 'Чек')?>"><i class="far fa-print"></i></a><? endif ?>
				<? if ($can_ret): ?><a class="sl_a" href="<?=$lh($pos_url)?>/orders/return.php?id=<?=$oid?>" target="_blank" rel="noopener" title="<?=t::w('sale:Return', 'Қайтару')?>"><i class="far fa-undo"></i></a><? endif ?>
			</td>
		</tr>
	<? endforeach ?>
	</tbody>
</table>
</div>
