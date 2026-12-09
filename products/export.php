<? include "plib.php";

	// Тауарлар экспорты: тізімдегі сүзгімен (q, cat, arh) CSV. Excel дұрыс ашады: UTF-8 BOM, «;».
	// Бағандар импорттағыдай (қайта импорттауға болады); «Қалдық» импортта ескерілмейді — қалдық екі есе кірмейді.
	$q = trim((string)@$_GET['q']);
	$cat = isset($_GET['cat']) && $_GET['cat'] !== '' ? (string)(int)$_GET['cat'] : '';
	$arh = (int)@$_GET['arh'] ? 1 : 0;

	// Excel формуласы болып ашылмасын (=, +, -, @); ұзын сан кодтар (штрихкод) мәтін болып қалсын
	$txt = function ($v) { $v = (string)$v; return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v; };
	$code = function ($v) { $v = (string)$v; return preg_match('/^\d{6,}$/', $v) ? '="'.$v.'"' : $v; };
	$n = function ($v) { $v = round((float)$v, 3); return $v == (int)$v ? (string)(int)$v : str_replace('.', ',', (string)$v); };

	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename="tauarlar_'.date('Y-m-d').'.csv"');
	header('Cache-Control: no-store');
	$o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
	$head = [t::w('k:Атауы', 'Атауы'), t::w('k:Санат', 'Санат'), t::w('k:Штрихкод', 'Штрихкод'), t::w('k:Артикул', 'Артикул'), t::w('k:Өлшем', 'Өлшем'), t::w('k:Сатып алу бағасы', 'Сатып алу бағасы'), t::w('k:Сату бағасы', 'Сату бағасы')];
	if ($pl_opt) $head[] = t::w('k:Көтерме баға', 'Көтерме баға');
	$head[] = t::w('k:Қалдық', 'Қалдық');
	fputcsv($o, $head, ';');
	for ($off = 0; ; $off += 1000) {
		$rows = pl::rows($cmp, $q, $cat, $arh, $off, 1000);
		foreach ($rows as $r) {
			$bcs = trim((string)$r['bcs']);
			$line = [$txt(pl::name($r)), $txt(trim((string)($r['cat_kz'] ?: $r['cat_ru']))), strpos($bcs, ',') === false ? $code($bcs) : $bcs, $code($txt($r['article'])), pl::unit($r['unit']),
				$n($r['cost_price']), $n($r['price'])];
			if ($pl_opt) $line[] = $r['opt_price'] === null ? '' : $n($r['opt_price']);
			$line[] = (int)$r['is_set'] ? '' : $n($r['qty']);
			fputcsv($o, $line, ';');
		}
		if (count($rows) < 1000) break;
	}
	fclose($o);
