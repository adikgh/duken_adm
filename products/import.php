<? include "plib.php";

	// Тауар импорты: .xlsx не .csv → алдын ала қарау (жаңа / жаңарады / қате) → импорт → есеп.
	// Сәйкестік: алдымен штрихкод, сосын артикул. Саны — бір «Оприходование» құжатымен складқа кіріс (stk::post), stock_balance-қа тікелей жазылмайды.
	// Тек жай PHP: xlsx — ZipArchive + SimpleXML (sharedStrings + бірінші парақ), csv — ; , не таб, UTF-8 (BOM-мен не онсыз), cp1251, UTF-16.
	const PLI_MAX_ROWS = 5000;
	const PLI_MAX_SIZE = 5 * 1024 * 1024;
	$cols = ['name' => 'Атауы', 'cat' => 'Санат', 'bc' => 'Штрихкод', 'art' => 'Артикул', 'unit' => 'Өлшем', 'cost' => 'Сатып алу бағасы', 'price' => 'Сату бағасы', 'opt' => 'Көтерме баға', 'qty' => 'Саны'];
	if (!$pl_opt) unset($cols['opt']);

	// Үлгі: тақырып + мысал жолдар (Excel ашады: UTF-8 BOM, ;)
	if (isset($_GET['tpl'])) {
		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename="tauar_import_ulgi.csv"');
		$ex = [
			['Қолдың құрты', 'Сүт өнімдері', '', '', 'дана', '3040', '3800', '3500', '20'],
			['Қызыл ірімшік', 'Сүт өнімдері', '', '', 'кг', '2400', '3000', '2400', '15'],
			['Өскемен балы 1 л', 'Тәттілер және бал', '', '', 'дана', '2000', '2500', '2100', '10'],
		];
		$o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
		fputcsv($o, array_values($cols), ';');
		foreach ($ex as $r) { if (!$pl_opt) array_splice($r, 7, 1); fputcsv($o, $r, ';'); }
		fclose($o); exit;
	}

	// ---- файл оқу ----
	function pli_csv($path) {
		$s = (string)file_get_contents($path);
		if (strncmp($s, "\xFF\xFE", 2) === 0) $s = mb_convert_encoding(substr($s, 2), 'UTF-8', 'UTF-16LE');
		elseif (strncmp($s, "\xFE\xFF", 2) === 0) $s = mb_convert_encoding(substr($s, 2), 'UTF-8', 'UTF-16BE');
		else {
			if (strncmp($s, "\xEF\xBB\xBF", 3) === 0) $s = substr($s, 3);
			if (!mb_check_encoding($s, 'UTF-8')) $s = (string)@iconv('CP1251', 'UTF-8//IGNORE', $s);
		}
		$first = strtok($s, "\n");
		$cnt = [';' => substr_count($first, ';'), ',' => substr_count($first, ','), "\t" => substr_count($first, "\t")];
		arsort($cnt); $d = key($cnt);
		$h = fopen('php://temp', 'r+'); fwrite($h, $s); rewind($h);
		$rows = [];
		while (($r = fgetcsv($h, 0, $d)) !== false) { $rows[] = $r; if (count($rows) > PLI_MAX_ROWS + 1) break; }
		fclose($h);
		return $rows;
	}
	// xlsx: бірінші парақ. Сан ұяшықтары мәтінге (үлкен штрихкод 4.87E+12 болып кетпейді)
	function pli_xlsx($path, &$err) {
		if (!class_exists('ZipArchive')) { $err = t::w('The server has no zip extension: save the file as CSV', 'Серверде zip кеңейтімі жоқ: файлды CSV етіп сақтаңыз'); return []; }
		$z = new ZipArchive();
		if ($z->open($path) !== true) { $err = t::w('The xlsx file could not be opened', 'xlsx файлы ашылмады'); return []; }
		$xml = function ($n) use ($z) { $s = $z->getFromName($n); return $s === false ? null : @simplexml_load_string($s, 'SimpleXMLElement', LIBXML_NONET); };
		$ss = [];
		if ($x = $xml('xl/sharedStrings.xml')) foreach ($x->si as $si) {
			if (isset($si->t)) $ss[] = (string)$si->t;
			else { $t = ''; foreach ($si->r as $r) $t .= (string)$r->t; $ss[] = $t; }
		}
		$sheet = 'xl/worksheets/sheet1.xml';
		if (($wb = $xml('xl/workbook.xml')) && isset($wb->sheets->sheet[0]) && ($rel = $xml('xl/_rels/workbook.xml.rels'))) {
			$rid = (string)$wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
			foreach ($rel->Relationship as $r) if ((string)$r['Id'] === $rid) { $t = ltrim((string)$r['Target'], '/'); $sheet = strpos($t, 'xl/') === 0 ? $t : 'xl/'.$t; }
		}
		$sx = $xml($sheet);
		$z->close();
		if (!$sx || !isset($sx->sheetData)) { $err = t::w('No sheet found in the xlsx', 'xlsx ішінде парақ табылмады'); return []; }
		$rows = [];
		foreach ($sx->sheetData->row as $row) {
			$r = []; $i = 0;
			foreach ($row->c as $c) {
				if (preg_match('/^([A-Z]+)/', (string)$c['r'], $m)) { $i = 0; foreach (str_split($m[1]) as $ch) $i = $i * 26 + ord($ch) - 64; $i--; }
				$t = (string)$c['t']; $v = isset($c->v) ? (string)$c->v : '';
				if ($t === 's') $v = $ss[(int)$v] ?? '';
				elseif ($t === 'inlineStr') { $v = isset($c->is->t) ? (string)$c->is->t : ''; if (isset($c->is->r)) foreach ($c->is->r as $q) $v .= (string)$q->t; }
				elseif ($t === 'b') $v = $v ? '1' : '0';
				elseif ($t !== 'str' && is_numeric($v)) { $f = (float)$v; $v = floor($f) == $f && abs($f) < 1e15 ? sprintf('%.0f', $f) : rtrim(rtrim(sprintf('%.6F', $f), '0'), '.'); }
				$r[$i++] = $v;
			}
			if ($r) { $mx = max(array_keys($r)); $rows[] = array_replace(array_fill(0, $mx + 1, ''), $r); }
			if (count($rows) > PLI_MAX_ROWS + 1) break;
		}
		return $rows;
	}
	// Тақырыптан бағандар: кілт => баған нөмірі
	function pli_map($head, &$skip) {
		$al = [
			'opt' => ['көтерме баға', 'көтерме бағасы', 'көтерме', 'оптовая цена', 'опт', 'оптом', 'wholesale', 'wholesale price', 'opt price'],
			'cost' => ['сатып алу бағасы', 'сатып алу', 'закупочная цена', 'цена закупки', 'закуп', 'закупка', 'себестоимость', 'cost', 'purchase price'],
			'price' => ['сату бағасы', 'баға', 'бағасы', 'цена', 'цена продажи', 'розничная цена', 'price', 'sell price', 'retail price'],
			'bc' => ['штрихкод', 'штрихкодтар', 'штрих код', 'штрихкоды', 'barcode', 'barcodes', 'ean'],
			'art' => ['артикул', 'article', 'sku', 'код товара'],
			'unit' => ['өлшем', 'өлшемі', 'өлшем бірлігі', 'ед изм', 'единица', 'единица измерения', 'unit'],
			'qty' => ['саны', 'кіріс', 'кіріс саны', 'количество', 'кол во', 'qty', 'quantity'],
			'cat' => ['санат', 'санаты', 'категория', 'каталог', 'группа', 'category'],
			'name' => ['атауы', 'атау', 'аты', 'тауар', 'тауар атауы', 'наименование', 'название', 'товар', 'name', 'product'],
		];
		$map = []; $skip = [];
		foreach ($head as $i => $h) {
			$n = trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower((string)$h))));
			if ($n === '') continue;
			$k = null;
			foreach ($al as $key => $list) if (in_array($n, $list, true)) { $k = $key; break; }
			if (!$k) foreach ($al as $key => $list) { foreach ($list as $a) if (mb_strlen($a) >= 4 && mb_strpos($n, $a) === 0) { $k = $key; break 2; } }
			if ($k && !isset($map[$k])) $map[$k] = $i; else $skip[] = trim((string)$h);
		}
		return $map;
	}
	// Ұяшық мәні: ="..." (Excel мәтіні) алынады
	function pli_cell($r, $map, $k) {
		if (!isset($map[$k])) return '';
		$v = trim(str_replace("\xc2\xa0", ' ', (string)($r[$map[$k]] ?? '')));
		if (preg_match('/^="(.*)"$/s', $v, $m)) $v = trim($m[1]);
		return $v;
	}

	// ---- тексеру: әр жол new / upd / err (базаның қазіргі күйімен) ----
	function pli_check($cmp, $raw, $map, $opt) {
		$out = []; $seen_bc = []; $seen_art = []; $seen_pid = [];
		foreach ($raw as $n => $r) {
			$e = []; $c = function ($k) use ($r, $map) { return pli_cell($r, $map, $k); };
			$x = ['n' => $n, 'name' => mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($c('name')))), 0, 250), 'cat' => mb_substr(trim(strip_tags($c('cat'))), 0, 120),
				'art' => bc::art($c('art')), 'bcs' => [], 'unit' => null, 'pid' => 0, 'pname' => ''];
			if ($x['name'] === '') $e[] = t::w('No name', 'Атауы жоқ');
			foreach (['cost' => t::w('Purchase price', 'Сатып алу бағасы'), 'price' => t::w('Sale price', 'Сату бағасы'), 'opt' => t::w('Wholesale price', 'Көтерме баға'), 'qty' => t::w('Quantity', 'Саны')] as $k => $l) {
				if ($k === 'opt' && !$opt) { $x[$k] = null; continue; }
				$v = pl::num($c($k));
				if ($v === false || ($v !== null && $v < 0)) { $e[] = sprintf(t::w('%s is invalid: «%s»', '%s қате: «%s»'), $l, $c($k)); $v = null; }
				$x[$k] = $v;
			}
			$u = mb_strtolower(trim($c('unit'), " .\t"));
			if ($u !== '') {
				$uc = un::parse($u);
				if ($uc === null) $e[] = sprintf(t::w('Invalid unit: «%s» (%s)', 'Өлшем қате: «%s» (%s)'), $c('unit'), implode(', ', array_column(un::LIST, 0)));
				else $x['unit'] = $uc === '' ? 'pc' : $uc;
			}
			foreach (preg_split('/[\s,;]+/u', $c('bc'), -1, PREG_SPLIT_NO_EMPTY) as $b) {
				$b = preg_replace('/\.0+$/', '', $b);
				if (preg_match('/^\d+(\.\d+)?e\+?\d+$/i', $b)) { $e[] = sprintf(t::w('Barcode was damaged by Excel («%s»): make the cell text', 'Штрихкод Excel-де бұзылған («%s»): ұяшықты мәтін етіңіз'), $b); continue; }
				$cl = bc::clean($b);
				if ($cl === '') { $e[] = sprintf(t::w('Invalid barcode: «%s»', 'Штрихкод дұрыс емес: «%s»'), $b); continue; }
				if (isset($seen_bc[$cl])) { $e[] = sprintf(t::w('Barcode %s is also in row %d of the file', 'Штрихкод %s файлда %d-жолда да бар'), $cl, $seen_bc[$cl]); continue; }
				if (!in_array($cl, $x['bcs'], true)) $x['bcs'][] = $cl;
			}
			// сәйкестік: штрихкод, сосын артикул
			$own = [];
			foreach ($x['bcs'] as $b) if ($o = bc::owner($cmp, $b)) $own[$o['product_id']] = $o['name'];
			if (count($own) > 1) $e[] = sprintf(t::w('Barcodes belong to different products: «%s»', 'Штрихкодтар әр тауарда: «%s»'), implode('», «', $own));
			elseif ($own) { $x['pid'] = (int)key($own); $x['pname'] = current($own); }
			if ($x['art'] !== '') {
				if (isset($seen_art[mb_strtolower($x['art'])])) $e[] = sprintf(t::w('Article «%s» is also in row %d of the file', 'Артикул «%s» файлда %d-жолда да бар'), $x['art'], $seen_art[mb_strtolower($x['art'])]);
				$a = stk::row("select id, name_kz, name_ru from product where company_id = ? and article = ? order by ifnull(arh, 0), id limit 1", [(int)$cmp, $x['art']]);
				if ($a && $x['pid'] && (int)$a['id'] !== $x['pid']) $e[] = sprintf(t::w('Article «%s» is on another product: «%s»', 'Артикул «%s» басқа тауарда: «%s»'), $x['art'], pl::name($a));
				elseif ($a && !$x['pid']) { $x['pid'] = (int)$a['id']; $x['pname'] = pl::name($a); }
			}
			// штрихкод пен артикул болмаса: дәл атауы бойынша (тек бір тауар болса), қайта импортта қайталанбасын
			if (!$x['pid'] && !$x['bcs'] && $x['art'] === '' && $x['name'] !== '') {
				$nm = stk::all("select id, name_kz, name_ru from product where company_id = ? and ifnull(arh, 0) = 0 and (name_kz = ? or name_ru = ?) limit 2", [(int)$cmp, $x['name'], $x['name']]);
				if (count($nm) === 1) { $x['pid'] = (int)$nm[0]['id']; $x['pname'] = pl::name($nm[0]); }
			}
			if ($x['pid'] && isset($seen_pid[$x['pid']])) $e[] = sprintf(t::w('This product is also in row %d of the file', 'Бұл тауар файлда %d-жолда да бар'), $seen_pid[$x['pid']]);
			if (!$e) { // тек дұрыс жолдар «бос емес» деп белгіленеді
				foreach ($x['bcs'] as $b) $seen_bc[$b] = $n;
				if ($x['art'] !== '') $seen_art[mb_strtolower($x['art'])] = $n;
				if ($x['pid']) $seen_pid[$x['pid']] = $n;
			}
			$x['st'] = $e ? 'err' : ($x['pid'] ? 'upd' : 'new');
			$x['msg'] = implode('; ', $e);
			$out[] = $x;
		}
		return $out;
	}

	$step = 'upload'; $err = ''; $chk = []; $rep = null; $sk = [];
	$whs = stk::warehouses($cmp);
	if (!$whs) { stk::wh_default($cmp, (int)@$user_right['branch_id']); $whs = stk::warehouses($cmp); }
	$wh_def = stk::wh_default($cmp, (int)@$user_right['branch_id']);

	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		if (!hash_equals($pl_csrf, (string)@$_POST['csrf'])) $err = t::w('Reload the page and try again', 'Бетті жаңартып, қайта көріңіз');
		// 1) файл → алдын ала қарау
		elseif (@$_POST['act'] === 'preview') {
			$f = @$_FILES['file'];
			$ext = strtolower(pathinfo((string)@$f['name'], PATHINFO_EXTENSION));
			if (!$f || !empty($f['error']) || !is_uploaded_file($f['tmp_name'])) $err = t::w('File was not uploaded. Choose it again.', 'Файл жүктелмеді. Қайта таңдаңыз.');
			elseif ($f['size'] > PLI_MAX_SIZE) $err = t::w('File is too big (up to 5 MB)', 'Файл тым үлкен (5 МБ дейін)');
			elseif (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) $err = t::w('Only .xlsx or .csv files (for old .xls, save it as «xlsx» in Excel)', 'Тек .xlsx не .csv файл (ескі .xls болса, Excel-де «xlsx» етіп сақтаңыз)');
			else {
				$rows = $ext === 'xlsx' ? pli_xlsx($f['tmp_name'], $err) : pli_csv($f['tmp_name']);
				$rows = array_values(array_filter($rows, function ($r) { return trim(implode('', array_map('strval', (array)$r))) !== ''; }));
				if (!$err && !$rows) $err = t::w('File is empty', 'Файл бос');
				elseif (!$err) {
					$map = pli_map(array_shift($rows), $sk);
					if (!isset($map['name'])) $err = t::w('The first row must contain column names (at least «Атауы»). Download the template and fill it in the same way.', 'Бірінші жолда баған атаулары болуы керек (кемінде «Атауы»). Үлгіні жүктеп алып, соған қарап толтырыңыз.');
					elseif (!$rows) $err = t::w('No product rows in the file', 'Файлда тауар жолы жоқ');
					elseif (count($rows) > PLI_MAX_ROWS) $err = sprintf(t::w('Too many rows: up to %d rows per file', 'Тым көп жол: бір файлда %d жолға дейін'), PLI_MAX_ROWS);
					else {
						$raw = []; foreach ($rows as $i => $r) $raw[$i + 2] = $r; // Excel жол нөмірі (1 — тақырып)
						$wh = (int)@$_POST['wh']; if (!stk::warehouse($wh, $cmp)) $wh = $wh_def;
						$tok = bin2hex(random_bytes(8));
						$_SESSION['pl_imp'] = ['tok' => $tok, 'raw' => $raw, 'map' => $map, 'skip' => $sk, 'file' => mb_substr(basename((string)$f['name']), 0, 120), 'wh' => $wh, 'gen' => (int)!empty($_POST['gen'])];
						$step = 'preview';
					}
				}
			}
		}
		// 2) импорт (базаның қазіргі күйімен қайта тексеріледі)
		elseif (@$_POST['act'] === 'run') {
			$im = @$_SESSION['pl_imp'];
			if (!$im || !hash_equals((string)$im['tok'], (string)@$_POST['tok'])) $err = t::w('Import is finished or expired. Upload the file again.', 'Импорт аяқталған не ескірген. Файлды қайта жүктеңіз.');
			else {
				unset($_SESSION['pl_imp']); // қайта басылса екі рет жазылмайды
				$chk = pli_check($cmp, $im['raw'], $im['map'], $pl_opt);
				$rep = ['new' => 0, 'upd' => 0, 'skip' => [], 'doc' => 0, 'doc_err' => '', 'gen' => 0, 'file' => $im['file']];
				$lines = []; $cats = [];
				$n_act = (int)stk::row("select count(*) n from product where company_id = ? and ifnull(arh, 0) = 0", [$cmp])['n'];
				mysqli_begin_transaction(db::$connect);
				try {
					foreach ($chk as $x) {
						if ($x['st'] === 'err') { $rep['skip'][] = $x; continue; }
						$cid = null;
						if ($x['cat'] !== '') { $k = mb_strtolower($x['cat']); $cid = $cats[$k] ?? ($cats[$k] = pl::cat_get($cmp, $x['cat'])); }
						$pid = $x['pid'];
						if (!$pid) {
							if (class_exists('plan', false) && plan::lim_full('dish', $n_act)) { $x['msg'] = sprintf(t::w('Plan limit: %d products', 'Тариф лимиті: %d тауар'), plan::lim('dish')); $rep['skip'][] = $x; continue; }
							stk::q("insert into product (company_id, catalog_id, name_kz, name_ru, unit, cost_price, price, article) values (?, ?, ?, ?, ?, ?, ?, ?)",
								[$cmp, $cid, $x['name'], $x['name'], un::db($x['unit']), round((float)$x['cost'], 2), (string)(int)round((float)$x['price']), $x['art'] !== '' ? $x['art'] : null]);
							$pid = stk::id(); $n_act++; $rep['new']++;
							if ($pl_opt && $x['opt'] !== null) stk::q("update product set opt_price = ? where id = ?", [(int)round($x['opt']), $pid]);
							if (!$x['bcs'] && $im['gen'] && bc::ok() && ($g = bc::gen($cmp))) { $x['bcs'][] = $g; $rep['gen']++; }
						} else {
							// бос ұяшық өзгертпейді; архивтегі тауар сатылымға қайтады
							$set = ["arh = 0", "upd_dt = now()"]; $p = [];
							$p0 = stk::row("select name_kz, name_ru from product where id = ?", [$pid]);
							if (pl::name($p0) !== $x['name']) { $set[] = "name_kz = ?"; $p[] = $x['name']; if (fun::name_text((string)$p0['name_ru']) === fun::name_text((string)$p0['name_kz'])) { $set[] = "name_ru = ?"; $p[] = $x['name']; } }
							if ($cid) { $set[] = "catalog_id = ?"; $p[] = $cid; }
							if ($x['unit']) { $set[] = "unit = ?"; $p[] = un::db($x['unit']); }
							if ($x['cost'] !== null) { $set[] = "cost_price = ?"; $p[] = round($x['cost'], 2); }
							if ($x['price'] !== null) { $set[] = "price = ?"; $p[] = (string)(int)round($x['price']); }
							if ($pl_opt && $x['opt'] !== null) { $set[] = "opt_price = ?"; $p[] = (int)round($x['opt']); }
							if ($x['art'] !== '') { $set[] = "article = ?"; $p[] = $x['art']; }
							$p[] = $pid; $p[] = $cmp;
							stk::q("update product set ".implode(', ', $set)." where id = ? and company_id = ?", $p);
							$rep['upd']++;
						}
						foreach ($x['bcs'] as $b) if (!bc::owner($cmp, $b)) stk::q("insert into product_barcode (company_id, product_id, barcode) values (?, ?, ?)", [$cmp, $pid, $b]);
						if ($x['qty'] > 0) {
							$cp = $x['cost'] !== null ? $x['cost'] : (float)stk::row("select cost_price from product where id = ?", [$pid])['cost_price'];
							$lines[$pid] = ['qty' => round($x['qty'], 3), 'price' => round($cp, 2)];
						}
					}
					mysqli_commit(db::$connect);
				} catch (Throwable $e) {
					mysqli_rollback(db::$connect); error_log('products import: '.$e->getMessage());
					$err = t::w('Import failed, nothing was changed. Try again.', 'Импорт сәтсіз аяқталды, ештеңе өзгермеді. Қайта көріңіз.'); $rep = null;
				}
				// бір құжатпен складқа кіріс
				if ($rep && $lines) {
					$wh = stk::warehouse($im['wh'], $cmp) ? (int)$im['wh'] : $wh_def;
					$total = 0; foreach ($lines as $l) $total += round($l['qty'] * $l['price'], 2);
					mysqli_begin_transaction(db::$connect);
					try {
						$nn = stk::row("select ifnull(max(number), 0) + 1 n from stock_doc where company_id = ? and type = 'oprih' for update", [$cmp]);
						stk::q("insert into stock_doc (company_id, type, number, warehouse_id, doc_date, comment, total, user_id, upd_dt) values (?, 'oprih', ?, ?, ?, ?, ?, ?, now())",
							[$cmp, (int)$nn['n'], $wh, date('Y-m-d'), mb_substr('Импорт: '.$im['file'], 0, 500), $total, (int)$user_id]);
						$rep['doc'] = stk::id();
						foreach ($lines as $pid => $l) stk::q("insert into stock_doc_item (doc_id, product_id, qty, price, sum) values (?, ?, ?, ?, ?)", [$rep['doc'], $pid, $l['qty'], $l['price'], round($l['qty'] * $l['price'], 2)]);
						mysqli_commit(db::$connect);
						$rep['doc_err'] = stk::post($rep['doc'], $cmp, (int)$user_id);
						$rep['doc_n'] = (int)$nn['n']; $rep['lines'] = count($lines);
					} catch (Throwable $e) { mysqli_rollback(db::$connect); error_log('products import doc: '.$e->getMessage()); $rep['doc'] = 0; $rep['doc_err'] = t::w('Receipt document was not created', 'Кіріс құжаты жасалмады'); }
				}
				if ($rep) $step = 'report';
			}
		}
	}
	if ($step === 'preview') $chk = pli_check($cmp, $_SESSION['pl_imp']['raw'], $_SESSION['pl_imp']['map'], $pl_opt);
	$cnt = ['new' => 0, 'upd' => 0, 'err' => 0, 'qty' => 0];
	foreach ($chk as $x) { $cnt[$x['st']]++; if ($x['st'] !== 'err' && $x['qty'] > 0) $cnt['qty']++; }
	$stl = ['new' => ['wb_st_ok', t::w('New', 'Жаңа')], 'upd' => ['pli_st_upd', t::w('Will be updated', 'Жаңарады')], 'err' => ['pli_st_err', t::w('Invalid', 'Қате')]];
	$num = function ($v) { return $v === null ? '<span class="wb_small">—</span>' : pl::h(stk::qty($v)); };

	$menu_name = 'products';
	$pod_menu_name = 'main';
	$page_name = t::w('Product import', 'Тауар импорты');
	$css = ['stock', 'products/list'];
	$js = [];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page pli_page">

	<a class="wb_back" href="/products/"><i class="fal fa-arrow-left"></i> <?=t::h('Goods', 'Тауарлар')?></a>

	<? if ($err): ?><div class="wb_box pli_alert"><i class="fal fa-exclamation-triangle"></i> <?=pl::h($err)?></div><? endif ?>

	<? if ($step === 'upload'): ?>
		<form class="wb_box pli_up" method="post" enctype="multipart/form-data" action="/products/import.php">
			<input type="hidden" name="csrf" value="<?=pl::h($pl_csrf)?>">
			<input type="hidden" name="act" value="preview">
			<div class="wb_box_h"><?=t::h('Upload products from an Excel or CSV file', 'Excel не CSV файлдан тауар жүктеу')?></div>
			<ol class="pli_steps">
				<li><a href="/products/import.php?tpl" class="pli_tpl" download><i class="fal fa-download"></i> <?=t::h('Download the template', 'Үлгіні жүктеп алыңыз')?></a> <?=t::h('(CSV, opens in Excel) or prepare your own file.', '(CSV, Excel ашады) не өз файлыңызды дайындаңыз.')?></li>
				<li><?=t::h('Columns:', 'Бағандар:')?> <b><?=pl::h(implode(', ', $cols))?></b>. <?=t::h('The first row is the column names. Separate several barcodes with commas.', 'Бірінші жол — баған атаулары. Бірнеше штрихкодты үтірмен жазыңыз.')?></li>
				<li><?=t::h('An existing product is found by barcode, then by article (if neither — by exact name) and updated. An empty cell keeps the old value.', 'Бар тауар алдымен штрихкод, сосын артикул бойынша (екеуі де жоқ болса — дәл атауы бойынша) табылып, жаңарады. Бос ұяшық бұрынғы мәнді өзгертпейді.')?></li>
				<li><?=t::w('<b>Саны</b> is stock receipt: one «Оприходование» document is created.', '<b>Саны</b> — складқа кіріс: бір «Оприходование» құжаты жасалады.')?></li>
			</ol>
			<div class="wb_grid">
				<label class="wb_fld wb_fld_2"><span class="wb_lbl"><?=t::h('File (.xlsx or .csv, up to 5 MB)', 'Файл (.xlsx не .csv, 5 МБ дейін)')?></span><input class="wb_inp pli_file" type="file" name="file" accept=".xlsx,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required></label>
				<label class="wb_fld"><span class="wb_lbl"><?=t::h('Warehouse for the quantity', 'Саны қай складқа кіреді')?></span>
					<select class="wb_inp" name="wh"><? foreach ($whs as $w): ?><option value="<?=(int)$w['id']?>" <?=($w['id'] == $wh_def ? 'selected' : '')?>><?=pl::h($w['name'])?></option><? endforeach ?></select>
				</label>
			</div>
			<? if (bc::ok()): ?><label class="pli_chk"><input type="checkbox" name="gen" value="1" checked> <?=t::h('Create internal barcodes for new products without one (EAN-13, starts with 2)', 'Штрихкоды жоқ жаңа тауарларға ішкі штрихкод жасау (EAN-13, 2-ден басталады)')?></label><? endif ?>
			<div class="wb_actions"><button type="submit" class="wb_btn wb_btn_green pli_go"><i class="fal fa-eye"></i> <?=t::h('Check', 'Тексеру')?></button></div>
		</form>

	<? elseif ($step === 'preview'): $im = $_SESSION['pl_imp']; ?>
		<div class="wb_cards">
			<div class="wb_card"><div class="wb_card_h"><?=t::h('New product', 'Жаңа тауар')?></div><div class="wb_card_v wb_c_green pli_n_new"><?=$cnt['new']?></div></div>
			<div class="wb_card"><div class="wb_card_h"><?=t::h('Will be updated', 'Жаңарады')?></div><div class="wb_card_v pli_n_upd"><?=$cnt['upd']?></div></div>
			<div class="wb_card"><div class="wb_card_h"><?=t::h('Invalid (skipped)', 'Қате (өткізіледі)')?></div><div class="wb_card_v <?=($cnt['err'] ? 'wb_c_red' : '')?> pli_n_err"><?=$cnt['err']?></div></div>
			<div class="wb_card"><div class="wb_card_h"><?=t::h('Stock receipt', 'Складқа кіріс')?></div><div class="wb_card_v"><?=$cnt['qty']?></div><div class="wb_card_s"><?=t::h('products, in one document', 'тауар, бір құжатпен')?></div></div>
		</div>
		<div class="wb_box">
			<div class="wb_box_h"><div><?=pl::h($im['file'])?> <span class="wb_small"><?=sprintf(t::h('%d rows', '%d жол'), count($chk))?></span></div></div>
			<? if ($im['skip']): ?><div class="wb_small"><?=t::h('Ignored columns:', 'Ескерілмеген бағандар:')?> <?=pl::h(implode(', ', $im['skip']))?></div><? endif ?>
			<? if ($im['gen']): ?><div class="wb_small"><?=t::h('Barcodes will be created for new products without one.', 'Штрихкоды жоқ жаңа тауарларға штрихкод жасалады.')?></div><? endif ?>
			<form method="post" action="/products/import.php" class="wb_actions pli_run_f">
				<input type="hidden" name="csrf" value="<?=pl::h($pl_csrf)?>"><input type="hidden" name="act" value="run"><input type="hidden" name="tok" value="<?=pl::h($im['tok'])?>">
				<button type="submit" class="wb_btn wb_btn_green pli_run" <?=($cnt['new'] + $cnt['upd'] ? '' : 'disabled')?>><i class="far fa-check"></i> <?=sprintf(t::h('Import (%d products)', 'Импорттау (%d тауар)'), $cnt['new'] + $cnt['upd'])?></button>
				<a class="wb_btn wb_btn_light" href="/products/import.php"><?=t::h('Another file', 'Басқа файл')?></a>
			</form>
		</div>
		<div class="wb_box wb_table pli_tbl">
			<div class="wb_tr wb_th">
				<div class="wb_td pli_n"><?=t::h('Row', 'Жол')?></div><div class="wb_td pli_s"><?=t::h('Status', 'Статус')?></div><div class="wb_td wb_td_name"><?=t::h('Name', 'Атауы')?></div><div class="wb_td"><?=t::h('Category', 'Санаты')?></div><div class="wb_td"><?=t::h('Barcode', 'Штрихкод')?></div>
				<div class="wb_td pli_c"><?=t::h('Article', 'Артикул')?></div><div class="wb_td pli_c"><?=t::h('Unit', 'Өлшемі')?></div><div class="wb_td pl_num"><?=t::h('Purchase', 'Сатып алу')?></div><div class="wb_td pl_num"><?=t::h('Sale', 'Сату')?></div><? if ($pl_opt): ?><div class="wb_td pl_num"><?=t::h('Wholesale', 'Көтерме')?></div><? endif ?><div class="wb_td pl_num"><?=t::h('Quantity', 'Саны')?></div>
			</div>
			<? foreach ($chk as $x): ?>
				<div class="wb_tr pli_row pli_<?=$x['st']?>" data-n="<?=(int)$x['n']?>" data-st="<?=$x['st']?>">
					<div class="wb_td pli_n"><?=(int)$x['n']?></div>
					<div class="wb_td pli_s"><span class="wb_st <?=$stl[$x['st']][0]?>"><?=$stl[$x['st']][1]?></span></div>
					<div class="wb_td wb_td_name"><div class="wb_name"><?=($x['name'] !== '' ? pl::h($x['name']) : '<span class="wb_c_red">—</span>')?></div>
						<? if ($x['st'] === 'upd' && $x['pname'] !== $x['name']): ?><div class="wb_small"><?=t::h('was:', 'бұрын:')?> <?=pl::h($x['pname'])?></div><? endif ?>
						<? if ($x['msg'] !== ''): ?><div class="pli_msg"><?=pl::h($x['msg'])?></div><? endif ?></div>
					<div class="wb_td" data-h="<?=t::h('Category', 'Санаты')?>"><?=pl::h($x['cat'])?></div>
					<div class="wb_td pl_bct" data-h="<?=t::h('Barcode', 'Штрихкод')?>"><?=pl::h(implode(', ', $x['bcs']))?></div>
					<div class="wb_td pli_c" data-h="<?=t::h('Article', 'Артикул')?>"><?=pl::h($x['art'])?></div>
					<div class="wb_td pli_c" data-h="<?=t::h('Unit', 'Өлшемі')?>"><?=($x['unit'] ? un::lbl($x['unit']) : '')?></div>
					<div class="wb_td pl_num" data-h="<?=t::h('Purchase', 'Сатып алу')?>"><?=$num($x['cost'])?></div>
					<div class="wb_td pl_num" data-h="<?=t::h('Sale', 'Сату')?>"><?=$num($x['price'])?></div>
					<? if ($pl_opt): ?><div class="wb_td pl_num" data-h="<?=t::h('Wholesale', 'Көтерме')?>"><?=$num($x['opt'])?></div><? endif ?>
					<div class="wb_td pl_num" data-h="<?=t::h('Quantity', 'Саны')?>"><?=$num($x['qty'])?></div>
				</div>
			<? endforeach ?>
		</div>

	<? else: // есеп ?>
		<div class="wb_cards">
			<div class="wb_card"><div class="wb_card_h"><?=t::h('Added', 'Қосылды')?></div><div class="wb_card_v wb_c_green pli_r_new"><?=$rep['new']?></div><? if ($rep['gen']): ?><div class="wb_card_s"><?=sprintf(t::h('%d barcodes created', '%d штрихкод жасалды'), $rep['gen'])?></div><? endif ?></div>
			<div class="wb_card"><div class="wb_card_h"><?=t::h('Updated', 'Жаңартылды')?></div><div class="wb_card_v pli_r_upd"><?=$rep['upd']?></div></div>
			<div class="wb_card"><div class="wb_card_h"><?=t::h('Skipped (invalid)', 'Өткізілді (қате)')?></div><div class="wb_card_v <?=($rep['skip'] ? 'wb_c_red' : '')?> pli_r_skip"><?=count($rep['skip'])?></div></div>
			<? if ($rep['doc']): ?>
				<a class="wb_card wb_card_link pli_doc" href="/stock/doc.php?id=<?=(int)$rep['doc']?>"><div class="wb_card_h"><?=t::h('Stock receipt', 'Складқа кіріс')?></div><div class="wb_card_v">№ <?=(int)$rep['doc_n']?></div><div class="wb_card_s"><?=sprintf(t::h('Stock receipt, %d products', 'Оприходование, %d тауар'), (int)$rep['lines'])?><?=($rep['doc_err'] ? ' · '.pl::h($rep['doc_err']) : '')?></div></a>
			<? else: ?>
				<div class="wb_card"><div class="wb_card_h"><?=t::h('Stock receipt', 'Складқа кіріс')?></div><div class="wb_card_v">—</div><div class="wb_card_s"><?=pl::h($rep['doc_err'] ?: t::w('No quantity', 'Саны жоқ'))?></div></div>
			<? endif ?>
		</div>
		<div class="wb_box">
			<div class="wb_box_h"><div><?=t::h('Import finished:', 'Импорт аяқталды:')?> <?=pl::h($rep['file'])?></div></div>
			<div class="wb_actions">
				<a class="wb_btn wb_btn_green" href="/products/"><?=t::h('Goods list', 'Тауарлар тізімі')?></a>
				<? if ($rep['doc']): ?><a class="wb_btn wb_btn_light" href="/stock/doc.php?id=<?=(int)$rep['doc']?>"><i class="fal fa-file-alt"></i> <?=t::h('Receipt document', 'Кіріс құжаты')?></a><? endif ?>
				<a class="wb_btn wb_btn_light" href="/products/import.php"><?=t::h('Import more', 'Тағы импорт')?></a>
			</div>
		</div>
		<? if ($rep['skip']): ?>
			<div class="wb_box wb_table">
				<div class="wb_box_h"><?=t::h('Skipped rows', 'Өткізілген жолдар')?></div>
				<? foreach ($rep['skip'] as $x): ?>
					<div class="wb_tr pli_row pli_err"><div class="wb_td pli_n"><?=(int)$x['n']?></div><div class="wb_td wb_td_name"><div class="wb_name"><?=pl::h($x['name'] ?: '—')?></div><div class="pli_msg"><?=pl::h($x['msg'])?></div></div></div>
				<? endforeach ?>
			</div>
		<? endif ?>
	<? endif ?>

</div>

<script>
	// бір рет басу: файл жүктелгенше / импорт жүргенше батырма бұғатталады
	document.querySelectorAll('.pli_up, .pli_run_f').forEach(function (f) { f.addEventListener('submit', function () { var b = f.querySelector('[type=submit]'); setTimeout(function () { b.disabled = true; b.classList.add('wb_btn_wait'); }, 0); }); });
</script>

<? include "../block/footer.php"; ?>
