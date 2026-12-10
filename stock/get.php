<? include "lib.php";

	// Склад бөлімінің сұраныстары (JSON). Өзгертетін сұраныстың бәрі POST + CSRF.
	header('Content-Type: application/json; charset=utf-8');
	function out($ok, $data = []) { exit(json_encode(array_merge(['ok' => $ok], $data), JSON_UNESCAPED_UNICODE)); }
	if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($stk_csrf, (string)@$_POST['csrf'])) out(false, ['msg' => 'Бетті жаңартып, қайта көріңіз']);
	foreach (array_merge($_GET, $_POST) as $v) if (is_string($v) && !mb_check_encoding($v, 'UTF-8')) out(false, ['msg' => 'Мәтін қате (UTF-8 емес)']);

	// Тауар бағасы құжатқа: приемка/оприходование — соңғы сатып алу бағасы, қалғаны — складтағы орташа баға
	$prod_rows = function ($where, $p, $wh, $limit) use ($cmp) {
		$r = stk::all("select p.id, p.name_kz, p.name_ru, p.unit, p.price, p.cost_price, ifnull(b.qty, 0) qty, ifnull(b.cost, 0) cost
			from product p left join stock_balance b on b.product_id = p.id and b.warehouse_id = ".(int)$wh."
			where p.company_id = ? and ifnull(p.arh, 0) = 0 and ifnull(p.is_set, 0) = 0 $where order by p.name_kz limit ".(int)$limit, array_merge([$cmp], $p));
		return array_map(function ($x) { return ['id' => (int)$x['id'], 'name' => stk::pname($x), 'unit' => $x['unit'] ?: 'дана', 'qty' => (float)$x['qty'],
			'cost' => (float)$x['cost'], 'cost_price' => (float)$x['cost_price'], 'price' => (float)$x['price']]; }, $r);
	};
	$wh_ok = function ($id) use ($cmp) { return $id && stk::warehouse($id, $cmp) ? (int)$id : 0; };

	// Штрихкод (сканер) бойынша дәл іздеу: бір тауар не бос тізім
	require_once __DIR__.'/../config/barcode.php';
	if (isset($_GET['scan'])) {
		$code = bc::clean(@$_GET['code']);
		$wh = $wh_ok((int)@$_GET['wh']) ?: stk::wh_default($cmp);
		if ($code === '' || !bc::ok()) out(true, ['list' => []]);
		out(true, ['list' => $prod_rows("and p.id in (select product_id from product_barcode where company_id = ? and barcode = ?)", [$cmp, $code], $wh, 1)]);
	}

	// Тауар іздеу: атауы, артикулы не штрихкоды (дәл штрихкод алдымен)
	if (isset($_GET['search'])) {
		$q = trim((string)@$_GET['q']);
		if (mb_strlen($q) < 2) out(true, ['list' => []]);
		$wh = $wh_ok((int)@$_GET['wh']) ?: stk::wh_default($cmp);
		$lk = '%'.addcslashes($q, '%_').'%'; $w = "p.name_kz like ? or p.name_ru like ?"; $p = [$lk, $lk];
		if (fun::has_col('product', 'article')) { $w .= " or p.article like ?"; $p[] = $lk; }
		if (bc::ok()) { $w .= " or p.id in (select product_id from product_barcode where company_id = ? and barcode like ?)"; $p[] = $cmp; $p[] = $lk; }
		$list = $prod_rows("and ($w)", $p, $wh, 20);
		if (bc::ok() && ($o = bc::owner($cmp, $q))) { // дәл штрихкод иесі тізімнің басында
			usort($list, function ($a, $b) use ($o) { return ($b['id'] == $o['product_id']) <=> ($a['id'] == $o['product_id']); });
		}
		out(true, ['list' => $list]);
	}

	// Түгендеуге барлық тауар
	if (isset($_GET['all'])) {
		$wh = $wh_ok((int)@$_GET['wh']) ?: stk::wh_default($cmp);
		out(true, ['list' => $prod_rows('', [], $wh, 3000)]);
	}

	// Құжатты сақтау (post=1 болса бірден өткізеді)
	if (isset($_GET['save'])) {
		$id = (int)@$_POST['id'];
		$t = (string)@$_POST['type'];
		if ($id) {
			$d = stk::doc($id, $cmp);
			if (!$d) out(false, ['msg' => 'Құжат табылмады']);
			if ((int)$d['status'] === 1) out(false, ['msg' => 'Құжат өткізілген. Алдымен өткізуді болдырмаңыз.']);
			$t = $d['type'];
		}
		if (!isset(stk::DOCS[$t])) out(false, ['msg' => 'Құжат түрі қате']);
		$wh = $wh_ok((int)@$_POST['wh']);
		if (!$wh) out(false, ['msg' => 'Складты таңдаңыз']);
		$wh2 = $t == 'transfer' ? $wh_ok((int)@$_POST['wh2']) : 0;
		if ($t == 'transfer' && (!$wh2 || $wh2 == $wh)) out(false, ['msg' => 'Қай складқа ауыстыратынын таңдаңыз (басқа склад)']);

		$sup = null;
		if (in_array($t, ['receive', 'supplier_return'], true)) {
			$sv = (string)@$_POST['supplier'];
			if ($sv === 'new') {
				$sn = mb_substr(trim((string)@$_POST['supplier_new']), 0, 120);
				if ($sn === '') out(false, ['msg' => 'Жаңа жеткізушінің атын жазыңыз']);
				$ex = stk::row("select id from supplier where company_id = ? and name = ? limit 1", [$cmp, $sn]);
				if ($ex) $sup = (int)$ex['id'];
				else { stk::q("insert into supplier (company_id, name) values (?, ?)", [$cmp, $sn]); $sup = stk::id(); }
			} elseif ((int)$sv) {
				$sup = stk::row("select id from supplier where id = ? and company_id = ?", [(int)$sv, $cmp]) ? (int)$sv : null;
			}
			if ($t == 'supplier_return' && !$sup) out(false, ['msg' => 'Жеткізушіні таңдаңыз']);
		}
		$date = @$_POST['date'] && strtotime($_POST['date']) ? date('Y-m-d', strtotime($_POST['date'])) : date('Y-m-d');
		$doc_no = mb_substr(trim((string)@$_POST['doc_no']), 0, 60);
		$reason = $t == 'writeoff' ? mb_substr(trim((string)@$_POST['reason']), 0, 120) : '';
		$comment = mb_substr(trim((string)@$_POST['comment']), 0, 500);

		// жолдар: тек осы компанияның тауары, бір тауар бір жол (қосылады), сома серверде есептеледі
		$in = json_decode((string)@$_POST['items'], true);
		$rows = [];
		foreach (is_array($in) ? $in : [] as $x) {
			$pid = (int)@$x['pid']; $q = round(stk::num(@$x['qty']), 3); $pr = round(max(0, stk::num(@$x['price'])), 2);
			if (!$pid || $q < 0 || ($q == 0 && $t != 'count')) continue;
			if (isset($rows[$pid])) { $rows[$pid]['qty'] += $q; continue; }
			$rows[$pid] = ['qty' => $q, 'price' => $pr];
		}
		if ($rows) {
			$ids = implode(',', array_map('intval', array_keys($rows)));
			$own = array_column(stk::all("select id from product where company_id = ? and id in ($ids)", [$cmp]), 'id');
			$rows = array_intersect_key($rows, array_flip(array_map('intval', $own)));
		}
		if (!$rows) out(false, ['msg' => 'Тауар қосыңыз']);
		$total = 0;
		foreach ($rows as $pid => $r) $total += round($r['qty'] * $r['price'], 2);

		mysqli_begin_transaction(db::$connect);
		try {
			if ($id) {
				stk::q("update stock_doc set warehouse_id = ?, warehouse_to_id = ?, supplier_id = ?, doc_no = ?, doc_date = ?, reason = ?, comment = ?, total = ?, upd_dt = now() where id = ?",
					[$wh, $wh2 ?: null, $sup, $doc_no, $date, $reason, $comment, $total, $id]);
				stk::q("delete from stock_doc_item where doc_id = ?", [$id]);
			} else {
				$n = stk::row("select ifnull(max(number), 0) + 1 n from stock_doc where company_id = ? and type = ? for update", [$cmp, $t]);
				stk::q("insert into stock_doc (company_id, type, number, warehouse_id, warehouse_to_id, supplier_id, doc_no, doc_date, reason, comment, total, user_id, upd_dt)
					values (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, now())", [$cmp, $t, (int)$n['n'], $wh, $wh2 ?: null, $sup, $doc_no, $date, $reason, $comment, $total, (int)$user_id]);
				$id = stk::id();
			}
			foreach ($rows as $pid => $r)
				stk::q("insert into stock_doc_item (doc_id, product_id, qty, price, sum) values (?, ?, ?, ?, ?)", [$id, $pid, $r['qty'], $r['price'], round($r['qty'] * $r['price'], 2)]);
			mysqli_commit(db::$connect);
		} catch (Throwable $e) { mysqli_rollback(db::$connect); error_log('stock save: '.$e->getMessage()); out(false, ['msg' => 'Сақталмады, қайта көріңіз']); }

		if ((int)@$_POST['post']) {
			$err = stk::post($id, $cmp, (int)$user_id);
			if ($err) out(false, ['msg' => $err, 'id' => $id]);
		}
		out(true, ['id' => $id]);
	}

	// Жобаны өшіру
	if (isset($_GET['remove'])) {
		$d = stk::doc((int)@$_POST['id'], $cmp);
		if (!$d) out(false, ['msg' => 'Құжат табылмады']);
		if ((int)$d['status'] === 1) out(false, ['msg' => 'Өткізілген құжат өшірілмейді. Алдымен өткізуді болдырмаңыз.']);
		stk::q("delete from stock_doc_item where doc_id = ?", [(int)$d['id']]);
		stk::q("delete from stock_doc where id = ? and status = 0", [(int)$d['id']]);
		out(true, ['url' => '/stock/docs.php?t='.$d['type']]);
	}

	// Өткізуді болдырмау
	if (isset($_GET['unpost'])) {
		$err = stk::unpost((int)@$_POST['id'], $cmp, (int)$user_id);
		$err ? out(false, ['msg' => $err]) : out(true);
	}

	// Ең аз қалдық (аз қалғандар ескертуі)
	if (isset($_GET['min'])) {
		$v = max(0, round(stk::num(@$_POST['v']), 3));
		stk::q("update product set stock_min = ? where id = ? and company_id = ?", [$v, (int)@$_POST['id'], $cmp]);
		out(true);
	}

	// Склад: қосу / өзгерту
	if (isset($_GET['wh_save'])) {
		$id = (int)@$_POST['id'];
		$name = mb_substr(trim((string)@$_POST['name']), 0, 120);
		if ($name === '') out(false, ['msg' => 'Складтың атын жазыңыз']);
		$br = (int)@$_POST['br'];
		if ($br && !stk::row("select id from company_branch where id = ? and company_id = ?", [$br, $cmp])) $br = 0;
		$def = (int)@$_POST['def'] ? 1 : 0;
		if ($id && !stk::warehouse($id, $cmp)) out(false, ['msg' => 'Склад табылмады']);
		// 037: точкалар өз складын таңдайды (company_branch.warehouse_id). Негізгі склад — компанияда біреу
		if (isset($_POST['pts']) && stk::row("SHOW COLUMNS FROM company_branch LIKE 'warehouse_id'")) {
			if ($id) stk::q("update stock_warehouse set name = ?, is_default = ? where id = ?", [$name, $def, $id]);
			else { stk::q("insert into stock_warehouse (company_id, branch_id, name, is_default) values (?, null, ?, ?)", [$cmp, $name, $def]); $id = stk::id(); }
			if ($def) stk::q("update stock_warehouse set is_default = 0 where company_id = ? and id <> ?", [$cmp, $id]);
			$ids = array_filter(array_map('intval', explode(',', (string)$_POST['pts'])));
			foreach (stk::all("select id, warehouse_id from company_branch where company_id = ?", [$cmp]) as $b) {
				if (in_array((int)$b['id'], $ids, true)) stk::q("update company_branch set warehouse_id = ? where id = ?", [$id, $b['id']]);
				elseif ((int)$b['warehouse_id'] === $id) stk::q("update company_branch set warehouse_id = null where id = ?", [$b['id']]);
			}
			out(true, ['id' => $id]);
		}
		if ($id) stk::q("update stock_warehouse set name = ?, branch_id = ?, is_default = ? where id = ?", [$name, $br ?: null, $def, $id]);
		else { stk::q("insert into stock_warehouse (company_id, branch_id, name, is_default) values (?, ?, ?, ?)", [$cmp, $br ?: null, $name, $def]); $id = stk::id(); }
		// бір точкада бір әдепкі склад
		if ($def) stk::q("update stock_warehouse set is_default = 0 where company_id = ? and id <> ? and ".($br ? "branch_id = ".(int)$br : "branch_id is null"), [$cmp, $id]);
		out(true, ['id' => $id]);
	}

	// Склад: архив
	if (isset($_GET['wh_arch'])) {
		$id = (int)@$_POST['id']; $v = (int)@$_POST['v'] ? 1 : 0;
		if (!stk::warehouse($id, $cmp)) out(false, ['msg' => 'Склад табылмады']);
		if ($v && stk::row("select 1 from stock_balance where warehouse_id = ? and qty <> 0 limit 1", [$id])) out(false, ['msg' => 'Складта қалдық бар. Алдымен ауыстырыңыз не есептен шығарыңыз.']);
		if ($v && !stk::row("select id from stock_warehouse where company_id = ? and archive = 0 and id <> ? limit 1", [$cmp, $id])) out(false, ['msg' => 'Соңғы складты архивке жіберуге болмайды']);
		stk::q("update stock_warehouse set archive = ?, is_default = if(? = 1, 0, is_default) where id = ?", [$v, $v, $id]);
		out(true);
	}

	// Жеткізуші: қосу / өзгерту
	if (isset($_GET['supplier_save'])) {
		$id = (int)@$_POST['id'];
		$name = mb_substr(trim((string)@$_POST['name']), 0, 120);
		$phone = mb_substr(trim((string)@$_POST['phone']), 0, 60);
		$note = mb_substr(trim((string)@$_POST['note']), 0, 250);
		if ($name === '') out(false, ['msg' => 'Атын жазыңыз']);
		if ($id && !stk::row("select id from supplier where id = ? and company_id = ?", [$id, $cmp])) out(false, ['msg' => 'Жеткізуші табылмады']);
		if ($id) stk::q("update supplier set name = ?, phone = ?, note = ?, upd_dt = now() where id = ? and company_id = ?", [$name, $phone, $note, $id, $cmp]);
		else stk::q("insert into supplier (company_id, name, phone, note) values (?, ?, ?, ?)", [$cmp, $name, $phone, $note]);
		out(true);
	}

	// Жеткізуші: архивке жіберу / қайтару
	if (isset($_GET['supplier_arch'])) {
		$id = (int)@$_POST['id']; $v = (int)@$_POST['v'] ? 1 : 0;
		stk::q("update supplier set archive = ?, upd_dt = now() where id = ? and company_id = ?", [$v, $id, $cmp]);
		out(true);
	}

	out(false, ['msg' => 'Белгісіз сұраныс']);
