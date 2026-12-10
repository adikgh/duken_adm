<? include "../config/core.php";

	if (!$user_id) { header('location: /'); exit; }
	if (@$user_right['positions_id'] == 3) { header('location: /kassa/'); exit; }

	// Компания баптаулары: company және company_branch кестелеріндегі баптаулар бөлім-бөлім.
	// Әр бөлімнің өз «Сақтау» батырмасы. Негізгі (атауы, қала, код) тек көрінеді. Тек базада бар бағандар көрінеді (live мен локал әртүрлі болса да істейді).
	// Әзірлеуші баптаулары мұнда жоқ: code, number, ya_city, тариф/мерзім (start_dt, end_dt), филиалдың offline белгісі.
	// Кэшбэк, сыйлық, чек, QR, акциялар — өз беттерінде (төмендегі «Басқа баптаулар» сілтемелері).
	$cmp = (int)$company;
	if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
	mysqli_report(MYSQLI_REPORT_OFF);

	// Аудармалар: бірінші ашылғанда site_word-қа 5 тілде жазылады (бар сөз өзгермейді)
	$cs_ver = 'cs:_v12'; // v12: Төлем түрлері бөлімі, Перевод, Карта, Қарызға сату (036)
	$W = include __DIR__.'/words.php';
	$wl = ['kz', 'en', 'uz', 'ky', 'ru'];
	if (mysqli_num_rows(db::query("SHOW TABLES LIKE 'site_word'")) && !mysqli_num_rows(db::query("select id from site_word where name = '$cs_ver' and lang = 'kz'"))) {
		$vals = [];
		foreach ($W as $k => $tr) foreach ($wl as $i => $lg) if (isset($tr[$i]) && $tr[$i] !== '')
			$vals[] = "('".mysqli_real_escape_string(db::$connect, $k)."', '$lg', '".mysqli_real_escape_string(db::$connect, $tr[$i])."')";
		$vals[] = "('$cs_ver', 'kz', '1')";
		foreach (array_chunk($vals, 100) as $ch) db::query("INSERT IGNORE INTO site_word (`name`, `lang`, `txt`) VALUES ".implode(', ', $ch));
		t::$words = null; // жаңа сөздерді қайта оқысын
	}
	$w = function ($k) use ($W) { return t::w($k, isset($W[$k]) ? $W[$k][0] : $k); };
	$h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES); };

	// Базада бар бағандар
	$cols = function ($tb) { $r = []; $q = db::query("SHOW COLUMNS FROM `$tb`"); while ($q && $x = mysqli_fetch_assoc($q)) $r[$x['Field']] = 1; return $r; };
	$cc = $cols('company');
	$bc = $cols('company_branch');
	$has = function ($c) use ($cc) { return isset($cc[$c]); };
	$bhas = function ($c) use ($bc) { return isset($bc[$c]); };

	// Точка төлем түрлері (kassa-win оқиды: branch.pay_types). transfer = КАРТА, bank = Перевод (036). Реті — кассадағыдай
	$pays = ['bank' => 'cs:Bank', 'qr' => 'Kaspi QR', 'transfer' => 'cs:Card', 'cash' => 'cs:Cash', 'mix' => 'cs:Mixed', 'unpaid' => 'cs:Unpaid'];
	if (!paytp::bank_ok()) unset($pays['bank']);
	foreach (paytp::off($cmp) as $pk0) unset($pays[$pk0 == 'mixed' ? 'mix' : $pk0]); // компанияда өшірілген түр точкада да жоқ
	// «Қарызға сату» қосқышы: тек Создатель / Директор / Басқарушы (1, 2, 3)
	$can_debt = in_array((int)@$user_right['positions_id'], [1, 2, 3], true);
	$reds = [0, 5, 10];

	// Точка баптаулары (bt::ot, bt::bs_save) мен bt сөздері
	require_once __DIR__.'/../config/biz_types.php';

	$msg = ''; $err = '';
	$sw = function ($n) { return !empty($_POST[$n]) ? 1 : 0; };
	$e = function ($v) { return mysqli_real_escape_string(db::$connect, (string)$v); };
	// Точканы өшіруге бола ма: еш жерде қолданылмаған болса ғана (жаңа, қате қосылған точка). Жоқ кесте елемейді.
	$br_used = function ($bid) {
		foreach (['retail_orders', 'retail_shifts', 'company_staff', 'company_device', 'company_kassa_day', 'product', 'product_catalog', 'company_pnl', 'company_promo'] as $tb) {
			$q = db::query("select 1 from `$tb` where branch_id = '".(int)$bid."' limit 1");
			if ($q && $q !== true && mysqli_num_rows($q)) return true;
		}
		return false;
	};
	// Тариф: точка саны (0 = шексіз; тариф белгісіз болса шектелмейді)
	$br_lim = class_exists('plan', false) && plan::$sub ? plan::lim('branch') : 0;

	if ($cmp && $_SERVER['REQUEST_METHOD'] == 'POST') {
		$sec = preg_replace('/[^a-z]/', '', (string)@$_POST['sec']);
		if (!hash_equals($_SESSION['csrf'], (string)@$_POST['csrf'])) $err = $w('cs:Reload');
		else {
			$set = [];
			// Компания атауы, қаласы, коды тек әзірлеуші (dev) панелінде өзгереді, мұнда сақталмайды
			if ($sec == 'pos') {
				if ($has('print')) $set[] = "`print` = '".$sw('print')."'";
				if ($has('red')) { $r = (int)@$_POST['red']; $set[] = "red = '".(in_array($r, $reds) ? $r : 0)."'"; }
				if ($has('show_branch')) $set[] = "show_branch = '".$sw('show_branch')."'";
				if ($has('app_autoupd')) $set[] = "app_autoupd = '".$sw('app_autoupd')."'";
				if ($has('multi_cart')) $set[] = "multi_cart = '".$sw('multi_cart')."'";
				if ($has('multi_cart') && $has('multi_cart_max') && isset($_POST['multi_cart_max'])) $set[] = "multi_cart_max = '".max(2, min(15, (int)$_POST['multi_cart_max']))."'";
			// Telegram (chat_send, chat_id) — тек dev өзгертеді, мұнда сақталмайды
			} elseif ($sec == 'pay' && $has('pay_off') && $can_debt) {
				// 2026-12-09: «Төлем түрлері» (036) — бүкіл компания: веб касса, Windows касса (API company.pay_types), сервер тексеруі
				$base = array_values(array_diff(paytp::ORDER, ['mixed'])); if (!paytp::bank_ok()) $base = array_values(array_diff($base, ['bank']));
				$on = array_values(array_filter($base, function ($k) use ($sw) { return $sw('pt_'.$k); }));
				$mx = $sw('pt_mixed');
				if (!$on) $err = $w('cs:Pay one');
				elseif ($mx && count($on) < 2) $err = $w('cs:Mix two');
				else {
					$off = array_values(array_diff(paytp::ORDER, $on, $mx ? ['mixed'] : []));
					if (!paytp::bank_ok()) $off = array_values(array_diff($off, ['bank']));
					$set[] = "pay_off = '".implode(',', $off)."'";
				}
			} elseif ($sec == 'wbar' && $has('wb_on')) {
				// 2026-12-09: таразы жапсырмасының штрихкоды (012_weight_barcode.sql)
				require_once __DIR__.'/../config/barcode.php';
				$wp = preg_replace('/\s+/', '', (string)@$_POST['wb_prefix']); $wpl = (int)@$_POST['wb_plu']; $wv = (int)@$_POST['wb_val'];
				$wt = @$_POST['wb_type'] === 'price' ? 'price' : 'weight';
				if ($wp === '') $wp = '20-29';
				if (($we = bc::wcheck($wp, $wpl, $wv)) !== '') $err = $we;
				else stk::q("update company set wb_on = ?, wb_prefix = ?, wb_plu = ?, wb_type = ?, wb_val = ? where id = ?", [$sw('wb_on'), mb_substr($wp, 0, 60), $wpl, $wt, $wv, $cmp]);
			} elseif ($sec == 'branches') {
				// 2026-12-05: точка бойынша бөлек мәзір, ортақ шығынды бөлу (ОПиУ)
				if ($has('branch_menu')) $set[] = "branch_menu = '".$sw('branch_menu')."'";
				if ($has('price_mode') && isset($_POST['price_mode'])) {
					$pm = (int)$_POST['price_mode'] == 1 ? 1 : 0;
					$set[] = "price_mode = '$pm'"; // 037: 0 Оптом/Розница, 1 әр точкаға бөлек баға
					// «Әр точкаға бөлек» қосылғанда көтерме точкалар бағасыз қалмасын: өз бағасы жоқ көтерме точкаға product.opt_price көшіріледі.
					// price_type өзгермейді, сондықтан Оптом / Розницаға қайта ауысса бәрі бұрынғыдай
					if ($pm == 1 && $bhas('price_type') && mysqli_num_rows(db::query("SHOW TABLES LIKE 'product_branch_price'")) && fun::has_col('product', 'opt_price')) {
						$old = (int)@mysqli_fetch_assoc(db::query("select price_mode from company where id = '$cmp'"))['price_mode'];
						$q = db::query("select id from company_branch where company_id = '$cmp' and price_type = 1");
						while ($q && $wb = mysqli_fetch_assoc($q)) {
							$wid = (int)$wb['id'];
							$empty = !mysqli_num_rows(db::query("select 1 from product_branch_price where branch_id = '$wid' limit 1"));
							if ($old != 1 || $empty)
								db::query("insert ignore into product_branch_price (product_id, branch_id, price) select id, '$wid', opt_price from product where company_id = '$cmp' and opt_price > 0");
						}
					}
				}
				// Тапсырыс нөмірлеу: 0 точка бойынша бөлек (белгісі company_branch.code), 1 ортақ нөмір
				if ($has('order_num_mode') && isset($_POST['order_num_mode'])) {
					$onm = (int)$_POST['order_num_mode']; $set[] = "order_num_mode = '".(in_array($onm, [0, 1], true) ? $onm : 0)."'";
					if ($onm == 0 && $bhas('code')) foreach ((array)@$_POST['br_code'] as $bid => $v) {
						$v = mb_substr(preg_replace('/[^\p{L}\p{N}\-]/u', '', (string)$v), 0, 5);
						db::query("update company_branch set code = ".($v === '' ? 'NULL' : "'".$e($v)."'")." where id = '".(int)$bid."' and company_id = '$cmp'");
					}
				}
				if ($has('cost_split')) { $cs = (string)@$_POST['cost_split']; $set[] = "cost_split = '".(in_array($cs, ['orders', 'sales', 'fixed'], true) ? $cs : 'orders')."'"; }
				if ($bhas('cost_share')) foreach ((array)@$_POST['cost_share'] as $bid => $v) {
					$bid = (int)$bid; $v = trim(str_replace(',', '.', (string)$v));
					db::query("update company_branch set cost_share = ".($v === '' ? 'NULL' : "'".max(0, min(100, round((float)$v, 2)))."'")." where id = '$bid' and company_id = '$cmp'");
				}
			} elseif ($sec == 'bset') {
				// 2026-12-07: точканың касса баптаулары (2+ точка). Компаниямен бірдей мән NULL болып жазылады (bt::bs_save)
				$bid = (int)@$_POST['id'];
				if ($bid && bt::bs_ok() && bt::multi($cmp) && isset(bt::branches($cmp)[$bid])) {
					$v = [];
					if (isset($_POST['print'])) $v['print'] = $sw('print');
					if (isset($_POST['red'])) { $r = (int)$_POST['red']; $v['red'] = in_array($r, $reds) ? $r : 0; }
					if (isset($_POST['multi_cart'])) $v['multi_cart'] = $sw('multi_cart');
					if (isset($_POST['multi_cart_max'])) $v['multi_cart_max'] = max(2, min(15, (int)$_POST['multi_cart_max']));
					bt::bs_save($cmp, $bid, $v);
				}
				header('location: /company/?saved=bset#br'.$bid); exit;
			} elseif ($sec == 'addbr') {
				// 2026-12-07: «Точкаларға бөлу» / «Точка қосу». Жаңа точканың баптаулары NULL = компанияның мәні.
				$bn = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)@$_POST['name']))), 0, 100);
				$n = (int)@mysqli_fetch_row(db::query("select count(*) from company_branch where company_id = '$cmp'"))[0];
				if ($bn === '') $err = $w('cs:Enter name');
				elseif ($br_lim && $n >= $br_lim) $err = sprintf($w('cs:Point limit'), $br_lim);
				else {
					if ($n == 1) { // бөлу: 1-точка компанияның қазіргі баптауларымен қалсын (бір точкада қолданылмаған ескі мәндер тазаланады)
						$nul = [];
						foreach (array_merge(['receipt_cfg'], array_diff(bt::BS, ['chat_id', 'chat_send', 'tg_title'])) as $k) if ($bhas($k)) $nul[] = "`$k` = NULL";
						if ($nul) db::query("update company_branch set ".implode(', ', $nul)." where company_id = '$cmp'");
					}
					$cl = ['company_id' => "'$cmp'", 'name' => "'".$e($bn)."'"];
					if ($bhas('number')) $cl['number'] = "'".((int)@mysqli_fetch_row(db::query("select max(number) from company_branch where company_id = '$cmp'"))[0] + 1)."'";
					if ($bhas('address')) $cl['address'] = "'".$e(mb_substr(trim(strip_tags((string)@$_POST['address'])), 0, 255))."'";
					if ($bhas('kind')) $cl['kind'] = "'".((int)@$_POST['kind'] == 2 ? 2 : 1)."'";
					db::query("insert into company_branch (`".implode('`, `', array_keys($cl))."`) values (".implode(', ', $cl).")");
					$nb = (int)mysqli_insert_id(db::$connect);
					if ($nb) { header('location: /company/?saved=addbr#br'.$nb); exit; }
					$err = $w('cs:Reload');
				}
			} elseif ($sec == 'delbr') {
				// Тек бос точка (тапсырыс, қызметкер, қалдық т.б. жоқ) және негізгі емес
				$bid = (int)@$_POST['id']; $bl = bt::branches($cmp);
				if ($bid && isset($bl[$bid]) && count($bl) > 1 && $bid != bt::main_branch($cmp) && !$br_used($bid)) {
					db::query("delete from company_branch where id = '$bid' and company_id = '$cmp'");
					header('location: /company/?saved=delbr#'.(count($bl) > 2 ? 'branches' : 'c_main')); exit;
				}
				$err = $w('cs:Point used');
			} elseif ($sec == 'branch') {
				$bid = (int)@$_POST['id'];
				$own = $bid ? mysqli_num_rows(db::query("select id from company_branch where id = '$bid' and company_id = '$cmp'")) : 0;
				$bset = [];
				if ($own) {
					$bn = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)@$_POST['name']))), 0, 100);
					if ($bn !== '') $bset[] = "name = '".$e($bn)."'";
					if ($bhas('address')) $bset[] = "address = '".$e(mb_substr(trim(strip_tags((string)@$_POST['address'])), 0, 255))."'";
					if ($bhas('pay_types')) {
						$pt = array_values(array_intersect(array_keys($pays), (array)@$_POST['pay_types']));
						if (!$pt) $err = $w('cs:Pay one');
						else {
							$bset[] = "pay_types = ".(count($pt) == count($pays) ? 'NULL' : "'".implode(',', $pt)."'"); // бәрі белгіленсе — бос (барлығы)
							if ($bhas('pay_default')) { $pd = (string)@$_POST['pay_default']; $bset[] = "pay_default = ".(in_array($pd, $pt, true) ? "'$pd'" : 'NULL'); }
						}
					}
					if ($bhas('print_width')) { $pw = (int)@$_POST['print_width']; $bset[] = "print_width = ".(in_array($pw, [58, 80]) ? "'$pw'" : 'NULL'); }
					if ($bhas('kind') && isset($_POST['kind'])) $bset[] = "kind = '".((int)$_POST['kind'] == 2 ? 2 : 1)."'"; // 1 бренд (бір ғимарат), 2 бөлек орын
					if ($bhas('price_type') && isset($_POST['price_type'])) $bset[] = "price_type = '".((int)$_POST['price_type'] == 1 ? 1 : 0)."'"; // 035: 0 бөлшек, 1 көтерме баға
					if ($bhas('warehouse_id') && isset($_POST['warehouse_id'])) { // 037: точка қай складтан сатады (0 — әдепкі)
						$wid = (int)$_POST['warehouse_id'];
						if ($wid && !mysqli_num_rows(db::query("select id from stock_warehouse where id = '$wid' and company_id = '$cmp'"))) $wid = 0;
						$bset[] = "warehouse_id = ".($wid ? "'$wid'" : 'NULL');
					}
					if ($bhas('print_title')) { $ptl = mb_substr(trim(strip_tags((string)@$_POST['print_title'])), 0, 100); $bset[] = "print_title = ".($ptl === '' ? 'NULL' : "'".$e($ptl)."'"); }
					if (!$err && $bset) db::query("update company_branch set ".implode(', ', $bset)." where id = '$bid' and company_id = '$cmp'");
				}
				if (!$err) { header('location: /company/?saved=branch'.$bid.'#br'.$bid); exit; }
			}
			if (!$err && $set) db::query("update company set ".implode(', ', $set)." where id = '$cmp'");
			if (!$err) { header('location: /company/?saved='.$sec.'#'.$sec); exit; }
		}
	}
	if (@$_GET['saved']) $msg = ($_GET['saved'] == 'addbr' ? $w('cs:Point added') : ($_GET['saved'] == 'delbr' ? $w('cs:Point removed') : $w('cs:Saved')));
	if ($err) $msg = $err;

	$c = $cmp ? mysqli_fetch_assoc(db::query("select * from company where id = '$cmp'")) : null;
	$branches = [];
	if ($c) { $q = db::query("select * from company_branch where company_id = '$cmp' order by number is null, number, id"); while ($q && $r = mysqli_fetch_assoc($q)) $branches[] = $r; }
	// 2026-12-07: бір точкалы компанияда «точка» бөлінбейді: төлем мен чек — Касса табында.
	// 2+ точка болғанда «Точка» табы шығады, жаңа точка бос (компанияның мәні) болып басталады.
	$multi = count($branches) > 1;
	$br_full = $br_lim && count($branches) >= $br_lim;

	// Қате болса — жазылғанын қайта көрсетеміз (бет тазаланбасын)
	if ($err && $c && !in_array(@$sec, ['branch', 'addbr', 'delbr'], true)) foreach ($_POST as $k => $v) if (isset($cc[$k]) && is_scalar($v)) $c[$k] = $v;

	// Ауыстырғыш (lc_sw стилі loyalty.css-тен)
	$swh = function ($name, $on, $title, $note = '') use ($w) {
		return '<label class="cmp_opt">'
			.'<span class="cmp_opt_t"><b>'.$title.'</b>'.($note !== '' ? '<small>'.$note.'</small>' : '').'</span>'
			.'<span class="lc_sw"><input type="hidden" name="'.$name.'" value="0"><input type="checkbox" name="'.$name.'" value="1"'.($on ? ' checked' : '').'><i></i>'
			.'<span class="lc_sw_t">'.($on ? $w('cs:On') : $w('cs:Off')).'</span></span>'
			.'</label>';
	};
	$form = function ($sec) use ($h) {
		return '<form class="cl_box lc_set cmp_box" id="'.$sec.'" method="post" autocomplete="off" data-ajx=".cmp_page" data-ajx-msg=".cmp_msg">'
			.'<input type="hidden" name="csrf" value="'.$h($_SESSION['csrf']).'"><input type="hidden" name="sec" value="'.$sec.'">';
	};
	$save = '<div class="lc_save"><button type="submit" class="cl_btn cl_btn_green"><i class="fal fa-check"></i> '.$w('cs:Save').'</button></div>';

	// site setting
	$menu_name = 'company';
	$page_name = $W['Company settings'][0];
	$page_key = 'Company settings';
	$css = ['clients', 'loyalty', 'company'];
	$js = ['company'];
?>
<? include "../block/header.php"; ?>

<style>
.cmp_cats{position:sticky;top:0;z-index:5;display:flex;gap:4px;overflow-x:auto;margin:0 0 14px;padding:6px;background:#fff;border:1px solid #e6e8e4;border-radius:16px;scrollbar-width:none;-webkit-overflow-scrolling:touch}
.cmp_cats::-webkit-scrollbar{display:none}
.cmp_cats a{flex:0 0 auto;display:inline-flex;align-items:center;gap:8px;height:44px;padding:0 16px;border-radius:11px;color:#545a56;font-size:15px;font-weight:600;white-space:nowrap;border:0;outline:none;text-decoration:none;transition:background-color .2s cubic-bezier(.22,1,.36,1),color .2s cubic-bezier(.22,1,.36,1)}
.cmp_cats a i{font-size:16px;color:#767c78;transition:color .2s}
.cmp_cats a:hover{background:#f1f3f0;color:#1c1f1d}
.cmp_cats a.on{background:#e7f5ee;color:#08794b}
.cmp_cats a.on i{color:#0c8f59}
.cmp_cats a:focus-visible{box-shadow:0 0 0 2px #0c8f59 inset}
@media (max-width:760px){.cmp_cats{margin:0 -16px 12px;border-radius:0;border-left:0;border-right:0;padding:6px 12px}.cmp_cats a{height:40px;padding:0 12px;font-size:14px}}
.cmp_page .cmp_h2{scroll-margin-top:64px}
.cmp_tab>.cmp_h2{display:none}
.cmp_tab[hidden]{display:none}
.cmp_tab{padding-top:8px}
.cmp_grid1{grid-template-columns:minmax(0,1fr)}
.cmp_br>form+form{border-top:1px solid #e6e8e4}
.cmp_sh{display:flex;align-items:center;gap:8px;margin:0;padding:14px 0 4px;font-size:15px;font-weight:700;color:#1c1f1d}
.cmp_sh i{color:#767c78}
.cmp_lead{margin:-2px 2px 12px;font-size:14px;color:#767c78}
.cmp_more{margin-top:6px;border-top:1px solid #e6e8e4;padding-top:10px}
.cmp_more>summary{cursor:pointer;font-size:14px;font-weight:600;color:#545a56;list-style:none;padding:4px 0}
.cmp_more>summary::-webkit-details-marker{display:none}
.cmp_more>summary::before{content:'+';display:inline-block;width:16px;color:#0c8f59;font-weight:700}
.cmp_more[open]>summary::before{content:'−'}
.cmp_addr p{margin:0 0 12px;font-size:14px;line-height:1.45;color:#545a56}
.cmp_addl{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px 16px}
.cmp_lim{font-size:14px;color:#6b5310}.cmp_lim a{color:#08794b;font-weight:600;white-space:nowrap}
.cmp_del{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px 16px;padding:12px 0 4px;border-top:1px solid #e6e8e4}
.cmp_del small{flex:1 1 240px;font-size:13px;color:#767c78}
.cmp_del_b{display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 12px;border:1px solid #f0d4d1;border-radius:10px;background:#fff;color:#b3261e;font:inherit;font-size:14px;font-weight:600;cursor:pointer;transition:background-color .2s}
.cmp_del_b:hover{background:#fdf1f0}
.cmp_pop{margin:auto;width:min(460px,calc(100% - 24px));max-height:calc(100% - 24px);overflow:auto;padding:0;border:0;border-radius:18px;background:#fff;color:#1c1f1d;box-shadow:0 20px 60px rgba(28,31,29,.25);box-sizing:border-box}
.cmp_pop>form{padding:20px}
.cmp_pop::backdrop{background:rgba(28,31,29,.45)}
.cmp_pop .lc_row{margin-bottom:12px}
.cmp_pop_h{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:6px}
.cmp_pop_h b{font-size:18px}
.cmp_pop_x{width:36px;height:36px;border:0;border-radius:10px;background:#f1f3f0;color:#545a56;font-size:16px;cursor:pointer}
.cmp_pop_n{margin:0 0 14px;font-size:14px;line-height:1.45;color:#545a56}
.cmp_kinds{margin:0 0 14px;padding:0;border:0;display:flex;flex-direction:column;gap:8px}
.cmp_kinds legend{padding:0;margin-bottom:6px}
.cmp_kind{position:relative;display:block;padding:12px 14px 12px 42px;border:1px solid #e6e8e4;border-radius:12px;cursor:pointer;transition:border-color .2s,background-color .2s}
.cmp_kind input{-webkit-appearance:radio;appearance:auto;position:absolute;left:14px;top:14px;width:18px;height:18px;margin:0;opacity:1;accent-color:#0c8f59}
.cmp_kind span{display:flex;flex-direction:column;gap:3px}
.cmp_kind b{font-size:15px}.cmp_kind small{font-size:13px;line-height:1.4;color:#767c78}
.cmp_kind:has(input:checked){border-color:#0c8f59;background:#f3faf6}
.cmp_pop_f{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap}
</style>
<div class="bl_c cl_page lc_page cmp_page">

	<? if (!$c): ?>
		<div class="cl_box"><div class="cl_empty"><?=$w('cs:No company')?></div></div>
	<? else: ?>

	<? if ($msg): ?><div class="lc_msg cmp_msg<?=($err ? ' cmp_msg_err' : '')?>"><?=$h($msg)?></div><? endif ?>

	<nav class="cmp_cats"><a href="#c_main"><i class="fal fa-building"></i><?=t::w('xp:cat Main', 'Негізгі')?></a><? if ($multi): ?><a href="#branches"><i class="fal fa-store"></i><?=$h(bt::w('bt:Point'))?></a><? endif ?><a href="#c_pos"><i class="fal fa-cash-register"></i><?=$w('cs:Cashbox')?></a><a href="#c_tg"><i class="fal fa-bell"></i><?=t::w('xp:cat Notify', 'Хабарламалар')?></a><a href="#c_other"><i class="fal fa-sliders-h"></i><?=$w('cs:Other settings')?></a></nav>

	<? $bs_br = $multi && bt::bs_ok(); // 2+ точка: авто чек, Kaspi Red, бірнеше тапсырыс — әр точкада ?>


	<section class="cmp_tab" data-tab="c_main">
	<div class="cmp_h2" id="c_main"><i class="fal fa-building"></i> <?=t::w('xp:cat Main', 'Негізгі')?></div>
	<p class="cmp_lead"><?=$w('cs:lead_c_main2')?></p>
	<div class="cmp_grid">

		<? // 1. Негізгі ?>
		<div class="cl_box lc_set cmp_box" id="main">
			<div class="cl_box_h"><div><i class="fal fa-building"></i> <?=$w('cs:General')?></div></div>
			<div class="lc_body">
				<div class="cmp_info">
					<div><span><?=$w('cs:Company name')?></span><b><?=$h($c['name'] ?: '—')?></b></div>
					<? if ($has('city')): ?><div><span><?=$w('cs:City')?></span><b><?=$h(mb_convert_case((string)$c['city'], MB_CASE_TITLE, 'UTF-8') ?: '—')?></b></div><? endif ?>
					<? if ($has('code')): ?><div><span><?=$w('cs:Code')?></span><b><?=$h(ltrim((string)$c['code'], '#') ?: '—')?></b></div><? endif ?>
				</div>
				<div class="cl_small"><?=$w('cs:info_note')?></div>
			</div>
		</div>


		<? if (!$multi && $branches): // бір точка: екінші точка қосу ?>
		<div class="cl_box lc_set cmp_box" id="c_split">
			<div class="cl_box_h"><div><i class="fal fa-store"></i> <?=$w('cs:Branches')?></div></div>
			<div class="lc_body cmp_addr">
				<p><?=$w('cs:split_note')?></p>
				<? if ($br_full): ?><p class="cmp_lim"><?=$h(sprintf($w('cs:Point limit'), $br_lim))?> <a href="/pay/"><?=$w('cs:Change plan')?> ›</a></p>
				<? else: ?><button type="button" class="cl_btn" data-pop="brpop"><i class="fal fa-plus"></i> <?=$w('cs:Split points')?></button><? endif ?>
			</div>
		</div>
		<? endif ?>

	</div>

	</section>

	<? ob_start(); // точкалар: 2+ болса «Точка» табында, бір болса Касса табында ?>
		<? // Точкалар: бөлек мәзір, нөмірлеу, ортақ шығынды бөлу (2+ точка не бұрыннан қосулы болса) ?>
		<? // 3б. Точкалар: бөлек мәзір және ортақ шығынды бөлу (2+ точка не бұрыннан қосулы болса)
		$br_all = []; $bq = db::query("select * from company_branch where company_id = '$cmp' order by number, id"); while ($bq && $bx = mysqli_fetch_assoc($bq)) $br_all[] = $bx;
		if (($has('branch_menu') || $has('order_num_mode')) && (count($br_all) > 1 || (int)@$c['branch_menu'])): $csp = $has('cost_split') ? (string)$c['cost_split'] : 'orders'; ?>
		<?=$form('branches')?>
			<div class="cl_box_h"><div><i class="fal fa-store"></i> <?=t::w('br:Branches', 'Точкалар')?></div><a class="cmp_lnk" href="/opiu/"><?=t::w('br:P&L', 'ОПиУ')?> <i class="far fa-angle-right"></i></a></div>
			<div class="lc_body">
				<? if ($has('order_num_mode') && count($br_all) > 1): $onm = (int)$c['order_num_mode']; ?>
				<div class="lc_row">
					<label class="cl_lbl"><?=t::w('on:Receipt numbering', 'Чек нөмірі')?></label>
					<select name="order_num_mode" class="cl_inp cmp_inp" onchange="var f=this.form.querySelector('.on_mark');if(f)f.hidden=this.value!='0'">
						<? foreach ([0 => t::w('on:Separate', 'Точка бойынша бөлек'), 1 => t::w('on:Shared', 'Ортақ нөмір')] as $k => $n): ?>
						<option value="<?=$k?>"<?=($onm == $k ? ' selected' : '')?>><?=$h($n)?></option>
						<? endforeach ?>
					</select>
					<div class="cl_small"><?=t::w('on:note', 'Бөлек — әр точка 1-ден бастайды (бөлек ғимарат), белгісі толтырылса нөмір алдында шығады (Y-1, V-1). Ортақ — барлық точка бір ретпен (бір ас үй), белгісіз. Нөмір күнде 06:00-де 1-ден басталады.')?></div>
				</div>
				<? if ($bhas('code')): ?>
				<div class="on_mark"<?=($onm != 0 ? ' hidden' : '')?>>
					<? foreach ($br_all as $bx): ?>
					<div class="lc_row">
						<label class="cl_lbl"><?=$h($bx['name'])?> · <?=t::w('on:Mark', 'Белгі')?></label>
						<input type="text" name="br_code[<?=(int)$bx['id']?>]" class="cl_inp cmp_inp" maxlength="5" placeholder="Y-" value="<?=$h((string)$bx['code'])?>">
					</div>
					<? endforeach ?>
					<div class="cl_small"><?=t::w('on:mark_note', 'Мысалы Y- не V-. Бос қалса, белгісіз. Ең көбі 5 таңба: әріп, сан, сызықша.')?></div>
				</div>
				<? endif ?>
				<? endif ?>
				<? if ($has('price_mode') && count($br_all) > 1): $pmd = (int)$c['price_mode'] == 1 ? 1 : 0; ?>
				<div class="lc_row">
					<label class="cl_lbl"><?=t::w('br:Price mode', 'Баға қалай қойылады')?></label>
					<select name="price_mode" class="cl_inp cmp_inp">
						<option value="0"<?=($pmd == 0 ? ' selected' : '')?>><?=t::w('br:Price by type', 'Оптом / Розница бойынша')?></option>
						<option value="1"<?=($pmd == 1 ? ' selected' : '')?>><?=t::w('br:Price per point', 'Әр точкаға бөлек баға')?></option>
					</select>
					<div class="cl_small"><?=t::w('br:price_mode_note', 'Оптом / Розница — тауар карточкасында бөлшек және көтерме баға, әр точка не оптом, не розница. Әр точкаға бөлек — карточкада әр точканың өз бағасы, бос қалса негізгі баға. Касса кассирдің точкасына қарап сатады.')?></div>
				</div>
				<? endif ?>
				<? if ($has('branch_menu')): ?><?=$swh('branch_menu', (int)$c['branch_menu'], t::w('br:Separate menu', 'Точка бойынша бөлек мәзір'), t::w('br:separate_menu_note', 'Әр точканың өз тауары мен бағасы. Кассада оператордың точкасының мәзірі шығады; точкасы жоқ адам кассаның үстінен точка таңдайды.'))?><? endif ?>
				<? if ($has('cost_split')): ?>
				<div class="lc_row">
					<label class="cl_lbl"><?=t::w('br:Cost split', 'Ортақ шығынды бөлу (аренда, коммуналка, жалақы)')?></label>
					<select name="cost_split" class="cl_inp cmp_inp" onchange="var f=this.form.querySelector('.br_fix');if(f)f.hidden=this.value!='fixed'">
						<? foreach (['orders' => t::w('br:By receipts', 'Чек санына қарай'), 'sales' => t::w('br:By sales', 'Сатылым сомасына қарай'), 'fixed' => t::w('br:Fixed', 'Точкаға бекітілген %')] as $k => $n): ?>
						<option value="<?=$k?>"<?=($csp == $k ? ' selected' : '')?>><?=$h($n)?></option>
						<? endforeach ?>
					</select>
					<div class="cl_small"><?=t::w('br:cost_split_note', 'Мысалы 70 және 50 тапсырыс болса, ортақ шығын 58% мен 42% болып бөлінеді. Себес бөлінбейді: әр точка өзі сатқан тауардың өзіндік құны бойынша.')?></div>
				</div>
				<? if ($bhas('cost_share')): ?>
				<div class="br_fix"<?=($csp != 'fixed' ? ' hidden' : '')?>>
					<? foreach ($br_all as $bx): ?>
					<div class="lc_row">
						<label class="cl_lbl"><?=$h($bx['name'])?></label>
						<div class="lc_num lc_num_sum"><input type="number" name="cost_share[<?=(int)$bx['id']?>]" class="cl_inp" min="0" max="100" step="0.01" value="<?=($bx['cost_share'] === null ? '' : $h($bx['cost_share'] + 0))?>"><span>%</span></div>
					</div>
					<? endforeach ?>
					<div class="cl_small"><?=t::w('br:fixed_note', 'Бос қалса, қалған пайыз тең бөлінеді.')?></div>
				</div>
				<? endif ?>
				<? endif ?>
			</div>
			<?=$save?>
		</form>
		<? endif ?>
	<? foreach ($branches as $b): $bid = (int)$b['id'];
		$bpt = trim((string)@$b['pay_types']); $bpt = $bpt === '' ? array_keys($pays) : array_map('trim', explode(',', $bpt)); ?>
		<div class="cl_box lc_set cmp_box cmp_br" id="br<?=$bid?>">
			<? if (!$multi): ?><div class="cl_box_h"><div><i class="fal fa-receipt"></i> <?=bt::w('bt:Pay and receipt')?></div></div><? else: ?>
			<div class="cl_box_h"><div><i class="fal fa-map-marker-alt"></i> <?=$h($b['name'])?></div></div>
			<? endif ?>
			<? if ($bs_br): // 2+ точка: касса баптаулары әр точкада (мәндер — осы точкада қазір істейтіні)
				$bv = bt::ot($cmp, $bid, $c);
				$b_mc = $has('multi_cart') && bt::bs_ok('multi_cart'); ?>
			<form class="cmp_brf" method="post" autocomplete="off" data-ajx=".cmp_page" data-ajx-msg=".cmp_msg">
				<input type="hidden" name="csrf" value="<?=$h($_SESSION['csrf'])?>"><input type="hidden" name="sec" value="bset"><input type="hidden" name="id" value="<?=$bid?>">
				<div class="cmp_sh"><div><i class="fal fa-cash-register"></i> <?=$w('cs:Point cashbox2')?></div></div>
				<div class="lc_body">
					<? if ($has('print')): ?><?=$swh('print', (int)$bv['print'] == 1, $w('cs:Auto print'), $w('cs:auto_print_note'))?><? endif ?>
					<? if ($has('red')): $rv = (int)$bv['red']; $rr = $reds; if (!in_array($rv, $rr)) $rr[] = $rv; sort($rr); ?>
					<div class="lc_row">
						<label class="cl_lbl"><?=$w('cs:RED2')?></label>
						<div class="lc_chips cmp_chips">
							<input type="hidden" name="red" value="<?=$rv?>">
							<? foreach ($rr as $v): ?><button type="button" class="lc_chip<?=($rv == $v ? ' lc_chip_on' : '')?>" data-v="<?=$v?>"><?=($v ? $v.'%' : $w('cs:Hidden'))?></button><? endforeach ?>
						</div>
						<div class="cl_small"><?=$w('cs:red_note2')?></div>
					</div>
					<? endif ?>
					<? if ($b_mc): $mc = (int)$bv['multi_cart']; ?>
					<div class="lc_tg cmp_sub<?=($mc ? '' : ' lc_off')?>">
						<?=$swh('multi_cart', $mc, $w('cs:Multi cart2'), $w('cs:multi_cart_note'))?>
						<? if ($has('multi_cart_max')): ?><div class="lc_body cmp_sub_b"><div class="lc_row"><label class="cl_lbl"><?=$w('cs:Max carts')?></label><div class="lc_num"><input type="number" name="multi_cart_max" class="cl_inp" min="2" max="15" value="<?=max(2, min(15, (int)$bv['multi_cart_max'] ?: 15))?>"></div></div></div><? endif ?>
					</div>
					<? endif ?>
					<div class="cl_small"><a href="/receipt/?b=<?=$bid?>"><i class="fal fa-print"></i> <?=$w('cs:Point receipt')?> ›</a></div>
					<? if (trim((string)@$b['chat_id']) !== ''): $tgo = (int)$bv['chat_send'] == 1; ?>
					<div class="cmp_info"><div><span><?=$w('cs:Telegram group')?></span><b class="<?=($tgo ? 'cl_c_green' : '')?>"><?=$h(trim((string)@$b['tg_title']) ?: $w($tgo ? 'cs:Connected' : 'cs:Off'))?></b></div></div>
					<? endif ?>
				</div>
				<?=$save?>
			</form>
			<? endif ?>
		<form class="cmp_brf" method="post" autocomplete="off" data-ajx=".cmp_page" data-ajx-msg=".cmp_msg">
			<input type="hidden" name="csrf" value="<?=$h($_SESSION['csrf'])?>"><input type="hidden" name="sec" value="branch"><input type="hidden" name="id" value="<?=$bid?>">
			<? if ($multi): ?><div class="cmp_sh"><div><i class="fal fa-sliders-h"></i> <?=$w('cs:Branch name')?>, <?=mb_strtolower($w('cs:Pay types'))?></div></div><? endif ?>
			<div class="lc_body">
				<div class="cmp_2">
					<div class="lc_row"><label class="cl_lbl"><?=($multi ? $w('cs:Branch name') : bt::w('bt:Place name'))?></label><input type="text" name="name" class="cl_inp cmp_inp" maxlength="100" value="<?=$h($b['name'])?>" required></div>
					<? if ($bhas('address')): ?><div class="lc_row"><label class="cl_lbl"><?=$w('cs:Address')?></label><input type="text" name="address" class="cl_inp cmp_inp" maxlength="255" value="<?=$h(@$b['address'])?>"></div><? endif ?>
				</div>
				<? if ($bhas('kind') && count($branches) > 1): $bk = (int)$b['kind'] == 2 ? 2 : 1; ?>
				<div class="lc_row">
					<label class="cl_lbl"><?=bt::w('bt:Kind')?></label>
					<select name="kind" class="cl_inp cmp_inp"><option value="1"<?=($bk == 1 ? ' selected' : '')?>><?=$h(bt::w('bt:Kind brand'))?></option><option value="2"<?=($bk == 2 ? ' selected' : '')?>><?=$h(bt::w('bt:Kind place'))?></option></select>
					<div class="cl_small"><?=$h(bt::w('bt:kind_note'))?></div>
				</div>
				<? endif ?>
				<? if ($bhas('warehouse_id') && count($branches) > 1): $bwh = (int)$b['warehouse_id']; // 037: точканың склады ?>
				<div class="lc_row">
					<label class="cl_lbl"><?=t::w('br:Warehouse', 'Склад')?></label>
					<select name="warehouse_id" class="cl_inp cmp_inp">
						<option value="0"><?=t::w('br:Default warehouse', 'Әдепкі склад')?></option>
						<? $wq = db::query("select id, name from stock_warehouse where company_id = '$cmp' and archive = 0 order by is_default desc, name"); while ($wq && $wx = mysqli_fetch_assoc($wq)): ?>
						<option value="<?=(int)$wx['id']?>"<?=($bwh == (int)$wx['id'] ? ' selected' : '')?>><?=$h($wx['name'])?></option>
						<? endwhile ?>
					</select>
					<div class="cl_small"><?=t::w('br:warehouse_note', 'Точка тауарды осы складтан сатады, қалдығы осы складтан азаяды. Бірнеше точка бір складта бола алады (мысалы Оптом мен Розница).')?></div>
				</div>
				<? endif ?>
				<? if ($bhas('price_type') && count($branches) > 1 && (int)@$c['price_mode'] != 1): $bpr = (int)$b['price_type'] == 1 ? 1 : 0; // 035: Оптом / Розница ?>
				<div class="lc_row">
					<label class="cl_lbl"><?=t::w('br:Price type', 'Баға түрі')?></label>
					<select name="price_type" class="cl_inp cmp_inp"><option value="0"<?=($bpr == 0 ? ' selected' : '')?>><?=t::w('br:Retail price', 'Бөлшек баға (розница)')?></option><option value="1"<?=($bpr == 1 ? ' selected' : '')?>><?=t::w('br:Wholesale price', 'Көтерме баға (оптом)')?></option></select>
					<div class="cl_small"><?=t::w('br:price_type_note', 'Кассада осы точканың кассирлері тауарды осы бағамен сатады. Көтерме бағасы жоқ тауар бөлшек бағамен сатылады. Кассирлерді точкаға «Қызметкерлер» бетінде бекітесіз.')?></div>
				</div>
				<? endif ?>
				<? if ($bhas('pay_types')): ?>
				<div class="lc_row">
					<label class="cl_lbl"><?=$w('cs:Pay types')?></label>
					<div class="cmp_checks">
						<? foreach ($pays as $pk => $pn): ?>
							<label class="cmp_chk"><input type="checkbox" name="pay_types[]" value="<?=$pk?>"<?=(in_array($pk, $bpt) ? ' checked' : '')?>><span><?=(strpos($pn, 'cs:') === 0 ? $w($pn) : $pn)?></span></label>
						<? endforeach ?>
					</div>
					<div class="cl_small"><?=$w('cs:pay_note')?></div>
				</div>
				<? if ($bhas('pay_default')): $bpd = (string)@$b['pay_default']; ?>
				<div class="lc_row">
					<label class="cl_lbl"><?=$w('cs:Pay default')?></label>
					<select name="pay_default" class="cl_inp cmp_inp cmp_pdef">
						<option value=""><?=$w('cs:Not selected')?></option>
						<? foreach ($pays as $pk => $pn): ?><option value="<?=$pk?>"<?=($bpd === $pk ? ' selected' : '')?><?=(!in_array($pk, $bpt) ? ' disabled' : '')?>><?=(strpos($pn, 'cs:') === 0 ? $w($pn) : $pn)?></option><? endforeach ?>
					</select>
				</div>
				<? endif ?>
				<? endif ?>
				<details class="cmp_more"><summary><?=$w('cs:More')?>: <?=mb_strtolower($w('cs:Print width'))?>, <?=mb_strtolower($w('cs:Print title'))?></summary>
				<div class="cmp_2">
					<? if ($bhas('print_width')): $bpw = (int)@$b['print_width']; ?>
					<div class="lc_row">
						<label class="cl_lbl"><?=$w('cs:Print width')?></label>
						<select name="print_width" class="cl_inp cmp_inp">
							<option value="0"<?=(!in_array($bpw, [58, 80]) ? ' selected' : '')?>><?=$w('cs:Auto')?></option>
							<option value="80"<?=($bpw == 80 ? ' selected' : '')?>>80 мм</option>
							<option value="58"<?=($bpw == 58 ? ' selected' : '')?>>58 мм</option>
						</select>
					</div>
					<? endif ?>
					<? if ($bhas('print_title')): ?>
					<div class="lc_row">
						<label class="cl_lbl"><?=$w('cs:Print title')?></label>
						<input type="text" name="print_title" class="cl_inp cmp_inp" maxlength="100" value="<?=$h(@$b['print_title'])?>" placeholder="Berik Duken">
					</div>
					<? endif ?>
				</div>
				<? if ($bhas('print_title')): ?><div class="cl_small"><?=$w('cs:print_title_note')?></div><? endif ?>
				</details>
			</div>
			<?=$save?>
		</form>
		<? if ($multi && $bid != (int)$branches[0]['id'] && !$br_used($bid)): ?>
		<form class="cmp_del" method="post" data-ask="<?=$h(sprintf($w('cs:remove_ask'), $b['name']))?>">
			<input type="hidden" name="csrf" value="<?=$h($_SESSION['csrf'])?>"><input type="hidden" name="sec" value="delbr"><input type="hidden" name="id" value="<?=$bid?>">
			<small><?=$w('cs:remove_note')?></small>
			<button type="submit" class="cmp_del_b"><i class="fal fa-trash-alt"></i> <?=$w('cs:Remove point')?></button>
		</form>
		<? endif ?>
		</div>
	<? endforeach ?>
	<? $br_cards = ob_get_clean(); ?>
	<? if ($multi): ?>
	<section class="cmp_tab" data-tab="branches">
	<div class="cmp_h2" id="branches"><i class="fal fa-store"></i> <?=$h(bt::w('bt:Point'))?></div>
	<div class="cmp_lead cmp_addl"><span><?=$w('cs:lead_branches2')?></span>
		<? if ($br_full): ?><span class="cmp_lim"><?=$h(sprintf($w('cs:Point limit'), $br_lim))?> <a href="/pay/"><?=$w('cs:Change plan')?> ›</a></span>
		<? else: ?><button type="button" class="cl_btn cl_btn_green" data-pop="brpop"><i class="fal fa-plus"></i> <?=$w('cs:Add point')?></button><? endif ?>
	</div>
	<div class="cmp_grid cmp_grid1"><?=$br_cards?></div>
	</section>
	<? endif ?>


	<? if (!$br_full): $b1 = $branches ? $branches[0]['name'] : ''; ?>
	<dialog class="cmp_pop" id="brpop" aria-labelledby="brpop_t">
		<form method="post" autocomplete="off">
			<input type="hidden" name="csrf" value="<?=$h($_SESSION['csrf'])?>"><input type="hidden" name="sec" value="addbr">
			<div class="cmp_pop_h"><b id="brpop_t"><?=$w($multi ? 'cs:New point' : 'cs:Split points')?></b><button type="button" class="cmp_pop_x" data-close aria-label="<?=$h($w('cs:Cancel'))?>"><i class="fal fa-times"></i></button></div>
			<p class="cmp_pop_n"><?=($multi ? $w('cs:add_pop') : $h(sprintf($w('cs:split_pop'), $b1)))?></p>
			<div class="lc_row"><label class="cl_lbl" for="brpop_n"><?=$w('cs:Branch name')?></label><input type="text" id="brpop_n" name="name" class="cl_inp cmp_inp" maxlength="100" required></div>
			<? if ($bhas('address')): ?><div class="lc_row"><label class="cl_lbl" for="brpop_a"><?=$w('cs:Address')?></label><input type="text" id="brpop_a" name="address" class="cl_inp cmp_inp" maxlength="255"></div><? endif ?>
			<? if ($bhas('kind')): ?>
			<fieldset class="cmp_kinds"><legend class="cl_lbl"><?=bt::w('bt:Kind')?></legend>
				<label class="cmp_kind"><input type="radio" name="kind" value="1" checked><span><b><?=$w('cs:kind1_t')?></b><small><?=$w('cs:kind1_d')?></small></span></label>
				<label class="cmp_kind"><input type="radio" name="kind" value="2"><span><b><?=$w('cs:kind2_t')?></b><small><?=$w('cs:kind2_d')?></small></span></label>
			</fieldset>
			<? endif ?>
			<div class="cmp_pop_f"><button type="button" class="cl_btn cl_btn_light" data-close><?=$w('cs:Cancel')?></button><button type="submit" class="cl_btn cl_btn_green"><i class="fal fa-plus"></i> <?=$w('cs:Add')?></button></div>
		</form>
	</dialog>
	<? endif ?>

	<section class="cmp_tab" data-tab="c_pos">
	<div class="cmp_h2" id="c_pos"><i class="fal fa-cash-register"></i> <?=$w('cs:Cashbox')?></div>
	<p class="cmp_lead"><?=$w('cs:lead_c_pos')?></p>
	<? if (!$multi): // бір точка: төлем мен чек ?><div class="cmp_grid cmp_grid1"><?=$br_cards?><? if (!$branches): ?><div class="cl_box"><div class="cl_empty"><?=$w('cs:No branches')?></div></div><? endif ?></div><? endif ?>
	<div class="cmp_grid">
		<? // 3. Касса ?>
		<?=$form('pos')?>
			<div class="cl_box_h"><div><i class="fal fa-cash-register"></i> <?=$w('cs:Cashbox')?></div></div>
			<div class="lc_body">
				<? if ($has('print') && !$bs_br): ?><?=$swh('print', (int)$c['print'] == 1, $w('cs:Auto print'), $w('cs:auto_print_note'))?><? endif ?>
				<? if ($has('show_branch') && $multi): ?><?=$swh('show_branch', (int)$c['show_branch'], $w('cs:Show branch'), $w('cs:show_branch_note'))?><? endif ?>
				<? if ($has('app_autoupd')): ?><?=$swh('app_autoupd', (int)$c['app_autoupd'], $w('cs:App autoupdate'), $w('cs:app_autoupd_note'))?><? endif ?>
				<? if ($has('red') && !$bs_br): $rv = (int)$c['red']; if (!in_array($rv, $reds)) $reds[] = $rv; sort($reds); ?>
				<div class="lc_row">
					<label class="cl_lbl"><?=$w('cs:RED2')?></label>
					<div class="lc_chips cmp_chips">
						<input type="hidden" name="red" value="<?=$rv?>">
						<? foreach ($reds as $v): ?><button type="button" class="lc_chip<?=($rv == $v ? ' lc_chip_on' : '')?>" data-v="<?=$v?>"><?=($v ? $v.'%' : $w('cs:Hidden'))?></button><? endforeach ?>
					</div>
					<div class="cl_small"><?=$w('cs:red_note2')?></div>
				</div>
				<? endif ?>
				<? if ($has('multi_cart') && !$bs_br): $mc = (int)$c['multi_cart']; ?>
				<div class="lc_tg cmp_sub<?=($mc ? '' : ' lc_off')?>">
					<?=$swh('multi_cart', $mc, $w('cs:Multi cart2'), $w('cs:multi_cart_note'))?>
					<? if ($has('multi_cart_max')): ?>
					<div class="lc_body cmp_sub_b">
						<div class="lc_row">
							<label class="cl_lbl"><?=$w('cs:Max carts')?></label>
							<div class="lc_num"><input type="number" name="multi_cart_max" class="cl_inp" min="2" max="15" value="<?=max(2, min(15, (int)$c['multi_cart_max'] ?: 15))?>"></div>
						</div>
					</div>
					<? endif ?>
				</div>
				<? endif ?>
			</div>
			<?=$save?>
		</form>

		<? // 3б. Төлем түрлері (036): бүкіл компанияға. Тек Директор / Басқарушы ?>
		<? if ($has('pay_off') && $can_debt): $p_off = array_map('trim', explode(',', (string)$c['pay_off'])); ?>
		<?=$form('pay')?>
			<div class="cl_box_h"><div><i class="fal fa-wallet"></i> <?=$w('cs:Pay types')?></div></div>
			<div class="lc_body">
				<div class="cl_small"><?=$w('cs:pay_types_note')?></div>
				<? foreach (paytp::ORDER as $pk): if ($pk == 'bank' && !paytp::bank_ok()) continue; ?>
				<?=$swh('pt_'.$pk, !in_array($pk, $p_off, true), $h(paytp::name($pk)), $pk == 'mixed' ? $w('cs:mix_note') : ($pk == 'cash' ? $w('cs:cash_def_note') : ''))?>
				<? endforeach ?>
			</div>
			<?=$save?>
		</form>
		<? endif ?>

		<? // 4. Таразы жапсырмасы (салмақты штрихкод) ?>
		<? if ($has('wb_on')): $wo = (int)$c['wb_on']; $wty = $c['wb_type'] === 'price' ? 'price' : 'weight'; ?>
		<?=$form('wbar')?>
			<div class="cl_box_h"><div><i class="fal fa-balance-scale"></i> <?=$w('cs:Scale labels')?></div></div>
			<div class="lc_body">
				<div class="lc_tg cmp_sub<?=($wo ? '' : ' lc_off')?>">
					<?=$swh('wb_on', $wo, $w('cs:Weight barcodes'), $w('cs:wb_note'))?>
					<div class="lc_body cmp_sub_b">
						<div class="lc_row">
							<label class="cl_lbl" for="wb_prefix"><?=$w('cs:Prefixes')?></label>
							<input type="text" id="wb_prefix" name="wb_prefix" class="cl_inp" maxlength="60" value="<?=$h($c['wb_prefix'])?>" placeholder="20-29">
							<div class="cl_small"><?=$w('cs:wb_prefix_note')?></div>
						</div>
						<div class="lc_row">
							<label class="cl_lbl" for="wb_type"><?=$w('cs:Value type')?></label>
							<select id="wb_type" name="wb_type" class="cl_inp">
								<option value="weight"<?=($wty == 'weight' ? ' selected' : '')?>><?=$w('cs:Weight g')?></option>
								<option value="price"<?=($wty == 'price' ? ' selected' : '')?>><?=$w('cs:Price tg')?></option>
							</select>
						</div>
						<div class="lc_row">
							<label class="cl_lbl" for="wb_plu"><?=$w('cs:PLU digits')?></label>
							<div class="lc_num"><input type="number" id="wb_plu" name="wb_plu" class="cl_inp" min="1" max="6" value="<?=(int)$c['wb_plu']?>"></div>
						</div>
						<div class="lc_row">
							<label class="cl_lbl" for="wb_val"><?=$w('cs:Value digits')?></label>
							<div class="lc_num"><input type="number" id="wb_val" name="wb_val" class="cl_inp" min="1" max="6" value="<?=(int)$c['wb_val']?>"></div>
						</div>
						<div class="cl_small"><?=$w('cs:wb_example')?></div>
					</div>
				</div>
			</div>
			<?=$save?>
		</form>
		<? endif ?>

	</div>

	</section>

	<section class="cmp_tab" data-tab="c_tg">
	<div class="cmp_h2" id="c_tg"><i class="fal fa-bell"></i> <?=t::w('xp:cat Notify', 'Хабарламалар')?></div>
	<p class="cmp_lead"><?=$w('cs:lead_c_tg')?></p>
	<div class="cmp_grid">
		<? // 5. Telegram ?>
		<? if ($has('chat_send') || $has('chat_id')): ?>
		<div class="cl_box lc_set cmp_box" id="tg">
			<div class="cl_box_h"><div><i class="fab fa-telegram-plane"></i> <?=$w('cs:Telegram')?></div></div>
			<div class="lc_body">
				<div class="cmp_info">
					<? if ($has('chat_send')): $tgo = (int)$c['chat_send'] == 1 && trim((string)@$c['chat_id']) !== ''; ?><div><span><?=$w('cs:Send orders')?></span><b class="<?=($tgo ? 'cl_c_green' : '')?>"><?=($tgo ? $w('cs:On') : $w('cs:Off'))?></b></div><? endif ?>
					<? if ($has('chat_id') && trim((string)$c['chat_id']) !== ''): ?><div><span><?=$w('cs:Telegram group')?></span><b><?=$h(trim((string)@$c['tg_title']) ?: $w('cs:Connected'))?></b></div><? endif ?>
				</div>
				<div class="cl_small"><?=$w('cs:tg_note')?></div>
			</div>
		</div>
		<? endif ?>

	</div>

	<? // 6. Точкалар ?>
	</section>


	<section class="cmp_tab" data-tab="c_other">
	<div class="cmp_h2" id="c_other"><i class="fal fa-sliders-h"></i> <?=$w('cs:Other settings')?></div>
	<p class="cmp_lead"><?=$w('cs:lead_c_other2')?></p>
	<div class="cmp_links">
		<a href="/team/"><i class="fal fa-user-headset"></i><span><?=$w('cs:Staff')?></span><i class="far fa-angle-right"></i></a>
		<a href="/clients/cashback.php"><i class="fal fa-coins"></i><span><?=$w('cs:Cashback')?></span><i class="far fa-angle-right"></i></a>
		<a href="/clients/gift.php"><i class="fal fa-gift"></i><span><?=$w('cs:Gift')?></span><i class="far fa-angle-right"></i></a>
		<a href="/promo/"><i class="fal fa-tags"></i><span><?=$w('cs:Promotions')?></span><i class="far fa-angle-right"></i></a>
		<a href="/receipt/"><i class="fal fa-print"></i><span><?=$w('cs:Receipt')?></span><i class="far fa-angle-right"></i></a>
	</div>
	</section>

	<? endif ?>
</div>
<script>
// Точка қосу попапы
document.addEventListener('click', function (e) {
	var o = e.target.closest && e.target.closest('[data-pop]');
	if (o) { var d = document.getElementById(o.getAttribute('data-pop')); if (!d) return; if (d.showModal) d.showModal(); else d.setAttribute('open', ''); var i = d.querySelector('input[type=text]'); if (i) i.focus(); return; }
	var c = e.target.closest && e.target.closest('[data-close]');
	if (c) { var p = c.closest('dialog'); if (p) { if (p.close) p.close(); else p.removeAttribute('open'); } return; }
	if (e.target.tagName === 'DIALOG' && e.target.close) e.target.close(); // фонды басса жабылады
});
// Компания баптаулары: санаттар — бөлек табтар, URL #хэште сақталады
(function () {
	var cur = '';
	function show(h, scroll) {
		var tabs = document.querySelectorAll('.cmp_tab'); if (!tabs.length) return;
		var t = h ? document.querySelector('.cmp_tab[data-tab="' + h + '"]') : null;
		if (!t && h) { var el = document.getElementById(h); if (el && el.closest) t = el.closest('.cmp_tab'); }
		if (!t) t = document.querySelector('.cmp_tab[data-tab="' + cur + '"]') || tabs[0];
		cur = t.getAttribute('data-tab');
		tabs.forEach(function (x) { x.hidden = x !== t; x.setAttribute('data-ok', '1'); });
		document.querySelectorAll('.cmp_cats a').forEach(function (a) { a.classList.toggle('on', a.getAttribute('href') === '#' + cur); });
		if (scroll) window.scrollTo(0, 0);
	}
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('.cmp_cats a'); if (!a) return;
		e.preventDefault();
		var h = a.getAttribute('href').slice(1);
		try { history.replaceState(null, '', '#' + h); } catch (er) {}
		show(h, true);
	});
	window.addEventListener('hashchange', function () { show(location.hash.slice(1), false); });
	show(location.hash.slice(1), false);
	// AJAX сақтаудан кейін бет ішкі HTML-і ауысады: сол табты қайта ашамыз
	if (window.MutationObserver) new MutationObserver(function () {
		if (document.querySelector('.cmp_tab:not([data-ok])')) show(cur, false);
	}).observe(document.body, { childList: true, subtree: true });
})();
</script>

<? include "../block/footer.php"; ?>
