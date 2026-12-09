<? include "plib.php";

	// Баға жапсырмасы (этикетка) мен ценник басу (2026-12-09).
	// Тауарлар: ?ids=1,2&n[1]=3 (тауар тізімінен), ?doc=ID (кіріс құжаты, саны = кірген саны) не осы беттегі іздеу арқылы.
	// Өлшем t: 58x40, 58x30, 43x25, 40x30, 30x20 (термо жапсырма, әрқайсысы бөлек бет) не a4 (A4 парақ, 3×8 ценник).
	// Өрістер: дүкен атауы, артикул, күні, штрихкод, ескі баға, көтерме баға. Соңғы таңдау cookie-де сақталады.
	// Штрихкод SVG-ін PHP өзі сызады (bc::svg_any: EAN-13 не Code 128, кітапханасыз). Форма POST-пен жүреді (тізім ұзын болуы мүмкін), ештеңе өзгертпейді.
	require_once __DIR__.'/../config/label.php'; // өлшемдер, бір жапсырманың HTML/CSS-і (кассадағы labels/ бетімен ортақ)
	const LB_MAX = lbl::MAX;
	const LB_SIZES = lbl::SIZES;
	$R = $_POST + $_GET;

	// Баптау: формадан (set = 1), әйтпесе cookie-ден, әйтпесе әдепкі (lbl::opts)
	$o = lbl::opts($R, $pl_opt);
	$t = $o['t']; $a4 = $t === 'a4';
	if (isset($_COOKIE['lb_set'])) setcookie('lb_set', '', ['expires' => 1, 'path' => '/products/']); // ескі cookie (тек /products/) — енді бүкіл сайтқа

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
	$test = !empty($R['test']) && !$rows; if ($test) $rows = [lbl::sample()]; // принтерді тексеру: бір тест жапсырма, басу терезесі өзі ашылады
	$total = array_sum(array_column($rows, 'n'));
	$cname = trim(strip_tags((string)@stk::row("select name from company where id = ?", [$cmp])['name']));
	$no_code = array_column(array_filter($rows, function ($r) { return $r['code'] === ''; }), 'id');
	$today = date('d.m.Y');

	list($W, $H) = lbl::dims($t);

	// ?bare=1 — тек жапсырмалар (мәзірсіз): тауар ішіндегі «Жапсырма басу» терезесінің iframe-і (assets/js/products/label_pop.js).
	// window.LB — терезеге қазіргі баптау мен сан. Басу: iframe.contentWindow.print() (@page осы құжаттан алынады)
	if (!empty($R['bare'])) {
		header('Cache-Control: no-store');
		$ok = $total && $total <= LB_MAX;
		$info = ['o' => $o, 'total' => $total, 'ok' => (bool)$ok, 'no_code' => count($no_code), 'opt' => (bool)$pl_opt, 'w' => $W, 'h' => $H,
			'first' => $rows ? ['name' => $rows[0]['name'], 'code' => $rows[0]['code'], 'price' => pl::money($rows[0]['price']).' ₸'.($rows[0]['kg'] ? '/'.$rows[0]['ul'] : '')] : null, 'items' => count($rows)];
		echo '<!DOCTYPE html><html lang="kk"><head><meta charset="utf-8"><title>Жапсырма</title><style>html,body{margin:0}body{background:#f1f3f0;padding:14px;min-height:100vh;box-sizing:border-box}'
			.'.lb_print{justify-content:center}.lb_msg{font:14px/1.4 Arial,sans-serif;color:#6b716d;text-align:center;padding:30px 10px}'.lbl::css($t).'</style></head><body>'
			.($ok ? lbl::sheet($rows, $o, $cname) : '<div class="lb_msg">'.($total > LB_MAX ? 'Бір рет '.LB_MAX.' жапсырмаға дейін басылады.' : 'Жапсырма жоқ: санын 1 не одан көп етіңіз.').'</div>')
			.'<script>window.LB='.json_encode($info, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP).'</script></body></html>';
		exit;
	}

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
.lb_grid{display:grid;grid-template-columns:minmax(0,1fr) 400px;gap:16px;align-items:start}
.lb_grid.lb_wide{grid-template-columns:minmax(0,1fr)}
.lb_grid .lb_form{margin:0}
.lb_side{position:sticky;top:16px;background:#fff;border:1px solid #e6e8e4;border-radius:16px;padding:16px}
.lb_side_h{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}
.lb_side_h b{font-size:22px;font-variant-numeric:tabular-nums}
.lb_side_h span{display:block;font-size:13px;color:#6b716d}
.lb_prev{overflow:auto;max-height:62vh;padding:16px;background:#f1f3f0;border-radius:12px}
.lb_grid:not(.lb_wide) .lb_print{justify-content:center}
.lb_none{padding:40px 10px;text-align:center;color:#6b716d;font-size:14px}
.lb_hint{font-size:13px;color:#6b716d;margin-top:10px;line-height:1.45}
.lb_h3{font-size:13px;color:#6b716d;padding:0 0 6px}
@media (max-width:1000px){.lb_grid{grid-template-columns:minmax(0,1fr)}.lb_side{position:static;order:-1}}
<?=lbl::css($t)?>
</style>

<div class="bl_c wb_page lb_page" data-csrf="<?=pl::h($pl_csrf)?>">
	<a class="wb_back" href="<?=pl::h($back)?>"><i class="fal fa-arrow-left"></i> <?=($doc ? 'Құжат № '.(int)$doc['number'] : 'Тауарлар')?></a>

	<div class="lb_grid<?=($a4 ? ' lb_wide' : '')?>">
	<form class="wb_box lb_form" method="post" action="/products/labels.php">
		<input type="hidden" name="set" value="1">
		<input type="hidden" name="t" value="<?=pl::h($t)?>">
		<input type="hidden" name="ids" value="<?=pl::h(implode(',', array_filter(array_column($rows, 'id'))))?>">
		<? if ($doc): ?><input type="hidden" name="doc" value="<?=(int)$doc['id']?>"><? endif ?>
		<div class="lb_h3">Өлшемі, мм</div>
		<div class="lb_row2">
			<div class="lb_seg" role="group" aria-label="Жапсырма өлшемі">
				<? foreach (LB_SIZES as $k => $s): ?><button type="submit" name="t" value="<?=$k?>" class="<?=($t === $k ? 'on' : '')?>"><?=$s[0]?>×<?=$s[1]?></button><? endforeach ?>
				<button type="submit" name="t" value="a4" class="<?=($a4 ? 'on' : '')?>">A4 ценник 3×8</button>
			</div>
		</div>
		<div class="lb_h3">Жапсырмада көрінеді</div>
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

	<aside class="lb_side" aria-label="Алдын ала көрініс">
		<div class="lb_side_h">
			<div><b class="lb_total"><?=$total?></b> жапсырма<span><?=($a4 ? 'A4 парақ, 3×8' : $W.'×'.$H.' мм')?></span></div>
			<button type="button" class="wb_btn wb_btn_green lb_go" <?=($total && $total <= LB_MAX ? '' : 'disabled')?>><i class="fal fa-print"></i> Басып шығару</button>
		</div>
		<? if ($total && $total <= LB_MAX): ?>
		<div class="lb_prev"><?=lbl::sheet($rows, $o, $cname)?></div>
		<div class="lb_hint">Басу терезесінде жапсырма принтерін таңдап, қағаз өлшемін <?=($a4 ? 'A4' : $W.'×'.$H.' мм')?>, «Жиектер: жоқ», «Масштаб: 100%» етіңіз. <a href="/printers/">Жапсырма принтері</a></div>
		<? else: ?><div class="lb_prev lb_none">Тауар қосқанда жапсырма осы жерде көрінеді.</div><? endif ?>
	</aside>
	</div>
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

	<?=lbl::print_js('.lb_go', $test)?>
})();
</script>

<? include "../block/footer.php"; ?>
