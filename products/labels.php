<? include "plib.php";

	// Баға жапсырмасы (этикетка) мен ценник басу (2026-12-09).
	// Тауарлар: ?ids=1,2&n[1]=3 (тауар тізімінен), ?doc=ID (кіріс құжаты, саны = кірген саны) не осы беттегі іздеу арқылы.
	// Өлшем t: 58x40, 58x30, 43x25, 40x30, 30x20 (термо жапсырма, әрқайсысы бөлек бет) не a4 (A4 парақ, 3×8 ценник).
	// Өрістер: дүкен атауы, артикул, күні, штрихкод, ескі баға, көтерме баға. Соңғы таңдау cookie-де сақталады.
	// Штрихкод SVG-ін PHP өзі сызады (bc::svg_any: EAN-13 не Code 128, кітапханасыз). Форма POST-пен жүреді (тізім ұзын болуы мүмкін), ештеңе өзгертпейді.
	const LB_MAX = 2000; // бір беттегі жапсырма шегі
	// өлшем => [ені, биіктігі, атау қарпі, баға қарпі, штрихкод биіктігі, ұсақ қаріп, жиек] (мм)
	const LB_SIZES = [
		'58x40' => [58, 40, 3.2, 6.4, 13, 2.4, 1.5],
		'58x30' => [58, 30, 2.9, 5.2, 9.5, 2.2, 1.2],
		'43x25' => [43, 25, 2.5, 4.4, 8, 2, 1],
		'40x30' => [40, 30, 2.6, 4.8, 10.5, 2, 1],
		'30x20' => [30, 20, 2, 3.4, 6.5, 1.7, .7],
	];
	$R = $_POST + $_GET;

	// Баптау: формадан (set = 1), әйтпесе cookie-ден, әйтпесе әдепкі
	$def = ['t' => '58x40', 'shop' => 1, 'art' => 0, 'date' => 0, 'bc' => 1, 'old' => 0, 'opt' => 0];
	$ck = []; parse_str((string)@$_COOKIE['lb_set'], $ck);
	$o = [];
	foreach ($def as $k => $d) {
		if ($k === 't') $o[$k] = (string)(@$R['t'] ?: @$ck['t'] ?: $d);
		else $o[$k] = isset($R['set']) ? (int)!empty($R['f_'.$k]) : (isset($ck[$k]) ? (int)$ck[$k] : $d);
	}
	if ($o['t'] === '58') $o['t'] = '58x40'; // ескі сілтеме
	if ($o['t'] !== 'a4' && !isset(LB_SIZES[$o['t']])) $o['t'] = $def['t'];
	if (!$pl_opt) $o['opt'] = 0;
	$t = $o['t']; $a4 = $t === 'a4';
	setcookie('lb_set', http_build_query($o), ['expires' => time() + 31536000, 'path' => '/products/', 'httponly' => true, 'samesite' => 'Lax']);

	// Тауарлар мен саны: [id => n]
	$want = []; $doc = null; $note = '';
	if ((int)@$R['doc']) $doc = stk::row("select id, type, number from stock_doc where id = ? and company_id = ?", [(int)$R['doc'], $cmp]);
	if (isset($R['ids'])) {
		$nn = (array)@$R['n'];
		foreach (explode(',', (string)$R['ids']) as $id) {
			$id = (int)$id; if ($id <= 0 || isset($want[$id])) continue;
			$want[$id] = isset($nn[$id]) ? max(0, min(500, (int)$nn[$id])) : 1;
			if (count($want) >= 500) break;
		}
	} elseif ($doc) {
		foreach (stk::all("select i.product_id, i.qty, p.unit from stock_doc_item i join product p on p.id = i.product_id where i.doc_id = ? and p.company_id = ? order by i.id", [(int)$doc['id'], $cmp]) as $i) {
			$q = un::frac($i['unit']) ? 1 : (int)ceil(max(0, (float)$i['qty'])); // кг тауарға бір жапсырма
			$want[(int)$i['product_id']] = min(500, (@$want[(int)$i['product_id']] ?: 0) + $q);
		}
	}
	unset($want[(int)@$R['del']]);
	// Іздеп қосу: атауы, артикул не штрихкод. Біреу табылса бірден қосылады, бірнешеу болса таңдау шығады
	$cands = []; $add = trim((string)@$R['add']);
	if (isset($R['pick_all'])) { $add = ''; foreach (stk::all("select id from product where company_id = ? and ifnull(arh, 0) = 0 and id in (".(implode(',', array_filter(array_map('intval', explode(',', (string)$R['pick_all'])))) ?: '0').") limit 50", [$cmp]) as $p) $want[(int)$p['id']] = max(1, (int)@$want[(int)$p['id']]); }
	elseif ((int)@$R['pick']) { $add = ''; if (stk::row("select id from product where id = ? and company_id = ? and ifnull(arh, 0) = 0", [(int)$R['pick'], $cmp])) $want[(int)$R['pick']] = max(1, (int)@$want[(int)$R['pick']]); }
	elseif ($add !== '' && mb_check_encoding($add, 'UTF-8')) {
		$found = array_values(array_filter(pl::rows($cmp, mb_substr($add, 0, 80), '', 0, 0, 12), function ($p) { return (int)@$p['arh'] === 0; }));
		if (count($found) === 1) { $id = (int)$found[0]['id']; $want[$id] = isset($want[$id]) ? min(500, $want[$id] + 1) : 1; $add = ''; }
		elseif ($found) $cands = $found;
		else $note = '«'.$add.'» бойынша тауар табылмады';
	}

	$old_in = (array)@$R['o']; $rows = [];
	if ($want) {
		$ps = []; foreach (stk::all("select * from product where company_id = ? and id in (".implode(',', array_keys($want)).")", [$cmp]) as $p) $ps[(int)$p['id']] = $p;
		foreach ($want as $id => $n) if (isset($ps[$id])) {
			$p = $ps[$id]; $codes = array_column(bc::codes($cmp, $id), 'barcode');
			$code = ''; foreach ($codes as $c) if (bc::ean13($c) !== '') { $code = $c; break; } // EAN-13 бар болса соны
			if ($code === '') $code = (string)(@$codes[0] ?: '');
			$old = pl::num(@$old_in[$id]);
			$rows[] = ['id' => $id, 'n' => $n, 'name' => pl::name($p), 'price' => (int)$p['price'], 'opt' => $p['opt_price'] ?? null, 'kg' => un::frac($p['unit']), 'ul' => un::lbl($p['unit']),
				'code' => $code, 'art' => trim((string)$p['article']), 'old' => $old && $old > 0 ? (int)round($old) : 0];
		}
	}
	$total = array_sum(array_column($rows, 'n'));
	$cname = trim(strip_tags((string)@stk::row("select name from company where id = ?", [$cmp])['name']));
	$no_code = array_column(array_filter($rows, function ($r) { return $r['code'] === ''; }), 'id');
	$today = date('d.m.Y');

	// Штрихкод: [svg, ені мм] не null. Модуль ені жапсырмаға сыйғанша, бірақ 0.40 мм-ден аспайды; 0.19 мм-ден жіңішке болса сызылмайды (сканер оқымайды)
	$bars = function ($code, $bw, $bh, $q) {
		$m = bc::ean13($code) !== '' ? 95 : strlen(bc::code128($code));
		if (!$m) return null;
		$mod = min($bw / ($m + 2 * $q), .40);
		if ($mod < .19) return null;
		return [bc::svg_any($code, max(8, (int)floor($bh / $mod) - 10), $q), round(($m + 2 * $q) * $mod, 2)];
	};
	list($W, $H, $fn, $fp, $hb, $fs, $pad) = $a4 ? [64, 35, 3.2, 6.2, 10.5, 2.3, 2.5] : LB_SIZES[$t];

	// Бір жапсырма
	// Биіктік есебі (мм): атауға қанша жол сыятыны; орын жетпесе штрихкод аласарады (4 мм-ден кем емес)
	$label = function ($r) use ($o, $cname, $today, $bars, $W, $H, $fn, $fp, $fs, $hb, $pad) {
		$has_top = $o['date'] || ($o['art'] && $r['art'] !== ''); $has_shop = $o['shop'] && $cname !== '';
		$has_old = $o['old'] && $r['old'] > $r['price']; $has_opt = $o['opt'] && (int)$r['opt']; $has_bc = $o['bc'] && $r['code'] !== '';
		$used = 2 * $pad + ($has_top ? $fs * 1.15 : 0) + ($has_shop ? $fs * 1.2 : 0) + ($has_old ? $fs * 1.4 : 0) + $fp * 1.05 + .6 + ($has_opt ? $fs * 1.2 : 0) + .4;
		$ln = $fn * 1.15; $bh = $has_bc ? $hb : 0;
		if ($H - $used - $bh < $ln) $bh = max(min($hb, 4), $H - $used - $ln);
		$lines = max(1, min(3, (int)floor(($H - $used - $bh) / $ln)));
		$b = $has_bc ? $bars($r['code'], $W - 2 * $pad - 1, $bh, $W <= 43 ? 7 : 9) : null;
		$u = $r['kg'] ? '/'.$r['ul'] : '';
		$top = ($o['date'] ? '<span>'.$today.'</span>' : '<span></span>').($o['art'] && $r['art'] !== '' ? '<span>'.pl::h($r['art']).'</span>' : '');
		return '<div class="lb_l">'
			.($has_top ? '<div class="lb_top">'.$top.'</div>' : '')
			.($has_shop ? '<div class="lb_c">'.pl::h($cname).'</div>' : '')
			.'<div class="lb_n" style="-webkit-line-clamp:'.$lines.'">'.pl::h($r['name']).'</div>'
			.($has_old ? '<div class="lb_old"><s>'.pl::money($r['old']).' ₸</s></div>' : '')
			.'<div class="lb_p"><b>'.pl::money($r['price']).'</b> ₸'.($u !== '' ? '<small>'.$u.'</small>' : '').'</div>'
			.($has_opt ? '<div class="lb_o">Көтерме: '.pl::money($r['opt']).' ₸'.$u.'</div>' : '')
			.($b ? '<div class="lb_b" style="width:'.$b[1].'mm">'.$b[0].'</div>' : ($o['bc'] && $r['code'] !== '' ? '<div class="lb_t">'.pl::h($r['code']).'</div>' : ''))
			.'</div>';
	};

	$menu_name = 'products';
	$pod_menu_name = 'main';
	$page_name = 'Жапсырма / ценник';
	$css = ['stock'];
	$js = [];
	$back = $doc ? '/stock/doc.php?id='.(int)$doc['id'] : '/products/';
	$chk = function ($k, $lbl) use ($o) { return '<label class="lb_chk"><input type="checkbox" name="f_'.$k.'" value="1" '.($o[$k] ? 'checked' : '').'> '.$lbl.'</label>'; };
?>
<? include "../block/header.php"; ?>

<style>
.lb_page .lb_tbl .wb_td{align-items:center}
.lb_qty{width:84px;text-align:right}
.lb_oldi{width:110px;text-align:right}
.lb_set{display:flex;flex-wrap:wrap;align-items:center;gap:10px 16px}
.lb_seg{display:inline-flex;flex-wrap:wrap;border:1px solid #e6e8e4;border-radius:10px;overflow:hidden}
.lb_seg button{padding:9px 14px;border:0;background:#fff;color:#545a56;font:inherit;font-weight:600;cursor:pointer}
.lb_seg button + button{border-left:1px solid #e6e8e4}
.lb_seg button.on{background:#e7f5ee;color:#08794b}
.lb_chk{display:inline-flex;align-items:center;gap:6px;padding:7px 13px;border:1px solid #e6e8e4;border-radius:999px;background:#fff;color:#545a56;font-size:14px;font-weight:600;cursor:pointer;white-space:nowrap;user-select:none}
.lb_chk input{position:absolute;opacity:0;pointer-events:none}
.lb_chk:has(input:checked){background:#e7f5ee;border-color:#bfe5d2;color:#08794b}
.lb_chk:has(input:checked)::before{content:"✓";font-weight:800}
.lb_chk:has(input:focus-visible){outline:2px solid #0ea768;outline-offset:1px}
.lb_row2{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:0 0 12px}
.lb_add{display:flex;gap:8px;padding:0 0 12px}
.lb_add .wb_inp{max-width:420px}
.lb_cands{display:flex;flex-wrap:wrap;gap:8px;padding:0 0 12px}
.lb_warn{color:#8a5a00}
.lb_warn button{margin-left:8px}
.lb_x{border:0;background:none;color:#9aa19b;cursor:pointer;font-size:16px;padding:6px 8px}
.lb_x:hover{color:#c62828}
.lb_prev{overflow:auto;padding:16px;background:#f1f3f0;border-radius:16px}
.lb_print{display:flex;flex-wrap:wrap;gap:4mm;color:#000;font-family:Arial,Helvetica,sans-serif;--fn:<?=$fn?>mm;--fp:<?=$fp?>mm;--hb:<?=$hb?>mm;--fs:<?=$fs?>mm;--pad:<?=$pad?>mm}
.lb_l{box-sizing:border-box;background:#fff;overflow:hidden;display:flex;flex-direction:column;align-items:center;text-align:center;padding:var(--pad) calc(var(--pad) + .5mm)}
.lb_top{display:flex;justify-content:space-between;gap:2mm;width:100%;font-size:var(--fs);line-height:1.15;white-space:nowrap;flex:none}
.lb_top span{overflow:hidden;text-overflow:ellipsis}
.lb_n{font-size:var(--fn);font-weight:700;line-height:1.15;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;word-break:break-word;flex:none}
.lb_p{font-size:var(--fp);line-height:1.05;margin:.3mm 0;white-space:nowrap;flex:none}
.lb_p b{font-weight:800}.lb_p small{font-size:.55em;font-weight:600;margin-left:1px}
.lb_old{font-size:calc(var(--fs) * 1.25);line-height:1.1;flex:none}
.lb_c,.lb_o,.lb_t{font-size:var(--fs);line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%;flex:none}
.lb_b{flex:none;margin-top:auto;max-width:100%}
.lb_b svg{display:block;width:100%;height:auto}
.lb_t{margin-top:auto}
.lbt .lb_l{width:<?=$W?>mm;height:<?=$H?>mm;border:1px dashed #c9cec9}
.ta4 .lb_sheet{width:210mm;min-height:297mm;box-sizing:border-box;padding:8mm;background:#fff;display:grid;grid-template-columns:repeat(3,1fr);grid-auto-rows:35mm;align-content:start}
.ta4 .lb_l{height:35mm;border:1px dashed #9aa19b;margin:-.5px 0 0 -.5px}
@media print {
	body > :not(.lb_print){display:none!important}
	html,body{background:#fff!important;margin:0!important;padding:0!important}
	.lb_print{display:block;gap:0}
	.lbt .lb_l{border:0;page-break-after:always;break-after:page;page-break-inside:avoid}
	.ta4 .lb_sheet{padding:0;min-height:0;page-break-after:always;break-after:page}
	.ta4 .lb_sheet:last-child,.lbt .lb_l:last-child{page-break-after:auto;break-after:auto}
}
<?=($a4 ? '@page{size:A4;margin:8mm}' : '@page{size:'.$W.'mm '.$H.'mm;margin:0}')?>
</style>

<div class="bl_c wb_page lb_page" data-csrf="<?=pl::h($pl_csrf)?>">
	<a class="wb_back" href="<?=pl::h($back)?>"><i class="fal fa-arrow-left"></i> <?=($doc ? 'Құжат № '.(int)$doc['number'] : 'Тауарлар')?></a>

	<form class="wb_box lb_form" method="post" action="/products/labels.php">
		<input type="hidden" name="set" value="1">
		<input type="hidden" name="t" value="<?=pl::h($t)?>">
		<input type="hidden" name="ids" value="<?=pl::h(implode(',', array_column($rows, 'id')))?>">
		<? if ($doc): ?><input type="hidden" name="doc" value="<?=(int)$doc['id']?>"><? endif ?>
		<div class="wb_box_h lb_set">
			<div class="lb_seg" role="group" aria-label="Жапсырма өлшемі">
				<? foreach (LB_SIZES as $k => $s): ?><button type="submit" name="t" value="<?=$k?>" class="<?=($t === $k ? 'on' : '')?>"><?=$s[0]?>×<?=$s[1]?></button><? endforeach ?>
				<button type="submit" name="t" value="a4" class="<?=($a4 ? 'on' : '')?>">A4 ценник 3×8</button>
			</div>
			<span class="wb_small"><b class="lb_total"><?=$total?></b> жапсырма</span>
			<button type="button" class="wb_btn wb_btn_green lb_go" <?=($total && $total <= LB_MAX ? '' : 'disabled')?>><i class="fal fa-print"></i> Басып шығару</button>
		</div>
		<div class="lb_row2">
			<?=$chk('shop', 'Дүкен атауы')?><?=$chk('art', 'Артикул')?><?=$chk('date', 'Күні')?><?=$chk('bc', 'Штрихкод')?><?=$chk('old', 'Ескі баға')?><?=($pl_opt ? $chk('opt', 'Көтерме бағасы') : '')?>
		</div>
		<div class="lb_add">
			<input class="wb_inp" type="search" name="add" value="<?=pl::h($cands ? $add : '')?>" placeholder="Тауар қосу: атауы, артикул не штрихкод" autocomplete="off" aria-label="Тауар қосу" <?=(!$rows || $cands ? 'autofocus' : '')?>>
			<button type="submit" class="wb_btn wb_btn_light"><i class="fal fa-plus"></i> Қосу</button>
		</div>
		<? if ($cands): ?><div class="lb_cands"><? foreach ($cands as $p): ?><button type="submit" name="pick" value="<?=(int)$p['id']?>" class="wb_btn wb_btn_light"><?=pl::h(pl::name($p))?> · <?=pl::money($p['price'])?> ₸</button><? endforeach ?><button type="submit" name="pick_all" value="<?=pl::h(implode(',', array_column($cands, 'id')))?>" class="wb_btn wb_btn_green"><i class="fal fa-check-double"></i> Бәрін қосу (<?=count($cands)?>)</button></div><? endif ?>
		<? if ($note !== ''): ?><div class="wb_small wb_c_red" style="padding:0 0 10px"><?=pl::h($note)?></div><? endif ?>
		<? if ($no_code && $o['bc']): ?><div class="wb_small lb_warn" style="padding:0 0 10px"><?=count($no_code)?> тауарда штрихкод жоқ: жапсырмада сызықсыз шығады.
			<? if (bc::ok()): ?><button type="button" class="wb_btn wb_btn_light lb_gen" data-ids="<?=pl::h(json_encode($no_code))?>"><i class="fal fa-barcode"></i> Штрихкод жасау</button><? endif ?></div><? endif ?>
		<? if ($total > LB_MAX): ?><div class="wb_small wb_c_red" style="padding:0 0 10px">Бір рет <?=LB_MAX?> жапсырмаға дейін басылады, санын азайтыңыз.</div><? endif ?>
		<div class="wb_table lb_tbl">
			<? if ($rows): ?><div class="wb_tr wb_th"><div class="wb_td wb_td_name">Тауар</div><div class="wb_td">Штрихкод</div><div class="wb_td pl_num">Баға</div><? if ($o['old']): ?><div class="wb_td pl_num">Ескі баға</div><? endif ?><div class="wb_td pl_num">Саны</div><div class="wb_td"></div></div><? endif ?>
			<? foreach ($rows as $r): ?>
			<div class="wb_tr">
				<div class="wb_td wb_td_name"><?=pl::h($r['name'])?></div>
				<div class="wb_td" data-h="Штрихкод"><?=($r['code'] !== '' ? pl::h($r['code']) : '<span class="wb_small">—</span>')?></div>
				<div class="wb_td pl_num" data-h="Баға"><?=pl::money($r['price'])?><?=($r['kg'] ? '/'.$r['ul'] : '')?></div>
				<? if ($o['old']): ?><div class="wb_td pl_num" data-h="Ескі баға"><input class="wb_inp lb_oldi" type="text" inputmode="numeric" name="o[<?=$r['id']?>]" value="<?=($r['old'] ?: '')?>" placeholder="жоқ" aria-label="Ескі баға"></div><? endif ?>
				<div class="wb_td pl_num" data-h="Саны"><input class="wb_inp lb_qty" type="number" name="n[<?=$r['id']?>]" min="0" max="500" value="<?=$r['n']?>" aria-label="Саны"></div>
				<div class="wb_td"><button type="submit" name="del" value="<?=$r['id']?>" class="lb_x" title="Тізімнен алып тастау" aria-label="Алып тастау"><i class="fal fa-times"></i></button></div>
			</div>
			<? endforeach ?>
			<? if (!$rows): ?><div class="wb_empty"><i class="fal fa-tags"></i><div>Тауар таңдалмаған. Жоғарыдағы өріске атауын не штрихкодын жазыңыз (сканермен де болады), не тауар тізімінде белгілеп, «Ценник / жапсырма» басыңыз.</div></div><? endif ?>
		</div>
	</form>

	<? if ($total && $total <= LB_MAX): ?>
	<div class="lb_prev">
		<div class="lb_print <?=($a4 ? 'ta4' : 'lbt')?>">
			<? if (!$a4): foreach ($rows as $r) { $l = $label($r); for ($i = 0; $i < $r['n']; $i++) echo $l; }
			else: $all = []; foreach ($rows as $r) { $l = $label($r); for ($i = 0; $i < $r['n']; $i++) $all[] = $l; }
				foreach (array_chunk($all, 24) as $pg) echo '<div class="lb_sheet">'.implode('', $pg).'</div>';
			endif ?>
		</div>
	</div>
	<div class="wb_small" style="padding:10px 4px">Термопринтерге басқанда: принтер баптауында қағаз өлшемін <?=($a4 ? 'A4' : $W.'×'.$H.' мм')?> етіп, «Жиектер: жоқ», «Масштаб: 100%» таңдаңыз.</div>
	<? endif ?>
</div>

<script>
(function () {
	var f = document.querySelector('.lb_form');
	// Кез келген өзгеріс (белгі, сан, ескі баға) алдын ала көріністі жаңартады; айналдыру орны сақталады
	var keep = function () { try { sessionStorage.lb_y = window.scrollY; } catch (e) {} };
	f.addEventListener('change', function (e) { if (e.target.name !== 'add') { keep(); f.submit(); } });
	f.addEventListener('submit', keep);
	try { if (sessionStorage.lb_y) { window.scrollTo(0, +sessionStorage.lb_y); sessionStorage.removeItem('lb_y'); } } catch (e) {}
	// Enter іздеу өрісінде тауар қосады (бірінші submit батырмасы өлшем болғандықтан)
	f.elements.add.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); f.submit(); } });
	f.querySelectorAll('.lb_oldi').forEach(function (i) { i.addEventListener('input', function () { this.value = this.value.replace(/\D/g, ''); }); });

	// Штрихкоды жоқтарға ішкі EAN-13 жасау (act.php?gen_bulk), сосын бет жаңарады
	var g = document.querySelector('.lb_gen');
	if (g) g.addEventListener('click', function () {
		var go = function () {
			var fd = new FormData(); fd.append('csrf', document.querySelector('.lb_page').dataset.csrf); fd.append('ids', g.dataset.ids);
			g.disabled = true;
			fetch('/products/act.php?gen_bulk', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
				if (!d.ok) { g.disabled = false; (window.mess || alert)(d.msg || 'Қате', 'err'); return; }
				f.submit();
			}).catch(function () { g.disabled = false; (window.mess || alert)('Байланыс қатесі, қайта көріңіз', 'err'); });
		};
		if (window.ask) ask('Штрихкоды жоқ тауарларға ішкі EAN-13 (2…) жасаймыз ба?', go, { ok: 'Жасау' }); else go();
	});

	// Басу: жапсырмалар body-ге уақытша көшеді (басқаның бәрі жасырылады), сосын орнына қайтады
	var pr = document.querySelector('.lb_print'); if (!pr) return;
	var home = pr.parentNode;
	window.addEventListener('beforeprint', function () { document.body.appendChild(pr); });
	window.addEventListener('afterprint', function () { home.appendChild(pr); });
	var b = document.querySelector('.lb_go'); if (b) b.addEventListener('click', function () { window.print(); });
})();
</script>

<? include "../block/footer.php"; ?>
