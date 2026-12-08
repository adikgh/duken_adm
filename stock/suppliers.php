<? include "lib.php";

	// Жеткізушілер: қосу, өзгерту, архив. Приемка мен жеткізушіге қайтару құжаттары осы тізімді қолданады
	$arch = (int)@$_GET['archive'] ? 1 : 0;
	$list = stk::all("select s.id, s.name, s.phone, s.note, count(d.id) cnt, ifnull(sum(d.total), 0) total, max(d.doc_date) last_dt
		from supplier s left join stock_doc d on d.supplier_id = s.id and d.type = 'receive' and d.status = 1
		where s.company_id = ? and s.archive = ? group by s.id order by s.name", [$cmp, $arch]);

	$menu_name = 'stock';
	$page_name = 'Жеткізушілер';
	$css = ['stock'];
	$js = ['stock'];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page stk_page" data-csrf="<?=stk::h($stk_csrf)?>">

	<? stk_tabs('sup'); ?>

	<div class="wb_bar">
		<div class="wb_tabs">
			<a class="wb_tab <?=(!$arch ? 'wb_tab_act' : '')?>" href="/stock/suppliers.php">Белсенді</a>
			<a class="wb_tab <?=($arch ? 'wb_tab_act' : '')?>" href="/stock/suppliers.php?archive=1">Архив</a>
		</div>
		<div class="wb_btn stk_sup_new"><i class="fal fa-plus"></i> Жеткізуші қосу</div>
	</div>

	<div class="wb_box stk_sup_form dsp_n" data-id="0">
		<div class="wb_box_h"><div class="stk_sup_form_h">Жаңа жеткізуші</div></div>
		<div class="wb_grid">
			<label class="wb_fld"><span class="wb_lbl">Аты</span><input type="text" class="wb_inp stk_sup_name" maxlength="120" placeholder="Мысалы: Метро, Ержан ет"></label>
			<label class="wb_fld"><span class="wb_lbl">Телефон</span><input type="text" class="wb_inp stk_sup_phone" maxlength="60" placeholder="Міндетті емес"></label>
			<label class="wb_fld wb_fld_2"><span class="wb_lbl">Түсініктеме</span><input type="text" class="wb_inp stk_sup_note" maxlength="250" placeholder="Міндетті емес"></label>
		</div>
		<div class="wb_actions">
			<div class="wb_btn wb_btn_green stk_sup_save"><i class="fal fa-check"></i> Сақтау</div>
			<div class="wb_btn wb_btn_light stk_sup_cancel">Болдырмау</div>
		</div>
	</div>

	<div class="wb_box wb_table">
		<div class="wb_tr wb_th">
			<div class="wb_td wb_td_name">Жеткізуші</div>
			<div class="wb_td">Приемка</div>
			<div class="wb_td">Жалпы сома</div>
			<div class="wb_td">Соңғысы</div>
			<div class="wb_td wb_td_act"></div>
		</div>
		<? foreach ($list as $s): ?>
			<div class="wb_tr" data-id="<?=(int)$s['id']?>" data-name="<?=stk::h($s['name'])?>" data-phone="<?=stk::h($s['phone'])?>" data-note="<?=stk::h($s['note'])?>">
				<div class="wb_td wb_td_name">
					<div class="wb_name"><?=stk::h($s['name'])?></div>
					<div class="wb_small"><?=stk::h(trim($s['phone'].($s['phone'] && $s['note'] ? ' · ' : '').$s['note']))?></div>
				</div>
				<div class="wb_td" data-h="Приемка"><?=(int)$s['cnt']?></div>
				<div class="wb_td" data-h="Жалпы сома"><b><?=stk::sum($s['total'])?></b></div>
				<div class="wb_td" data-h="Соңғысы"><?=($s['last_dt'] ? stk::h(date('d.m.Y', strtotime($s['last_dt']))) : '—')?></div>
				<div class="wb_td wb_td_act">
					<a class="wb_ic" title="Жаңа приемка" href="/stock/doc.php?t=receive&amp;sup=<?=(int)$s['id']?>"><i class="fal fa-file-plus"></i></a>
					<div class="wb_ic stk_sup_edit" title="Өзгерту"><i class="fal fa-pen"></i></div>
					<div class="wb_ic stk_sup_arch" data-v="<?=($arch ? 0 : 1)?>" title="<?=($arch ? 'Архивтен қайтару' : 'Архивке жіберу')?>"><i class="fal <?=($arch ? 'fa-box-open' : 'fa-archive')?>"></i></div>
				</div>
			</div>
		<? endforeach ?>
		<? if (!$list): ?>
			<div class="wb_empty"><i class="fal fa-truck"></i><div><?=($arch ? 'Архив бос' : 'Жеткізуші әлі жоқ. Приемка жасағанда да қосуға болады.')?></div></div>
		<? endif ?>
	</div>

</div>

<? include "../block/footer.php"; ?>
