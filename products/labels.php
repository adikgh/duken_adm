<? include "plib.php";

	// Ценник пен жапсырма басу (2026-12-09). Тауарлар: ?ids=1,2&n[1]=3 (тауар тізімінен) не ?doc=ID (кіріс құжаты, саны = кірген саны).
	// Үлгі: t=58 (58×40 мм термо жапсырма, әрқайсысы бөлек бет) не t=a4 (A4 парақ, 3×8 ценник). opt=1 — көтерме бағасы да.
	// Штрихкод SVG-ін PHP өзі сызады (bc::svg, кітапханасыз).
	$t = @$_GET['t'] === 'a4' ? 'a4' : '58';
	$show_opt = $pl_opt && (int)@$_GET['opt'] === 1;
	const LB_MAX = 2000; // бір беттегі жапсырма шегі

	// Тауарлар мен саны: [id => n]
	$want = []; $doc = null;
	if ((int)@$_GET['doc']) {
		$doc = stk::row("select id, type, number from stock_doc where id = ? and company_id = ?", [(int)$_GET['doc'], $cmp]);
		if ($doc) foreach (stk::all("select i.product_id, i.qty, p.unit from stock_doc_item i join product p on p.id = i.product_id where i.doc_id = ? and p.company_id = ? order by i.id", [(int)$doc['id'], $cmp]) as $i) {
			$q = un::frac($i['unit']) ? 1 : (int)ceil(max(0, (float)$i['qty'])); // кг тауарға бір ценник
			$want[(int)$i['product_id']] = min(500, (@$want[(int)$i['product_id']] ?: 0) + $q);
		}
	} else {
		$nn = (array)@$_GET['n'];
		foreach (explode(',', (string)@$_GET['ids']) as $id) {
			$id = (int)$id; if ($id <= 0 || isset($want[$id])) continue;
			$want[$id] = isset($nn[$id]) ? max(0, min(500, (int)$nn[$id])) : 1;
			if (count($want) >= 500) break;
		}
	}
	$rows = [];
	if ($want) {
		$ps = []; foreach (stk::all("select * from product where company_id = ? and id in (".implode(',', array_keys($want)).")", [$cmp]) as $p) $ps[(int)$p['id']] = $p;
		foreach ($want as $id => $n) if (isset($ps[$id])) {
			$p = $ps[$id]; $codes = array_column(bc::codes($cmp, $id), 'barcode');
			$ean = ''; foreach ($codes as $c) if (bc::ean13($c) !== '') { $ean = $c; break; } // EAN-13 бар болса соны
			$rows[] = ['id' => $id, 'n' => $n, 'name' => pl::name($p), 'price' => (int)$p['price'], 'opt' => $p['opt_price'] ?? null, 'kg' => un::frac($p['unit']), 'ul' => un::lbl($p['unit']),
				'ean' => $ean, 'code' => $ean !== '' ? $ean : (string)(@$codes[0] ?: trim((string)$p['article']))];
		}
	}
	$total = array_sum(array_column($rows, 'n'));
	$cname = trim(strip_tags((string)@stk::row("select name from company where id = ?", [$cmp])['name']));
	$no_ean = count(array_filter($rows, function ($r) { return $r['ean'] === ''; }));

	// Бір жапсырма
	$label = function ($r) use ($show_opt, $cname, $t) {
		$svg = $r['ean'] !== '' ? bc::svg($r['ean'], $t == 'a4' ? 34 : 40) : '';
		return '<div class="lb_l">'
			.($t == '58' ? '<div class="lb_c">'.pl::h($cname).'</div>' : '')
			.'<div class="lb_n">'.pl::h($r['name']).'</div>'
			.'<div class="lb_p"><b>'.pl::money($r['price']).'</b> ₸'.($r['kg'] ? '<small>/'.$r['ul'].'</small>' : '').'</div>'
			.($show_opt && (int)$r['opt'] ? '<div class="lb_o">Көтерме: '.pl::money($r['opt']).' ₸'.($r['kg'] ? '/'.$r['ul'] : '').'</div>' : '')
			.($svg !== '' ? '<div class="lb_b">'.$svg.'</div>' : ($r['code'] !== '' ? '<div class="lb_t">'.pl::h($r['code']).'</div>' : ''))
			.($t == 'a4' ? '<div class="lb_c">'.pl::h($cname).'</div>' : '')
			.'</div>';
	};

	$menu_name = 'products';
	$pod_menu_name = 'main';
	$page_name = 'Ценник / жапсырма';
	$css = ['stock'];
	$js = [];
	$back = $doc ? '/stock/doc.php?id='.(int)$doc['id'] : '/products/';
?>
<? include "../block/header.php"; ?>

<style>
.lb_page .lb_tbl .wb_td{align-items:center}
.lb_qty{width:80px;text-align:right}
.lb_set{display:flex;flex-wrap:wrap;align-items:center;gap:10px 16px}
.lb_seg{display:inline-flex;border:1px solid #e6e8e4;border-radius:10px;overflow:hidden}
.lb_seg a{padding:8px 14px;color:#545a56;font-weight:600;text-decoration:none}
.lb_seg a.on{background:#e7f5ee;color:#08794b}
.lb_warn{color:#8a5a00}
.lb_prev{overflow:auto;padding:16px;background:#f1f3f0;border-radius:16px}
.lb_print{display:flex;flex-wrap:wrap;gap:4mm;color:#000;font-family:Arial,Helvetica,sans-serif}
.lb_l{box-sizing:border-box;background:#fff;overflow:hidden;display:flex;flex-direction:column;align-items:center;text-align:center}
.lb_n{font-weight:700;line-height:1.15;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;word-break:break-word}
.lb_p b{font-weight:800}.lb_p small{font-size:.55em;font-weight:600;margin-left:1px}
.lb_c,.lb_o,.lb_t{font-size:2.6mm;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
.lb_b{width:100%;flex:none;margin-top:auto;display:flex;justify-content:center}
.lb_b svg{display:block;height:100%;width:auto;max-width:100%}
.t58 .lb_l{width:58mm;height:40mm;padding:1.5mm 2mm;border:1px dashed #c9cec9}
.t58 .lb_n{font-size:3.2mm;margin-top:.5mm}
.t58 .lb_p{font-size:6mm;line-height:1.05;margin:.6mm 0}
.t58 .lb_b{height:15mm}
.ta4 .lb_sheet{width:210mm;min-height:297mm;box-sizing:border-box;padding:8mm;background:#fff;display:grid;grid-template-columns:repeat(3,1fr);grid-auto-rows:35mm;align-content:start}
.ta4 .lb_l{height:35mm;padding:2mm 2.5mm;border:1px dashed #9aa19b;margin:-.5px 0 0 -.5px}
.ta4 .lb_n{font-size:3.2mm;min-height:7.4mm}
.ta4 .lb_p{font-size:6.2mm;line-height:1;margin:.3mm 0}
.ta4 .lb_b{height:10.5mm}
.ta4 .lb_c{font-size:2.3mm}
@media print {
	body > :not(.lb_print){display:none!important}
	html,body{background:#fff!important;margin:0!important;padding:0!important}
	.lb_print{display:block;gap:0}
	.t58 .lb_l{border:0;page-break-after:always;break-after:page}
	.ta4 .lb_sheet{padding:0;min-height:0;page-break-after:always;break-after:page}
	.ta4 .lb_sheet:last-child,.t58 .lb_l:last-child{page-break-after:auto;break-after:auto}
}
<?=($t == 'a4' ? '@page{size:A4;margin:8mm}' : '@page{size:58mm 40mm;margin:0}')?>
</style>

<div class="bl_c wb_page lb_page">
	<a class="wb_back" href="<?=pl::h($back)?>"><i class="fal fa-arrow-left"></i> <?=($doc ? 'Құжат № '.(int)$doc['number'] : 'Тауарлар')?></a>

	<form class="wb_box" method="get" action="/products/labels.php">
		<div class="wb_box_h lb_set">
			<div class="lb_seg" role="group" aria-label="Үлгі">
				<? $u = function ($tt) use ($rows, $show_opt) { return '?t='.$tt.'&ids='.implode(',', array_column($rows, 'id')).($show_opt ? '&opt=1' : '').implode('', array_map(function ($r) { return '&n['.$r['id'].']='.$r['n']; }, $rows)); }; ?>
				<a href="<?=pl::h($u('58'))?>" class="<?=($t == '58' ? 'on' : '')?>">Жапсырма 58×40</a>
				<a href="<?=pl::h($u('a4'))?>" class="<?=($t == 'a4' ? 'on' : '')?>">A4 ценник 3×8</a>
			</div>
			<input type="hidden" name="t" value="<?=$t?>">
			<input type="hidden" name="ids" value="<?=pl::h(implode(',', array_column($rows, 'id')))?>">
			<? if ($pl_opt): ?><label class="wb_small"><input type="checkbox" name="opt" value="1" <?=($show_opt ? 'checked' : '')?> onchange="this.form.submit()"> Көтерме бағасы</label><? endif ?>
			<span class="wb_small"><b class="lb_total"><?=$total?></b> жапсырма</span>
			<button type="button" class="wb_btn wb_btn_green lb_go" <?=($total && $total <= LB_MAX ? '' : 'disabled')?>><i class="fal fa-print"></i> Басып шығару</button>
		</div>
		<? if ($no_ean): ?><div class="wb_small lb_warn" style="padding:0 16px 10px"><?=$no_ean?> тауарда EAN-13 штрихкод жоқ: жапсырмада сызықсыз шығады. Тауар тізімінде «Штрихкоды жоқтарға жасау» басыңыз.</div><? endif ?>
		<? if ($total > LB_MAX): ?><div class="wb_small wb_c_red" style="padding:0 16px 10px">Бір рет <?=LB_MAX?> жапсырмаға дейін басылады, санын азайтыңыз.</div><? endif ?>
		<div class="wb_table lb_tbl">
			<div class="wb_tr wb_th"><div class="wb_td wb_td_name">Тауар</div><div class="wb_td">Штрихкод</div><div class="wb_td pl_num">Баға</div><div class="wb_td pl_num">Саны</div></div>
			<? foreach ($rows as $r): ?>
			<div class="wb_tr">
				<div class="wb_td wb_td_name"><?=pl::h($r['name'])?></div>
				<div class="wb_td" data-h="Штрихкод"><?=($r['code'] !== '' ? pl::h($r['code']) : '<span class="wb_small">—</span>')?></div>
				<div class="wb_td pl_num" data-h="Баға"><?=pl::money($r['price'])?><?=($r['kg'] ? '/'.$r['ul'] : '')?></div>
				<div class="wb_td pl_num" data-h="Саны"><input class="wb_inp lb_qty" type="number" name="n[<?=$r['id']?>]" min="0" max="500" value="<?=$r['n']?>" aria-label="Саны"></div>
			</div>
			<? endforeach ?>
			<? if (!$rows): ?><div class="wb_empty"><i class="fal fa-tags"></i><div>Тауар таңдалмаған. Тауар тізімінде белгілеп, «Ценник / жапсырма» басыңыз.</div></div><? endif ?>
		</div>
		<? if ($rows): ?><div class="wb_actions"><button type="submit" class="wb_btn wb_btn_light"><i class="fal fa-sync"></i> Санын жаңарту</button></div><? endif ?>
	</form>

	<? if ($total && $total <= LB_MAX): ?>
	<div class="lb_prev">
		<div class="lb_print t<?=$t?>">
			<? if ($t == '58'): foreach ($rows as $r) for ($i = 0; $i < $r['n']; $i++) echo $label($r);
			else: $all = []; foreach ($rows as $r) for ($i = 0; $i < $r['n']; $i++) $all[] = $r;
				foreach (array_chunk($all, 24) as $pg) echo '<div class="lb_sheet">'.implode('', array_map($label, $pg)).'</div>';
			endif ?>
		</div>
	</div>
	<? endif ?>
</div>

<script>
// Басу: жапсырмалар body-ге уақытша көшеді (басқаның бәрі жасырылады), сосын орнына қайтады
(function () {
	var pr = document.querySelector('.lb_print'); if (!pr) return;
	var home = pr.parentNode;
	window.addEventListener('beforeprint', function () { document.body.appendChild(pr); });
	window.addEventListener('afterprint', function () { home.appendChild(pr); });
	var b = document.querySelector('.lb_go'); if (b) b.addEventListener('click', function () { window.print(); });
})();
</script>

<? include "../block/footer.php"; ?>
