<? include "lib.php";

	// Құжат: жаңа (?t=түрі) не бар (?id=). Жоба өзгертіледі, өткізілгені тек оқылады (өткізуді болдырмауға болады).
	$id = (int)@$_GET['id'];
	if ($id) {
		$d = stk::doc($id, $cmp);
		if (!$d) { header('location: /stock/'); exit; }
		$t = $d['type'];
	} else {
		$t = (string)@$_GET['t'];
		if (!isset(stk::DOCS[$t])) $t = 'receive';
		$d = ['id' => 0, 'type' => $t, 'number' => '', 'warehouse_id' => stk::wh_default($cmp, (int)@$user_right['branch_id']), 'warehouse_to_id' => 0,
			'supplier_id' => (int)@$_GET['sup'], 'doc_no' => '', 'doc_date' => date('Y-m-d'), 'status' => 0, 'total' => 0, 'reason' => '', 'comment' => '', 'user_id' => $user_id, 'ins_dt' => '', 'posted_dt' => ''];
	}
	$posted = (int)$d['status'] === 1;
	$items = $id ? stk::doc_items($id) : [];
	// жобада әр тауардың қазіргі қалдығы (түгендеу мен шығыс үшін)
	foreach ($items as $k => $i) $items[$k]['bal'] = stk::balance($d['warehouse_id'], $i['product_id']);
	$whs = stk::warehouses($cmp);
	$sups = in_array($t, ['receive', 'supplier_return']) ? stk::all("select id, name from supplier where company_id = ? and archive = 0 order by name", [$cmp]) : [];
	$author = $d['user_id'] ? stk::row("select name, surname from user where id = ?", [(int)$d['user_id']]) : null;
	$reasons = ['Бүлінген', 'Мерзімі өткен', 'Жоғалған', 'Өз қажетіне', 'Басқа'];
	$dn = stk::DOCS[$t][0];
	$is_count = $t == 'count';

	$menu_name = 'stock';
	$page_name = $dn.($d['number'] ? ' № '.$d['number'] : '');
	$css = ['stock'];
	$js = ['stock'];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page stk_page" data-csrf="<?=stk::h($stk_csrf)?>">

	<a class="wb_back" href="/stock/docs.php?t=<?=$t?>"><i class="fal fa-arrow-left"></i> <?=stk::h($dn)?></a>

	<div class="stk_doc" data-id="<?=(int)$d['id']?>" data-type="<?=stk::h($t)?>" data-posted="<?=($posted ? 1 : 0)?>">

		<div class="wb_box">
			<div class="wb_box_h">
				<div><?=stk::h($dn)?><?=($d['number'] ? ' № '.(int)$d['number'] : '')?> <span class="wb_st <?=($posted ? 'wb_st_ok' : 'wb_st_draft')?>"><?=($posted ? 'Өткізілді' : 'Жоба')?></span></div>
				<? if ($d['id']): ?>
					<div class="wb_small"><?=($author ? stk::h(trim($author['name'].' '.$author['surname'])).' · ' : '')?>жасалды <?=stk::h(date('d.m.Y H:i', strtotime($d['ins_dt'])))?><?=($posted ? ' · өткізілді '.stk::h(date('d.m.Y H:i', strtotime($d['posted_dt']))) : '')?></div>
				<? endif ?>
			</div>
			<div class="wb_grid">
				<label class="wb_fld">
					<span class="wb_lbl"><?=($t == 'transfer' ? 'Қай складтан' : 'Склад')?></span>
					<select class="wb_inp stk_f_wh" <?=($posted ? 'disabled' : '')?>>
						<? foreach ($whs as $w): ?><option value="<?=$w['id']?>" <?=($d['warehouse_id'] == $w['id'] ? 'selected' : '')?>><?=stk::h($w['name'])?></option><? endforeach ?>
					</select>
				</label>
				<? if ($t == 'transfer'): ?>
					<label class="wb_fld">
						<span class="wb_lbl">Қай складқа</span>
						<select class="wb_inp stk_f_wh2" <?=($posted ? 'disabled' : '')?>>
							<option value="0">Таңдаңыз</option>
							<? foreach ($whs as $w): ?><option value="<?=$w['id']?>" <?=($d['warehouse_to_id'] == $w['id'] ? 'selected' : '')?>><?=stk::h($w['name'])?></option><? endforeach ?>
						</select>
						<? if (count($whs) < 2): ?><a class="wb_small" href="/stock/warehouses.php">Екінші склад қосу</a><? endif ?>
					</label>
				<? endif ?>
				<? if ($sups || in_array($t, ['receive', 'supplier_return'])): ?>
					<label class="wb_fld">
						<span class="wb_lbl">Жеткізуші</span>
						<select class="wb_inp stk_f_sup" <?=($posted ? 'disabled' : '')?>>
							<option value="0">Таңдаңыз</option>
							<? foreach ($sups as $s): ?><option value="<?=$s['id']?>" <?=($d['supplier_id'] == $s['id'] ? 'selected' : '')?>><?=stk::h($s['name'])?></option><? endforeach ?>
							<? if (!$posted): ?><option value="new">+ Жаңа жеткізуші</option><? endif ?>
						</select>
						<input type="text" class="wb_inp stk_f_sup_new dsp_n" placeholder="Жаңа жеткізушінің аты" maxlength="120">
					</label>
					<label class="wb_fld">
						<span class="wb_lbl">Жеткізушінің құжат нөмірі</span>
						<input type="text" class="wb_inp stk_f_docno" value="<?=stk::h($d['doc_no'])?>" placeholder="Міндетті емес" maxlength="60" <?=($posted ? 'disabled' : '')?>>
					</label>
				<? endif ?>
				<? if ($t == 'writeoff'): ?>
					<label class="wb_fld">
						<span class="wb_lbl">Себебі</span>
						<select class="wb_inp stk_f_reason" <?=($posted ? 'disabled' : '')?>>
							<? foreach ($reasons as $r): ?><option <?=($d['reason'] == $r ? 'selected' : '')?>><?=stk::h($r)?></option><? endforeach ?>
						</select>
					</label>
				<? endif ?>
				<label class="wb_fld">
					<span class="wb_lbl">Күні</span>
					<input type="date" class="wb_inp stk_f_date" value="<?=stk::h($d['doc_date'] ?: date('Y-m-d'))?>" <?=($posted ? 'disabled' : '')?>>
				</label>
				<label class="wb_fld wb_fld_2">
					<span class="wb_lbl">Түсініктеме</span>
					<input type="text" class="wb_inp stk_f_comment" value="<?=stk::h($d['comment'])?>" placeholder="Міндетті емес" maxlength="500" <?=($posted ? 'disabled' : '')?>>
				</label>
			</div>
		</div>

		<div class="wb_box wb_table">
			<div class="wb_box_h">
				<div>Тауарлар</div>
				<? if (!$posted): ?>
					<div class="stk_add">
						<input type="search" class="wb_inp stk_search" placeholder="Атауы, артикул не штрихкод (сканерлеңіз)" autocomplete="off" aria-label="Тауар іздеу">
						<div class="stk_drop dsp_n"></div>
						<? if ($is_count): ?><div class="wb_btn wb_btn_light stk_all"><i class="fal fa-list"></i> Барлық тауар</div><? endif ?>
					</div>
				<? endif ?>
			</div>
			<div class="wb_tr wb_th">
				<div class="wb_td wb_td_n">#</div>
				<div class="wb_td wb_td_name">Тауар</div>
				<div class="wb_td"><?=($is_count ? 'Есептік' : 'Қалдық')?></div>
				<div class="wb_td"><?=($is_count ? 'Санағаны' : 'Саны')?></div>
				<? if ($is_count && $posted): ?><div class="wb_td">Айырма</div><? endif ?>
				<div class="wb_td">Бағасы, ₸</div>
				<div class="wb_td">Сомасы, ₸</div>
				<? if (!$posted): ?><div class="wb_td wb_td_x"></div><? endif ?>
			</div>
			<div class="wb_rows stk_rows">
				<? foreach ($items as $k => $i): ?>
					<div class="wb_tr stk_row" data-pid="<?=(int)$i['product_id']?>">
						<div class="wb_td wb_td_n stk_n"><?=$k + 1?></div>
						<div class="wb_td wb_td_name"><div class="wb_name"><?=stk::h(stk::pname($i))?></div><div class="wb_small"><?=stk::h($i['unit'] ?: 'дана')?></div></div>
						<div class="wb_td" data-h="<?=($is_count ? 'Есептік' : 'Қалдық')?>"><?=stk::qty($posted && $is_count ? $i['expected'] : $i['bal'])?></div>
						<? if ($posted): ?>
							<div class="wb_td" data-h="Саны"><?=stk::qty($i['qty'])?></div>
							<? if ($is_count): $df = (float)$i['diff']; ?><div class="wb_td" data-h="Айырма"><b class="<?=($df < 0 ? 'wb_c_red' : ($df > 0 ? 'wb_c_green' : ''))?>"><?=($df > 0 ? '+' : '').stk::qty($df)?></b></div><? endif ?>
							<div class="wb_td" data-h="Бағасы"><?=stk::sum($i['price'])?></div>
							<div class="wb_td" data-h="Сомасы"><b><?=stk::sum($i['sum'])?></b></div>
						<? else: ?>
							<div class="wb_td" data-h="Саны"><input class="wb_inp stk_q" type="number" min="0" step="any" value="<?=stk::h(stk::qty($i['qty']))?>" aria-label="Саны"></div>
							<div class="wb_td" data-h="Бағасы"><input class="wb_inp stk_p" type="number" min="0" step="any" value="<?=stk::h((float)$i['price'])?>" aria-label="Бағасы"></div>
							<div class="wb_td stk_s" data-h="Сомасы"><?=stk::sum($i['sum'])?></div>
							<div class="wb_td wb_td_x"><div class="wb_x stk_del" title="Өшіру"><i class="fal fa-times"></i></div></div>
						<? endif ?>
					</div>
				<? endforeach ?>
			</div>
			<div class="wb_empty stk_empty <?=($items ? 'dsp_n' : '')?>"><i class="fal fa-box-open"></i><div><?=($posted ? 'Тауар жоқ' : 'Жоғарыдан тауар іздеп қосыңыз')?></div></div>
			<div class="wb_foot">
				<div class="wb_small"><?=($is_count ? 'Өткізгенде айырмасы (санағаны − есептік) складқа жазылады' : '')?></div>
				<div class="wb_total">Жиыны: <b class="stk_total"><?=stk::sum($d['total'])?></b></div>
			</div>
		</div>

		<div class="wb_actions">
			<? if (!$posted): ?>
				<div class="wb_btn wb_btn_green stk_save" data-post="1"><i class="fal fa-check"></i> Сақтап, өткізу</div>
				<div class="wb_btn wb_btn_light stk_save" data-post="0"><i class="fal fa-save"></i> Жоба ретінде сақтау</div>
				<? if ($d['id']): ?><div class="wb_btn wb_btn_red stk_remove"><i class="fal fa-trash-alt"></i> Өшіру</div><? endif ?>
			<? else: ?>
				<div class="wb_btn wb_btn_light stk_unpost"><i class="fal fa-undo"></i> Өткізуді болдырмау</div>
			<? endif ?>
			<? if ($d['id'] && $items && in_array($t, ['receive', 'oprih'], true)): // кірген тауарға ценник (саны = кірген саны) ?>
				<a class="wb_btn wb_btn_light stk_labels" href="/products/labels.php?doc=<?=(int)$d['id']?>"><i class="fal fa-tags"></i> Жапсырма басу</a>
			<? endif ?>
		</div>
	</div>

</div>

<? include "../block/footer.php"; ?>
