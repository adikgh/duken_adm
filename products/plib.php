<?
	// Тауар базасы (Berik Duken, 2026-12-09): тізім, жылдам форма, топтап өзгерту, импорт, экспорт — ортақ бөлік.
	// Әр файл: include "plib.php"; Сұраныстар дайындалған (stk::q/row/all), CSRF — склад бөлімімен ортақ stk_csrf.
	include_once __DIR__.'/../config/core.php';
	require_once __DIR__.'/../config/stock.php';
	require_once __DIR__.'/../config/barcode.php';
	require_once __DIR__.'/../config/unit.php';

	$pl_ajax = in_array(basename((string)@$_SERVER['SCRIPT_NAME']), ['act.php', 'export.php'], true);
	if (!$user_id || !$company) {
		if ($pl_ajax) { header('Content-Type: application/json; charset=utf-8'); exit(json_encode(['ok' => false, 'msg' => 'Кіру керек'], JSON_UNESCAPED_UNICODE)); }
		header('location: /'); exit;
	}
	$cmp = (int)$company;
	if (empty($_SESSION['stk_csrf'])) $_SESSION['stk_csrf'] = bin2hex(random_bytes(16));
	$pl_csrf = $_SESSION['stk_csrf'];
	// Баға режимі (037, company.price_mode): 0 — бөлшек + көтерме баға (008_opt_price.sql), 1 — әр точкаға бөлек баға (product_branch_price)
	$pl_mode = fun::has_col('company', 'price_mode') ? (int)@mysqli_fetch_assoc(db::query("select price_mode from company where id = '$cmp'"))['price_mode'] : 0;
	$pl_opt = $pl_mode != 1 && fun::has_col('product', 'opt_price');
	$pl_bp = []; // [id => name] — точкалар (тек режим 1, 2+ точка)
	if ($pl_mode == 1 && mysqli_num_rows(db::query("SHOW TABLES LIKE 'product_branch_price'"))) {
		$q = db::query("select id, name from company_branch where company_id = '$cmp' order by number, id");
		while ($q && $b = mysqli_fetch_assoc($q)) $pl_bp[(int)$b['id']] = $b['name'];
		if (count($pl_bp) < 2) $pl_bp = [];
	}

	class pl {
		const PER = 50; // бір беттегі жол саны

		public static function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
		public static function name($r) { return trim(fun::name_text((string)(@$r['name_kz'] ?: @$r['name_ru']))); }
		public static function is_kg($u) { return in_array(mb_strtolower(trim((string)$u)), ['kg', 'кг'], true); }
		public static function unit($u) { return un::lbl($u); }
		// Сан: «1 200,50 ₸» → 1200.5; бос → null; қате → false
		public static function num($v) {
			$s = str_replace(["\xc2\xa0", ' ', '₸', 'тг', 'тенге'], '', mb_strtolower(trim((string)$v)));
			if ($s === '') return null;
			$s = str_replace([',', '−'], ['.', '-'], $s);
			return is_numeric($s) ? (float)$s : false;
		}
		public static function money($v) { return number_format(round((float)$v), 0, '', ' '); }

		// Сүзгі: q — атауы / артикул / штрихкод (дәл штрихкод болса тек сол тауар), cat — санат (0 = санатсыз), arh — архив
		public static function where($cmp, $q, $cat, $arh) {
			$w = "p.company_id = ? and ifnull(p.arh, 0) = ?"; $p = [(int)$cmp, $arh ? 1 : 0];
			if ($cat === '0') $w .= " and (p.catalog_id is null or p.catalog_id not in (select id from product_catalog where company_id = ".(int)$cmp."))";
			elseif ((int)$cat > 0) { $w .= " and p.catalog_id = ?"; $p[] = (int)$cat; }
			$q = trim((string)$q);
			if ($q !== '') {
				$o = bc::ok() && bc::clean($q) !== '' ? bc::owner($cmp, $q) : null;
				if ($o) { $w .= " and p.id = ?"; $p[] = (int)$o['product_id']; }
				else {
					$lk = '%'.addcslashes($q, '%_\\').'%';
					$w .= " and (p.name_kz like ? or p.name_ru like ? or p.article like ?"; array_push($p, $lk, $lk, $lk);
					if (bc::ok()) { $w .= " or p.id in (select product_id from product_barcode where company_id = ? and barcode like ?)"; array_push($p, (int)$cmp, $lk); }
					$w .= ")";
				}
			}
			return [$w, $p];
		}
		public static function count($cmp, $q, $cat, $arh) {
			list($w, $p) = self::where($cmp, $q, $cat, $arh);
			return (int)stk::row("select count(*) n from product p where $w", $p)['n'];
		}
		public static function rows($cmp, $q, $cat, $arh, $off = 0, $lim = self::PER) {
			list($w, $p) = self::where($cmp, $q, $cat, $arh);
			$bc = bc::ok() ? "(select group_concat(barcode order by id separator ', ') from product_barcode x where x.company_id = p.company_id and x.product_id = p.id)" : "''";
			return stk::all("select p.*, c.name_kz cat_kz, c.name_ru cat_ru,
					(select ifnull(sum(b.qty), 0) from stock_balance b where b.company_id = p.company_id and b.product_id = p.id) qty, $bc bcs
				from product p left join product_catalog c on c.id = p.catalog_id and c.company_id = p.company_id
				where $w order by coalesce(nullif(trim(p.name_kz), ''), p.name_ru), p.id limit ".(int)$off.", ".(int)$lim, $p);
		}
		public static function img($r) {
			$i = (string)@$r['img'];
			return $i === '' ? '' : (preg_match('~^https?://~', $i) ? $i : '/assets/uploads/products/'.rawurlencode($i));
		}
		// Тізім жолы (index.php мен act.php?list бірдей)
		public static function row_html($r, $opt) {
			$id = (int)$r['id']; $qty = (float)$r['qty']; $min = (float)$r['stock_min']; $arh = (int)$r['arh'];
			$img = self::img($r); $cat = trim((string)($r['cat_kz'] ?: $r['cat_ru']));
			$qc = $qty < 0 ? 'wb_c_red' : ($min > 0 && $qty <= $min ? 'wb_c_orange' : '');
			$h = '<div class="wb_tr pr_row" data-id="'.$id.'" data-name="'.self::h(mb_strtolower(self::name($r).' '.$r['article'].' '.$r['bcs'])).'">'
				.'<label class="wb_td pl_ck"><input type="checkbox" class="pl_sel" value="'.$id.'" aria-label="Таңдау"></label>'
				.'<div class="wb_td pl_img pph'.($img ? ' pph_on' : '').'" data-id="'.$id.'" title="Фото қосу">'.($img ? '<img class="pph_img" src="'.self::h($img).'" alt="" loading="lazy" onerror="this.parentNode.classList.remove(\'pph_on\');this.remove()">' : '').'<i class="fal fa-camera pph_def"></i></div>'
				.'<div class="wb_td wb_td_name"><a class="wb_name" href="/products/item/?id='.$id.'">'.self::h(self::name($r)).'</a>'
				.(trim((string)$r['article']) !== '' ? '<div class="wb_small ctg_art">Артикул: '.self::h($r['article']).'</div>' : '')
				.(!empty($r['plu']) ? '<div class="wb_small pl_plu">PLU: '.(int)$r['plu'].'</div>' : '').'</div>'
				.'<div class="wb_td pl_cat" data-h="Санат">'.($cat !== '' ? self::h($cat) : '<span class="wb_small">—</span>').'</div>'
				.'<div class="wb_td pl_unit" data-h="Өлшем">'.self::unit($r['unit']).'</div>'
				.'<div class="wb_td pl_num" data-h="Сатып алу">'.((float)$r['cost_price'] > 0 ? self::money($r['cost_price']) : '<span class="wb_small">—</span>').'</div>'
				.'<div class="wb_td pl_num" data-h="Сату"><b>'.((int)$r['price'] ? self::money($r['price']) : '<span class="wb_c_red">0</span>').'</b></div>'
				.($opt ? '<div class="wb_td pl_num" data-h="Көтерме">'.((int)@$r['opt_price'] ? self::money($r['opt_price']) : '<span class="wb_small">—</span>').'</div>' : '')
				.'<div class="wb_td pl_num" data-h="Қалдық">'.((int)@$r['is_set'] ? '<span class="wb_small">жиынтық</span>' : '<b class="'.$qc.'">'.stk::qty($qty).'</b>').'</div>'
				.'<div class="wb_td pl_bc" data-h="Штрихкод">'.(trim((string)$r['bcs']) !== '' ? '<span class="pl_bct">'.self::h($r['bcs']).'</span>' : '<span class="wb_small">—</span>').'</div>'
				.'<div class="wb_td pl_act">'
				.($arh ? '<button type="button" class="wb_ic pl_unarh" data-id="'.$id.'" title="Архивтен шығару"><i class="fal fa-box-open"></i></button>'
					: '<button type="button" class="wb_ic pl_lb1" data-lbpop="'.$id.'" title="Жапсырма басу" aria-label="Жапсырма басу"><i class="fal fa-tags"></i></button><button type="button" class="wb_ic pl_edit" data-id="'.$id.'" title="Өзгерту"><i class="fal fa-pen"></i></button><button type="button" class="wb_ic wb_x pl_arh" data-id="'.$id.'" title="Архивке жіберу"><i class="fal fa-archive"></i></button>')
				.'</div></div>';
			return $h;
		}
		public static function cats($cmp) {
			return stk::all("select id, name_kz, name_ru from product_catalog where company_id = ? and ifnull(arh, 0) = 0 order by number is null, number, name_kz, id", [(int)$cmp]);
		}
		// Санат атауы бойынша (жоқ болса құрады): id
		public static function cat_get($cmp, $name, $create = true) {
			$name = mb_substr(trim(strip_tags((string)$name)), 0, 120);
			if ($name === '') return 0;
			$r = stk::row("select id from product_catalog where company_id = ? and ifnull(arh, 0) = 0 and (name_kz = ? or name_ru = ?) order by id limit 1", [(int)$cmp, $name, $name]);
			if ($r) return (int)$r['id'];
			if (!$create) return 0;
			// касса тек type = 'main' санаттарын көрсетеді; түс — санат палитрасынан кезекпен (011_category_color.sql-дағыдай)
			$pal = ['#698cc8', '#E3B505', '#e7707d', '#a2d246', '#7d6dad', '#6ac0f3', '#0EA768', '#1f75a8'];
			$n = (int)stk::row("select count(*) n from product_catalog where company_id = ?", [(int)$cmp])['n'];
			stk::q("insert into product_catalog (company_id, name_kz, name_ru, type, color, level, number) values (?, ?, ?, 'main', ?, 1, ?)", [(int)$cmp, $name, $name, $pal[$n % count($pal)], $n + 1]);
			return stk::id();
		}
	}
