<? include "plib.php";

	// Тауар базасының сұраныстары (JSON). Өзгертетіннің бәрі POST + CSRF.
	header('Content-Type: application/json; charset=utf-8');
	function out($ok, $d = []) { exit(json_encode(array_merge(['ok' => $ok], $d), JSON_UNESCAPED_UNICODE)); }
	if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($pl_csrf, (string)@$_POST['csrf'])) out(false, ['msg' => t::w('Reload the page and try again', 'Бетті жаңартып, қайта көріңіз')]);
	foreach (array_merge($_GET, $_POST) as $v) if (is_string($v) && !mb_check_encoding($v, 'UTF-8')) out(false, ['msg' => t::w('Invalid text (not UTF-8)', 'Мәтін қате (UTF-8 емес)')]);
	$own = function ($id) use ($cmp) { return $id > 0 ? stk::row("select * from product where id = ? and company_id = ?", [(int)$id, $cmp]) : null; };

	// Тізім: келесі бет не жаңа сүзгі
	if (isset($_GET['list'])) {
		$q = (string)@$_GET['q']; $cat = (string)@$_GET['cat']; $arh = (int)@$_GET['arh']; $off = max(0, (int)@$_GET['off']);
		$rows = pl::rows($cmp, $q, $cat, $arh, $off);
		$html = ''; foreach ($rows as $r) $html .= pl::row_html($r, $pl_opt);
		$tot = pl::count($cmp, $q, $cat, $arh);
		out(true, ['html' => $html, 'total' => $tot, 'next' => $off + count($rows), 'more' => $off + count($rows) < $tot]);
	}

	// Формаға бір тауар
	if (isset($_GET['one'])) {
		$p = $own((int)@$_GET['id']);
		if (!$p) out(false, ['msg' => t::w('Product not found', 'Тауар табылмады')]);
		out(true, ['p' => ['id' => (int)$p['id'], 'name' => pl::name($p), 'cat' => (int)$p['catalog_id'], 'kg' => pl::is_kg($p['unit']) ? 1 : 0, 'unit' => un::code($p['unit']) ?: 'pc',
			'cost' => (float)$p['cost_price'], 'price' => (int)$p['price'], 'opt' => $pl_opt && $p['opt_price'] !== null ? (int)$p['opt_price'] : '',
			'article' => (string)$p['article'], 'min' => (float)$p['stock_min'], 'img' => pl::img($p),
			'bcs' => array_column(bc::codes($cmp, $p['id']), 'barcode'), 'plu' => isset($p['plu']) ? (string)$p['plu'] : '']]);
	}

	// Штрихкод бос па (формада қосқанда бірден): басқа тауарда болса, сол тауардың аты
	if (isset($_GET['bc_chk'])) {
		$c = bc::clean(@$_GET['code']);
		if ($c === '') out(false, ['msg' => t::w('Invalid barcode: letters and digits only, up to 64 characters', 'Штрихкод дұрыс емес: тек әріп пен сан, ең көбі 64 таңба')]);
		$o = bc::owner($cmp, $c);
		if ($o && $o['product_id'] != (int)@$_GET['id']) out(false, ['msg' => sprintf(t::w('Barcode %s is already on «%s»', 'Штрихкод %s «%s» тауарында бар'), $c, $o['name'])]);
		out(true);
	}

	// Ішкі EAN-13 (2xx): формаға ғана, сақтағанда тексеріледі
	if (isset($_GET['gen'])) {
		$c = bc::gen($cmp);
		$c === '' ? out(false, ['msg' => t::w('Barcode was not created, try again', 'Штрихкод жасалмады, қайта көріңіз')]) : out(true, ['code' => $c]);
	}

	// Сақтау: жаңа (id = 0) не бар тауар
	if (isset($_GET['save'])) {
		$id = (int)@$_POST['id'];
		$p = $id ? $own($id) : null;
		if ($id && !$p) out(false, ['msg' => t::w('Product not found', 'Тауар табылмады')]);
		$name = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)@$_POST['name']))), 0, 250);
		if ($name === '') out(false, ['msg' => t::w('Enter name', 'Атауын жазыңыз'), 'f' => 'name']);
		$num = function ($k, $lbl) { $v = pl::num(@$_POST[$k]); if ($v === false || ($v !== null && $v < 0)) out(false, ['msg' => sprintf(t::w('%s is invalid: positive numbers only', '%s қате: тек оң сан'), $lbl), 'f' => $k]); return $v; };
		$cost = $num('cost', t::w('Purchase price', 'Сатып алу бағасы')); $price = $num('price', t::w('Sale price', 'Сату бағасы')); $min = $num('min', t::w('Minimum stock', 'Ең аз қалдық'));
		$opt = $pl_opt ? $num('opt', t::w('Wholesale price', 'Көтерме баға')) : null;
		$art = bc::art(@$_POST['article']);
		$unit = isset($_POST['unit']) ? un::db(un::parse($_POST['unit']) ?? '') : ((int)@$_POST['kg'] ? 'kg' : null);
		$kg = $unit === 'kg' ? 'kg' : null; // PLU тек кг тауарға
		// санат: бар id не жаңа атау
		$cat = (string)@$_POST['cat'];
		if ($cat === 'new') { $cid = pl::cat_get($cmp, @$_POST['cat_new']); if (!$cid) out(false, ['msg' => t::w('Enter the new category name', 'Жаңа санаттың атын жазыңыз'), 'f' => 'cat_new']); }
		else { $cid = (int)$cat; if ($cid && !stk::row("select id from product_catalog where id = ? and company_id = ?", [$cid, $cmp])) $cid = 0; }
		// штрихкодтар: тазалау, қайталанбау, басқа тауарда жоқ болуы
		$bcs = [];
		foreach ((array)json_decode((string)@$_POST['bcs'], true) as $b) {
			$b = trim((string)$b); if ($b === '') continue;
			$c = bc::clean($b);
			if ($c === '') out(false, ['msg' => sprintf(t::w('Barcode «%s» is invalid: letters and digits only, up to 64 characters', 'Штрихкод «%s» дұрыс емес: тек әріп пен сан, ең көбі 64 таңба'), $b), 'f' => 'bc']);
			if (in_array($c, $bcs, true)) continue;
			$o = bc::owner($cmp, $c);
			if ($o && $o['product_id'] != $id) out(false, ['msg' => sprintf(t::w('Barcode %s is already on «%s»', 'Штрихкод %s «%s» тауарында бар'), $c, $o['name']), 'f' => 'bc', 'code' => $c]);
			$bcs[] = $c;
		}
		if ($bcs && !bc::ok()) out(false, ['msg' => t::w('Barcode table is missing', 'Штрихкод кестесі жоқ')]);
		if ($art !== '' && ($a = stk::row("select id, name_kz, name_ru from product where company_id = ? and article = ? and id <> ? and ifnull(arh, 0) = 0 limit 1", [$cmp, $art, $id])))
			out(false, ['msg' => sprintf(t::w('Article «%s» is already on «%s»', 'Артикул «%s» «%s» тауарында бар'), $art, pl::name($a)), 'f' => 'article']);
		// PLU (таразы коды): тек кг тауарға, сан, компанияда бірегей. Өріс жіберілмесе — өзгермейді
		$plu = false;
		if (bc::has_plu() && isset($_POST['plu'])) {
			$ps = trim((string)$_POST['plu']);
			$wc = bc::wcfg($cmp); $pmax = $wc ? (int)str_repeat('9', max(1, $wc['plu'])) : 999999;
			if ($ps === '' || !$kg) $plu = null;
			elseif (!preg_match('/^\d{1,6}$/', $ps) || (int)$ps < 1 || (int)$ps > $pmax) out(false, ['msg' => sprintf(t::w('PLU must be a number from 1 to %d', 'PLU — 1-ден %d-ға дейінгі сан'), $pmax), 'f' => 'plu']);
			else {
				$plu = (int)$ps;
				if ($a = stk::row("select id, name_kz, name_ru from product where company_id = ? and plu = ? and id <> ? limit 1", [$cmp, $plu, $id]))
					out(false, ['msg' => sprintf(t::w('PLU %d is already on «%s»', 'PLU %d «%s» тауарында бар'), $plu, pl::name($a)), 'f' => 'plu']);
			}
		}
		if (!$id && class_exists('plan', false) && plan::lim_full('dish', (int)stk::row("select count(*) n from product where company_id = ? and ifnull(arh, 0) = 0", [$cmp])['n']))
			out(false, ['msg' => sprintf(t::w('Plan limit: %d products. Change the plan', 'Тариф лимиті: %d тауар. Тарифті ауыстырыңыз'), plan::lim('dish'))]);

		mysqli_begin_transaction(db::$connect);
		try {
			if (!$id) {
				stk::q("insert into product (company_id, name_kz, name_ru, branch_id) values (?, ?, ?, ?)", [$cmp, $name, $name, null]);
				$id = stk::id();
			} elseif (pl::name($p) !== $name) { // атауы өзгерсе ғана (ескі белгілеу сақталады)
				$same = fun::name_text((string)$p['name_ru']) === fun::name_text((string)$p['name_kz']) || trim((string)$p['name_ru']) === '';
				stk::q("update product set name_kz = ?".($same ? ", name_ru = ?" : "")." where id = ?", $same ? [$name, $name, $id] : [$name, $id]);
			}
			stk::q("update product set catalog_id = ?, unit = ?, cost_price = ?, price = ?, article = ?, stock_min = ?, upd_dt = now() where id = ? and company_id = ?",
				[$cid ?: null, $unit, round((float)$cost, 2), (string)(int)round((float)$price), $art !== '' ? $art : null, round((float)$min, 3), $id, $cmp]);
			if ($pl_opt) stk::q("update product set opt_price = ? where id = ?", [$opt === null ? null : (int)round($opt), $id]);
			if ($plu !== false) stk::q("update product set plu = ? where id = ?", [$plu, $id]);
			if (bc::ok()) {
				$have = array_column(bc::codes($cmp, $id), 'barcode', 'id');
				foreach ($have as $bid => $c) if (!in_array($c, $bcs, true)) stk::q("delete from product_barcode where id = ? and company_id = ?", [(int)$bid, $cmp]);
				foreach ($bcs as $c) if (!in_array($c, $have, true)) stk::q("insert into product_barcode (company_id, product_id, barcode) values (?, ?, ?)", [$cmp, $id, $c]);
			}
			mysqli_commit(db::$connect);
		} catch (Throwable $e) { mysqli_rollback(db::$connect); error_log('products save: '.$e->getMessage()); out(false, ['msg' => t::w('Not saved (the barcode may have been added at the same time), try again', 'Сақталмады (штрихкод бір мезгілде қосылған болуы мүмкін), қайта көріңіз')]); }
		out(true, ['id' => $id, 'cat' => $cid]);
	}

	// Архив: v = 1 жіберу, 0 қайтару
	if (isset($_GET['arh'])) {
		$p = $own((int)@$_POST['id']);
		if (!$p) out(false, ['msg' => t::w('Product not found', 'Тауар табылмады')]);
		stk::q("update product set arh = ? where id = ? and company_id = ?", [(int)@$_POST['v'] ? 1 : 0, (int)$p['id'], $cmp]);
		out(true);
	}

	// Штрихкоды жоқ тауарларға ішкі EAN-13: ids (таңдалғандар) не all = 1 (сатылымдағы барлығы)
	if (isset($_GET['gen_bulk'])) {
		if (!bc::ok()) out(false, ['msg' => t::w('Barcode table is missing', 'Штрихкод кестесі жоқ')]);
		$all = (int)@$_POST['all'] === 1;
		$ids = array_values(array_unique(array_filter(array_map('intval', (array)json_decode((string)@$_POST['ids'], true)))));
		if (!$all && !$ids) out(false, ['msg' => t::w('Choose products', 'Тауар таңдаңыз')]);
		if (count($ids) > 5000) out(false, ['msg' => t::w('Too many products (up to 5000)', 'Тым көп тауар (5000-ға дейін)')]);
		$sq = "select p.id from product p where p.company_id = ? and not exists (select 1 from product_barcode b where b.company_id = p.company_id and b.product_id = p.id)";
		$todo = $all ? stk::all($sq." and ifnull(p.arh, 0) = 0 order by p.id limit 5000", [$cmp]) : stk::all($sq." and p.id in (".implode(',', $ids).") order by p.id", [$cmp]);
		$n = 0;
		foreach ($todo as $r) {
			$c = bc::gen($cmp);
			if ($c !== '' && bc::add($cmp, (int)$r['id'], $c)['ok']) $n++;
		}
		out(true, ['n' => $n, 'skip' => $all ? 0 : count($ids) - count($todo)]);
	}

	// Топтап өзгерту: санат, баға орнату, баға % не сомаға
	if (isset($_GET['bulk'])) {
		$ids = array_values(array_unique(array_filter(array_map('intval', (array)json_decode((string)@$_POST['ids'], true)))));
		if (!$ids) out(false, ['msg' => t::w('Choose products', 'Тауар таңдаңыз')]);
		if (count($ids) > 5000) out(false, ['msg' => t::w('Too many products (up to 5000)', 'Тым көп тауар (5000-ға дейін)')]);
		$in = implode(',', $ids); $op = (string)@$_POST['op'];
		$fields = ['price' => 'price', 'cost' => 'cost_price'] + ($pl_opt ? ['opt' => 'opt_price'] : []);
		if ($op === 'cat') {
			$cat = (string)@$_POST['cat'];
			$cid = $cat === 'new' ? pl::cat_get($cmp, @$_POST['cat_new']) : (int)$cat;
			if ($cat === 'new' && !$cid) out(false, ['msg' => t::w('Enter the new category name', 'Жаңа санаттың атын жазыңыз')]);
			if ($cid && !stk::row("select id from product_catalog where id = ? and company_id = ?", [$cid, $cmp])) out(false, ['msg' => t::w('Category not found', 'Санат табылмады')]);
			stk::q("update product set catalog_id = ? where company_id = ? and id in ($in)", [$cid ?: null, $cmp]);
		} elseif (in_array($op, ['set', 'pct', 'amt'], true)) {
			$f = $fields[(string)@$_POST['field']] ?? '';
			if ($f === '') out(false, ['msg' => t::w('Choose which price to change', 'Қай бағаны өзгертетінін таңдаңыз')]);
			$v = pl::num(@$_POST['v']);
			if ($v === null || $v === false) out(false, ['msg' => t::w('Enter the value as a number', 'Мәнін сан етіп жазыңыз')]);
			if ($op === 'set' && $v < 0) out(false, ['msg' => t::w('Price cannot be negative', 'Баға теріс болмайды')]);
			if ($op === 'pct' && $v <= -100) out(false, ['msg' => t::w('Percent must be greater than −100', 'Пайыз −100-ден үлкен болуы керек')]);
			$dec = $f === 'cost_price' ? 2 : 0;
			$cur = "ifnull(cast($f as decimal(14,2)), 0)";
			$expr = $op === 'set' ? '?' : ($op === 'pct' ? "greatest(0, round($cur * (1 + ? / 100), $dec))" : "greatest(0, round($cur + ?, $dec))");
			$val = $op === 'set' ? round($v, $dec) : (float)$v;
			// көтерме бағасы жоқ тауарға % / сома қолданылмайды
			$skip = $f === 'opt_price' && $op !== 'set' ? " and opt_price is not null" : '';
			stk::q("update product set $f = $expr where company_id = ? and id in ($in)$skip", [$val, $cmp]);
		} elseif ($op === 'arh') {
			stk::q("update product set arh = 1 where company_id = ? and id in ($in)", [$cmp]);
		} else out(false, ['msg' => t::w('Choose an action', 'Әрекетті таңдаңыз')]);
		out(true, ['n' => count($ids)]);
	}

	out(false, ['msg' => t::w('Unknown request', 'Белгісіз сұраныс')]);
