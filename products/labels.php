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
		else $note = sprintf(t::w('No product found for «%s»', '«%s» бойынша тауар табылмады'), $add);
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
		echo '<!DOCTYPE html><html lang="kk"><head><meta charset="utf-8"><title>'.t::h('lb:Label', 'Жапсырма').'</title><style>html,body{margin:0}body{background:#f1f3f0;padding:14px;min-height:100vh;box-sizing:border-box}'
			.'.lb_print{justify-content:center}.lb_msg{font:14px/1.4 Arial,sans-serif;color:#6b716d;text-align:center;padding:30px 10px}'.lbl::css($t).'</style></head><body>'
			.($ok ? lbl::sheet($rows, $o, $cname) : '<div class="lb_msg">'.($total > LB_MAX ? t::h('lb:too_many', 'Бір рет 2000 жапсырмаға дейін басылады, санын азайтыңыз.') : t::h('No labels: set the quantity to 1 or more.', 'Жапсырма жоқ: санын 1 не одан көп етіңіз.')).'</div>')
			.'<script>window.LB='.json_encode($info, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP).'</script></body></html>';
		exit;
	}

	$menu_name = 'products';
	$pod_menu_name = 'labels';
	$page_name = t::w('Print labels', 'Жапсырма басу');
	$css = ['stock'];
	$js = [];
	$back = $doc ? '/stock/doc.php?id='.(int)$doc['id'] : '/products/';
	$LV = ['action' => '/products/labels.php', 'opt' => $pl_opt, 'doc' => $doc ? (int)$doc['id'] : 0, 'no_code' => $no_code,
		'gen' => bc::ok() ? '/products/act.php?gen_bulk' : '', 'csrf' => $pl_csrf, 'nm' => function ($p) { return pl::name($p); }];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page lb_page">
	<div class="lb_top"><? // «Жапсырма принтері» мәзірде бөлек емес, осы беттің ішінде (иесі, 2026-12-09) ?>
		<a class="wb_back" href="<?=pl::h($back)?>"><i class="fal fa-arrow-left"></i> <?=($doc ? t::h('Document', 'Құжат').' № '.(int)$doc['number'] : t::h('Goods', 'Тауарлар'))?></a>
		<a class="lb_prn" href="/printers/" title="<?=pl::h(t::w('Label printer', 'Жапсырма принтері'))?>"><i class="fal fa-print"></i><span><?=t::w('Label printer', 'Жапсырма принтері')?></span></a>
	</div>
	<style>.lb_top{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.lb_top .wb_back{margin:4px 0 12px}
	.lb_prn{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 14px;margin:0 0 12px;border:1px solid #d6dbd8;border-radius:10px;background:#fff;color:#1c1f1d;font-weight:600;text-decoration:none}
	.lb_prn:hover{border-color:#0c8f59;color:#0c8f59}.lb_prn i{font-size:18px}
	@media (max-width:600px){.lb_prn span{display:none}.lb_prn{width:44px;justify-content:center;padding:0}}</style>
	<? include __DIR__.'/../config/label_view.php'; // бет көрінісі кассадағы labels/ бетімен ортақ ?>
</div>

<? include "../block/footer.php"; ?>
