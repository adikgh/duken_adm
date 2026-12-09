<? include "lib.php";

	// Жеткізушілер: қосу, өзгерту, архив. Приемка мен жеткізушіге қайтару құжаттары осы тізімді қолданады
	$arch = (int)@$_GET['archive'] ? 1 : 0;
	$list = stk::all("select s.id, s.name, s.phone, s.note, count(d.id) cnt, ifnull(sum(d.total), 0) total, max(d.doc_date) last_dt
		from supplier s left join stock_doc d on d.supplier_id = s.id and d.type = 'receive' and d.status = 1
		where s.company_id = ? and s.archive = ? group by s.id order by s.name", [$cmp, $arch]);

	$menu_name = 'stock';
	$page_name = t::w('k:Жеткізушілер', 'Жеткізушілер');
	$css = ['stock'];
	$js = ['stock'];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page stk_page" data-csrf="<?=stk::h($stk_csrf)?>">

	<? stk_tabs('sup'); ?>

	<div class="wb_bar">
		<div class="wb_tabs">
			<a class="wb_tab <?=(!$arch ? 'wb_tab_act' : '')?>" href="/stock/suppliers.php"><?=t::h('k:Белсенді', 'Белсенді')?></a>
			<a class="wb_tab <?=($arch ? 'wb_tab_act' : '')?>" href="/stock/suppliers.php?archive=1"><?=t::h('k:Архив', 'Архив')?></a>
		</div>
		<div class="wb_btn stk_sup_new"><i class="fal fa-plus"></i> <?=t::h('k:Жеткізуші қосу', 'Жеткізуші қосу')?></div>
	</div>

	<div class="wb_box stk_sup_form dsp_n" data-id="0">
		<div class="wb_box_h"><div class="stk_sup_form_h"><?=t::h('k:Жаңа жеткізуші', 'Жаңа жеткізуші')?></div></div>
		<div class="wb_grid">
			<label class="wb_fld"><span class="wb_lbl"><?=t::h('k:Аты', 'Аты')?></span><input type="text" class="wb_inp stk_sup_name" maxlength="120" placeholder="<?=t::h('k:Мысалы: Метро, Ержан ет', 'Мысалы: Метро, Ержан ет')?>"></label>
			<label class="wb_fld"><span class="wb_lbl"><?=t::h('k:Телефон', 'Телефон')?></span><input type="text" class="wb_inp stk_sup_phone" maxlength="60" placeholder="<?=t::h('k:Міндетті емес', 'Міндетті емес')?>"></label>
			<label class="wb_fld wb_fld_2"><span class="wb_lbl"><?=t::h('k:Түсініктеме', 'Түсініктеме')?></span><input type="text" class="wb_inp stk_sup_note" maxlength="250" placeholder="<?=t::h('k:Міндетті емес', 'Міндетті емес')?>"></label>
		</div>
		<div class="wb_actions">
			<div class="wb_btn wb_btn_green stk_sup_save"><i class="fal fa-check"></i> <?=t::h('k:Сақтау', 'Сақтау')?></div>
			<div class="wb_btn wb_btn_light stk_sup_cancel"><?=t::h('k:Болдырмау', 'Болдырмау')?></div>
		</div>
	</div>

	<div class="wb_box wb_table">
		<div class="wb_tr wb_th">
			<div class="wb_td wb_td_name"><?=t::h('k:Жеткізуші', 'Жеткізуші')?></div>
			<div class="wb_td"><?=t::h('k:Приемка', 'Приемка')?></div>
			<div class="wb_td"><?=t::h('k:Жалпы сома', 'Жалпы сома')?></div>
			<div class="wb_td"><?=t::h('k:Соңғысы', 'Соңғысы')?></div>
			<div class="wb_td wb_td_act"></div>
		</div>
		<? foreach ($list as $s): ?>
			<div class="wb_tr" data-id="<?=(int)$s['id']?>" data-name="<?=stk::h($s['name'])?>" data-phone="<?=stk::h($s['phone'])?>" data-note="<?=stk::h($s['note'])?>">
				<div class="wb_td wb_td_name">
					<div class="wb_name"><?=stk::h($s['name'])?></div>
					<div class="wb_small"><?=stk::h(trim($s['phone'].($s['phone'] && $s['note'] ? ' · ' : '').$s['note']))?></div>
				</div>
				<div class="wb_td" data-h="<?=t::h('k:Приемка', 'Приемка')?>"><?=(int)$s['cnt']?></div>
				<div class="wb_td" data-h="<?=t::h('k:Жалпы сома', 'Жалпы сома')?>"><b><?=stk::sum($s['total'])?></b></div>
				<div class="wb_td" data-h="<?=t::h('k:Соңғысы', 'Соңғысы')?>"><?=($s['last_dt'] ? stk::h(date('d.m.Y', strtotime($s['last_dt']))) : '—')?></div>
				<div class="wb_td wb_td_act">
					<a class="wb_ic" title="<?=t::h('k:Жаңа приемка', 'Жаңа приемка')?>" href="/stock/doc.php?t=receive&amp;sup=<?=(int)$s['id']?>"><i class="fal fa-file-plus"></i></a>
					<div class="wb_ic stk_sup_edit" title="<?=t::h('k:Өзгерту', 'Өзгерту')?>"><i class="fal fa-pen"></i></div>
					<div class="wb_ic stk_sup_arch" data-v="<?=($arch ? 0 : 1)?>" title="<?=($arch ? t::w('k:Архивтен қайтару', 'Архивтен қайтару') : t::w('k:Архивке жіберу', 'Архивке жіберу'))?>"><i class="fal <?=($arch ? 'fa-box-open' : 'fa-archive')?>"></i></div>
				</div>
			</div>
		<? endforeach ?>
		<? if (!$list): ?>
			<div class="wb_empty"><i class="fal fa-truck"></i><div><?=($arch ? t::w('k:Архив бос', 'Архив бос') : t::w('k:Жеткізуші әлі жоқ. Приемка жасағанда да қосуға болады.', 'Жеткізуші әлі жоқ. Приемка жасағанда да қосуға болады.'))?></div></div>
		<? endif ?>
	</div>

</div>

<? include "../block/footer.php"; ?>
