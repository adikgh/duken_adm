<?php
// Бизнес түрі = шаблон (2026-12-09, sql/duken/009_biz_template.sql). Шаблон — тек дерек: санаттар, тауарлар (баға, көтерме баға), әдепкі баптаулар.
// company.biz_type = biz_template.id. Жаңа түр SQL-мен қосылады, код өзгермейді.
// btpl::apply($company, $tid) — компанияға санат пен тауарларды құрады (әр тауарға ішкі EAN-13), қалдық нөл.
// Қайта шақыру қауіпсіз: санат пен тауар компания ішінде атауы бойынша (name_kz) табылса, қайта құрылмайды.
// btpl::defaults($company) — компания түрінің әдепкі баптаулары (price_mode, weight, multi_wh, debt ...): касса осыны оқиды.

require_once __DIR__.'/stock.php';
require_once __DIR__.'/barcode.php';
require_once __DIR__.'/unit.php';

if (!class_exists('btpl', false)) {

class btpl {
	// defaults.company ішінен компанияға жазуға рұқсат етілген бағандар (бүгін шын баптауы барлары)
	const CO_KEYS = ['cashback_percent', 'cashback_pay_max', 'order_num_mode', 'multi_cart', 'multi_cart_max', 'print'];

	private static $ok = null;
	public static function ok() {
		if (self::$ok === null) {
			try { $q = mysqli_query(db::$connect, "SHOW TABLES LIKE 'biz_template_product'"); self::$ok = $q && mysqli_num_rows($q) > 0; }
			catch (Throwable $e) { self::$ok = false; }
		}
		return self::$ok;
	}
	private static function col($t, $c) {
		static $m = [];
		$k = "$t.$c";
		if (!isset($m[$k])) { $q = mysqli_query(db::$connect, "SHOW COLUMNS FROM `$t` LIKE '".mysqli_real_escape_string(db::$connect, $c)."'"); $m[$k] = $q && mysqli_num_rows($q) > 0; }
		return $m[$k];
	}

	// ---- оқу ----
	public static function all($active = true) {
		if (!self::ok()) return [];
		return stk::all("select t.*, (select count(*) from biz_template_product p where p.template_id = t.id) pcnt,
			(select count(*) from biz_template_category c where c.template_id = t.id) ccnt
			from biz_template t".($active ? " where t.active = 1" : '')." order by t.sort, t.id");
	}
	public static function get($tid) {
		return self::ok() ? stk::row("select * from biz_template where id = ?", [(int)$tid]) : null;
	}
	public static function cats($tid) {
		return self::ok() ? stk::all("select * from biz_template_category where template_id = ? order by sort, id", [(int)$tid]) : [];
	}
	public static function products($tid) {
		return self::ok() ? stk::all("select * from biz_template_product where template_id = ? order by sort, id", [(int)$tid]) : [];
	}
	// Компанияның түрі (шаблоны) және оның әдепкі баптаулары
	public static function of($company) {
		$c = stk::row("select biz_type from company where id = ?", [(int)$company]);
		return $c ? self::get((int)$c['biz_type']) : null;
	}
	public static function defaults($company) {
		$t = self::of($company);
		$d = $t ? json_decode((string)$t['defaults'], true) : null;
		return is_array($d) ? $d : [];
	}
	// Компанияда белсенді тауар бар ма (бет «бос каталог» деп көрсету үшін)
	public static function catalog_empty($company) {
		return !stk::row("select id from product where company_id = ? and coalesce(arh, 0) = 0 limit 1", [(int)$company]);
	}

	// ---- қолдану ----
	// Қайтарады: ['ok' => bool, 'err' => '', 'cats' => жаңа санат, 'prods' => жаңа тауар, 'same' => бұрыннан бар тауар, 'bc' => жаңа штрихкод]
	public static function apply($company, $tid) {
		$cid = (int)$company; $tid = (int)$tid;
		$res = ['ok' => false, 'err' => '', 'cats' => 0, 'prods' => 0, 'same' => 0, 'bc' => 0];
		if (!self::ok()) { $res['err'] = sprintf(t::w('Template tables are missing (%s)', 'Шаблон кестелері жоқ (%s)'), '009_biz_template.sql'); return $res; }
		$t = self::get($tid);
		if (!$t || !(int)$t['active']) { $res['err'] = t::w('Template not found', 'Шаблон табылмады'); return $res; }
		if (!stk::row("select id from company where id = ?", [$cid])) { $res['err'] = t::w('Company not found', 'Компания табылмады'); return $res; }

		$lk = "btpl_apply_$cid"; stk::q("select get_lock(?, 10)", [$lk]); // екі рет қатар басылса — кезекпен
		mysqli_begin_transaction(db::$connect);
		try {
			// санаттар: компания ішінде атауы бойынша
			$cmap = [];
			foreach (self::cats($tid) as $c) {
				$ex = stk::row("select id from product_catalog where company_id = ? and name_kz = ? and coalesce(arh, 0) = 0 order by id limit 1", [$cid, $c['name']]);
				$clr = preg_match('/^#[0-9a-f]{6}$/i', (string)@$c['color']) ? $c['color'] : '#666'; // 011: шаблон санатының түсі
				if ($ex) {
					// бар санат сұр болса ғана түсін береміз (қолмен қойылған түс өзгермейді)
					stk::q("update product_catalog set color = ? where id = ? and (color is null or color in ('#666', '#666666'))", [$clr, (int)$ex['id']]);
					$cmap[(int)$c['id']] = (int)$ex['id']; continue;
				}
				$n = (int)stk::row("select ifnull(max(number), 0) + 1 n from product_catalog where company_id = ? and coalesce(arh, 0) = 0", [$cid])['n'];
				stk::q("insert into product_catalog (name_kz, name_ru, number, company_id, type, color, level) values (?, ?, ?, ?, 'main', ?, 1)", [$c['name'], $c['name'], $n, $cid, $clr]);
				$cmap[(int)$c['id']] = stk::id(); $res['cats']++;
			}

			// тауарлар: компания ішінде атауы бойынша; жаңасына штрихкод
			$has_opt = self::col('product', 'opt_price'); $has_art = self::col('product', 'article');
			foreach (self::products($tid) as $p) {
				$ex = stk::row("select id from product where company_id = ? and name_kz = ? and coalesce(arh, 0) = 0 order by id limit 1", [$cid, $p['name']]);
				if ($ex) {
					$res['same']++;
					$pid = (int)$ex['id'];
					if (!bc::codes($cid, $pid) && self::barcode($cid, $pid, $p['barcode'])) $res['bc']++; // штрихкоды жоқ болса ғана
					continue;
				}
				$cols = ['company_id' => $cid, 'catalog_id' => $cmap[(int)$p['category_id']] ?? null, 'name_kz' => $p['name'], 'name_ru' => $p['name'],
					'description' => $p['description'], 'price' => (string)(int)$p['price'], 'unit' => un::db(un::parse($p['unit']) ?? '')];
				if ($has_opt) $cols['opt_price'] = $p['opt_price'] === null ? null : (int)$p['opt_price'];
				if ($has_art) $cols['article'] = $p['article'];
				// NULL мәндер prepared-та 's' болып кетеді, сондықтан тек бар мәндер жазылады
				$cols = array_filter($cols, function ($v) { return $v !== null; });
				stk::q("insert into product (`".implode('`, `', array_keys($cols))."`) values (".implode(', ', array_fill(0, count($cols), '?')).")", array_values($cols));
				$pid = stk::id(); $res['prods']++;
				if (self::barcode($cid, $pid, $p['barcode'])) $res['bc']++;
			}

			// компания түрі және бүгін шын баптауы бар әдепкілер
			$d = json_decode((string)$t['defaults'], true);
			if (empty($d['addon'])) stk::q("update company set biz_type = ? where id = ?", [$tid, $cid]); // қосымша шаблон (addon) компания түрін өзгертпейді
			if (is_array($d) && is_array(@$d['company']))
				foreach ($d['company'] as $k => $v) if (in_array($k, self::CO_KEYS, true) && self::col('company', $k) && is_scalar($v))
					stk::q("update company set `$k` = ? where id = ?", [(string)$v, $cid]);

			mysqli_commit(db::$connect);
			$res['ok'] = true;
		} catch (Throwable $e) {
			mysqli_rollback(db::$connect);
			error_log('btpl::apply '.$cid.'/'.$tid.': '.$e->getMessage());
			$res['err'] = t::w('Error: the template was not applied', 'Қате: шаблон қолданылмады');
		} finally { stk::q("select release_lock(?)", [$lk]); }
		return $res;
	}

	// Шаблондағы штрихкод бос болса не компанияда бос болмаса — ішкі EAN-13 (2...)
	private static function barcode($cid, $pid, $code) {
		$code = bc::clean((string)$code);
		if ($code === '' || bc::owner($cid, $code)) $code = bc::gen($cid);
		return $code !== '' && bc::add($cid, $pid, $code)['ok'];
	}
}

}
