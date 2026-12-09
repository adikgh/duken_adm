<?
	// ОПиУ (күндік кіріс/шығыс) — Google кестедегі «Kuimak / ОПиУ по расчету» құрылымы.
	// Жолдар осы жерде анықталады. Түрлері:
	//   auto — базадан өзі есептеледі (сатылым, тапсырыс саны, курьер жалақысы)
	//   in   — қолмен енгізіледі (сұр ұяшықтар), company_pnl кестесінде сақталады
	//   sum  — басқа жолдардың қосындысы
	//   calc — формула (пайыз, орташа чек т.б.), JS ішінде есептеледі
	// fmt: m — ақша, c — дана, p — пайыз

	// Кесте жоқ болса, өзі құрылады (тек жаңа бос кесте, бар деректерге тимейді)
	function rnp_table() {
		db::query("CREATE TABLE IF NOT EXISTS `company_pnl` (
			`id` int(11) NOT NULL AUTO_INCREMENT,
			`company_id` int(11) NOT NULL,
			`branch_id` int(11) NOT NULL DEFAULT 0 COMMENT '0 = бүкіл компания (ортақ шығын)',
			`day` date NOT NULL COMMENT 'жоспар үшін айдың 1-күні',
			`plan` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = айлық жоспар',
			`row_key` varchar(40) NOT NULL,
			`amount` bigint(20) NOT NULL DEFAULT 0,
			`upd_by` int(11) DEFAULT NULL,
			`upd_dt` datetime DEFAULT NULL,
			PRIMARY KEY (`id`),
			UNIQUE KEY `company_branch_plan_day_row` (`company_id`, `branch_id`, `plan`, `day`, `row_key`),
			KEY `company_day` (`company_id`, `day`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='ОПиУ: күндік шығындар мен жоспар'");
	}

	// ---------- Точкалар (2026-12-05: біріктірілген компания) ----------
	// company_pnl.branch_id: 0 = бүкіл компанияның ортақ шығыны, N = тек сол точканың шығыны.
	// Точка көрінісінде: сатылым/тапсырыс/курьер — сол точканың тапсырыстарынан; қолмен жазылғандар — точканың өзінікі
	// + ортақ шығынның үлесі. Үлес company.cost_split бойынша: orders (тапсырыс саны, әдепкі) | sales (сатылым) | fixed (company_branch.cost_share %).
	// «Себес продукт» (cost) ортақ жазылса — точканың қоймасынан сатылған тауардың құны бойынша (stock_move sale × product.cost_price), дерек жоқ болса сатылым үлесімен.
	function rnp_col_ok($t, $c) { $q = db::query("SHOW COLUMNS FROM `$t` LIKE '$c'"); return $q && mysqli_num_rows($q) > 0; }
	function rnp_branches($company) {
		$b = [];
		$q = db::query("select id, name from company_branch where company_id = '".intval($company)."' order by number asc, id asc");
		while ($q && $r = mysqli_fetch_assoc($q)) $b[intval($r['id'])] = $r['name'];
		return $b;
	}
	function rnp_fbranch($branches) { $f = intval(@$_GET['branch']); return (count($branches) > 1 && isset($branches[$f])) ? $f : 0; }

	// [баған => үлес 0..1] екі түрі: 'sh' — ортақ шығын, 'cost' — себес
	function rnp_shares($company, $fb, $branches, $cols, $b_ord, $p_start, $p_to) {
		$company = intval($company); $fb = intval($fb);
		$sh = []; $cs = [];
		foreach ($cols as $d) { $sh[$d] = 1; $cs[$d] = 1; }
		if (!$fb) return ['sh' => $sh, 'cost' => $cs];
		$cmp = mysqli_fetch_assoc(db::query("select * from company where id = '$company'"));
		$mode = in_array(@$cmp['cost_split'], ['orders', 'sales', 'fixed'], true) ? $cmp['cost_split'] : 'orders';
		// бекітілген %: бос болса — тең бөлінеді
		$fx = 1 / max(1, count($branches));
		if (rnp_col_ok('company_branch', 'cost_share')) {
			$set = 0; $n_null = 0; $mine = null;
			$q = db::query("select id, cost_share from company_branch where company_id = '$company'");
			while ($q && $r = mysqli_fetch_assoc($q)) { if ($r['cost_share'] === null) $n_null++; else $set += floatval($r['cost_share']); if (intval($r['id']) == $fb) $mine = $r['cost_share']; }
			$fx = $mine !== null ? floatval($mine) / 100 : ($n_null ? max(0, 100 - $set) / 100 / $n_null : 0);
		}
		$ok_st = "order_status in (1, 8, 2, 11, 3, 9, 4)";
		$ord = []; $sal = [];
		$q = db::query("select $b_ord as d, SUM(IF(branch_id = '$fb', 1, 0)) as cb, COUNT(*) as ca, SUM(IF(branch_id = '$fb', total, 0)) as sb, SUM(total) as sa
			from retail_orders where company_id = '$company' and number is not null and $ok_st and ins_dt >= '$p_start' and ins_dt < '$p_to' group by d");
		while ($q && $r = mysqli_fetch_assoc($q)) {
			if (intval($r['ca'])) $ord[$r['d']] = intval($r['cb']) / intval($r['ca']);
			if (floatval($r['sa']) > 0) $sal[$r['d']] = floatval($r['sb']) / floatval($r['sa']);
		}
		// «Себес продукт» үлесі: сатылған тауардың құны (stock_move sale/return × product.cost_price), қоймасы бойынша точкаға бөлінеді
		$raw = [];
		$tq = db::query("show tables like 'stock_move'");
		if ($tq && mysqli_num_rows($tq) && rnp_col_ok('product', 'cost_price')) {
			$q = db::query("select ".str_replace('ins_dt', 'm.ins_dt', $b_ord)." as d, SUM(IF(w.branch_id = '$fb', -m.qty * p.cost_price, 0)) as cb, SUM(-m.qty * p.cost_price) as ca
				from stock_move m join product p on p.id = m.product_id left join stock_warehouse w on w.id = m.warehouse_id
				where m.company_id = '$company' and m.type in ('sale', 'return') and m.ins_dt >= '$p_start' and m.ins_dt < '$p_to' group by d");
			while ($q && $r = mysqli_fetch_assoc($q)) if (floatval($r['ca']) > 0) $raw[$r['d']] = floatval($r['cb']) / floatval($r['ca']);
		}
		foreach ($cols as $d) {
			$sh[$d] = $mode == 'fixed' ? $fx : ($mode == 'sales' ? ($sal[$d] ?? $fx) : ($ord[$d] ?? $fx));
			$cs[$d] = $raw[$d] ?? ($sal[$d] ?? $sh[$d]);
		}
		return ['sh' => $sh, 'cost' => $cs, 'mode' => $mode];
	}

	// Қолмен жазылғандар (company_pnl, plan = 0): [баған][row_key] => сома. $fb = 0 — бәрі қосылады.
	function rnp_pnl_vals($company, $fb, $shares, $b_pnl, $r_start, $r_end, $keys_sql = '') {
		$company = intval($company); $fb = intval($fb);
		$out = [];
		$has_b = rnp_col_ok('company_pnl', 'branch_id');
		$bc = $has_b ? 'branch_id' : '0';
		$bw = ($fb && $has_b) ? " and branch_id in (0, '$fb')" : '';
		$q = db::query("select $b_pnl as d, row_key, $bc as b, SUM(amount) as amount from company_pnl
			where company_id = '$company' and `plan` = 0 and `day` >= '$r_start' and `day` < '$r_end'$bw$keys_sql group by d, row_key, b");
		while ($q && $r = mysqli_fetch_assoc($q)) {
			$d = $r['d']; $k = $r['row_key']; $a = floatval($r['amount']);
			if ($fb && !intval($r['b'])) $a *= $k == 'cost' ? ($shares['cost'][$d] ?? 1) : ($shares['sh'][$d] ?? 1);
			$out[$d][$k] = (isset($out[$d][$k]) ? $out[$d][$k] : 0) + $a;
		}
		foreach ($out as $d => $x) foreach ($x as $k => $v) $out[$d][$k] = intval(round($v));
		return $out;
	}
	// Точка ауыстырғышы (Статистика бетіндегідей)
	function rnp_branch_seg($branches, $fb, $q_period) {
		if (count($branches) < 2) return '';
		$h = '<div class="rnp_seg rnp_seg_sub"><a class="rnp_seg_i'.(!$fb ? ' rnp_seg_act' : '').'" href="?'.htmlspecialchars($q_period).'">'.t::h('All', 'Барлығы').'</a>';
		foreach ($branches as $id => $n) $h .= '<a class="rnp_seg_i'.($fb == $id ? ' rnp_seg_act' : '').'" href="?'.htmlspecialchars($q_period).'&branch='.$id.'">'.htmlspecialchars($n).'</a>';
		return $h.'</div>';
	}

	// Дүкен: бір сату арнасы — касса (тапсырыс түрі ескерілмейді, opiu/index.php бәрін 2-ге жинайды)
	function rnp_channels() {
		return [2 => t::w('pnl:Kassa sales', 'Касса сатылымы')];
	}

	// $types — компанияда бар тапсырыс түрлері (сатылымы бар)
	function rnp_rows($types) {
		$ch = rnp_channels();
		$r = [];

		// ---------- Сатылым ----------
		$s = []; $c = [];
		foreach ($types as $t) { $s[] = 's_t'.$t; $c[] = 'c_t'.$t; }
		$r[] = ['k' => 'sales', 'n' => t::w('pnl:Total sales', 'Жалпы сатылым'), 't' => 'sum', 'of' => $s, 'fmt' => 'm', 'st' => 'hd_g'];
		$r[] = ['k' => 'orders', 'n' => t::w('Kassa receipts', 'Чек саны'), 't' => 'sum', 'of' => $c, 'fmt' => 'c', 'st' => 'b'];
		$r[] = ['k' => 'avg', 'n' => t::w('Average check', 'Орташа чек'), 't' => 'calc', 'f' => ['div', 'sales', 'orders'], 'fmt' => 'm', 'st' => 'b'];
		foreach ($types as $t) {
			$r[] = ['k' => 's_t'.$t, 'n' => $ch[$t] ?? sprintf(t::w('Type %s', 'Түр %s'), $t), 't' => 'auto', 'fmt' => 'm', 'st' => 'grp'];
			$r[] = ['k' => 'c_t'.$t, 'n' => t::w('Kassa receipts', 'Чек саны'), 't' => 'auto', 'fmt' => 'c', 'st' => 'l1'];
			$r[] = ['k' => 'a_t'.$t, 'n' => t::w('Average check', 'Орташа чек'), 't' => 'calc', 'f' => ['div', 's_t'.$t, 'c_t'.$t], 'fmt' => 'm', 'st' => 'l1'];
		}
		$r[] = ['k' => 'ret_a', 'n' => t::w('pnl:Returns (auto, deducted from sales)', 'Қайтарулар (автомат, сатылымнан шегерілген)'), 't' => 'auto', 'fmt' => 'm', 'st' => 'b']; // retail_return құжаттары, сатылымнан шегерілген
		$r[] = ['k' => '', 't' => 'gap'];

		// ---------- Айнымалы шығындар ----------
		$r[] = ['k' => 'var', 'n' => t::w('pnl:Variable costs', 'Айнымалы шығындар'), 't' => 'sum', 'of' => ['gen', 'mkt'], 'fmt' => 'm', 'st' => 'hd_d'];
		$r[] = ['k' => 'gen', 'n' => t::w('pnl:General costs', 'Жалпы шығындар'), 't' => 'sum', 'of' => ['cost', 'var_other'], 'fmt' => 'm', 'st' => 'grp'];
		// «Возврат» қолмен енгізу жолы алынды (2026-12-09): қайтарулар retail_return-нен автомат шегеріледі (ret_a), екі рет есептелмесін
		$r[] = ['k' => 'cost', 'n' => t::w('pnl:Cost of goods', 'Тауар себесі'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => 'cost_p', 'n' => t::w('pnl:Cost share, %', 'Себес үлесі, %'), 't' => 'calc', 'f' => ['pct', 'cost', 'sales'], 'fmt' => 'p', 'st' => 'l1'];
		$r[] = ['k' => 'var_other', 'n' => t::w('pnl:Other', 'Басқада'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => '', 't' => 'gap'];
		$r[] = ['k' => 'mkt', 'n' => t::w('pnl:Marketing', 'Маркетинг'), 't' => 'sum', 'of' => ['m_t_hall', 'm_tiktok', 'm_print', 'm_other'], 'fmt' => 'm', 'st' => 'grp'];
		$r[] = ['k' => 'mkt_cpo', 'n' => t::w('pnl:Cost per receipt', 'Бір чектің бағасы'), 't' => 'calc', 'f' => ['div', 'mkt', 'orders'], 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => 'm_t_hall', 'n' => t::w('pnl:Targeted ads', 'Таргет'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => 'm_tiktok', 'n' => t::w('pnl:TikTok', 'Тик-ток'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => 'm_print', 'n' => t::w('pnl:Promotional materials', 'Жарнамалық материалдар'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => 'm_other', 'n' => t::w('pnl:Other', 'Басқада'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => '', 't' => 'gap'];

		// ---------- Маржа ----------
		$r[] = ['k' => 'margin', 'n' => t::w('pnl:Margin profit', 'Маржа пайдасы'), 't' => 'calc', 'f' => ['sub', 'sales', 'var'], 'fmt' => 'm', 'st' => 'hd_o'];
		$r[] = ['k' => 'margin_p', 'n' => t::w('pnl:Margin, %', 'Маржинальность, %'), 't' => 'calc', 'f' => ['pct', 'margin', 'sales'], 'fmt' => 'p', 'st' => 'b'];
		$r[] = ['k' => 'roi', 'n' => t::w('pnl:ROI', 'ROI (ақталымы)'), 't' => 'calc', 'f' => ['pct', 'margin', 'var'], 'fmt' => 'p', 'st' => 'b'];
		$r[] = ['k' => '', 't' => 'gap'];

		// ---------- Тұрақты шығындар ----------
		$r[] = ['k' => 'fix', 'n' => t::w('pnl:Fixed costs', 'Тұрақты шығындар'), 't' => 'sum', 'of' => ['f_rent', 'f_util', 'f_net', 'f_bank', 'f_other', 'staff', 'own'], 'fmt' => 'm', 'st' => 'hd_d'];
		$r[] = ['k' => 'f_rent', 'n' => t::w('c2 Rent', 'Аренда'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => 'f_util', 'n' => t::w('pnl:Utilities', 'Коммуналдық төлемдер'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => 'f_net', 'n' => t::w('pnl:Communication, Internet, TV', 'Байланыс, Internet, ТВ'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => 'f_bank', 'n' => t::w('pnl:Bank fees', 'Банктік шығындар'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => 'f_other', 'n' => t::w('pnl:Other', 'Басқада'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => '', 't' => 'gap'];
		$r[] = ['k' => 'staff', 'n' => t::w('pnl:Staff salaries', 'Қызметкерлердің жалақысы'), 't' => 'sum', 'of' => ['st_agency', 'st_hall', 'st_other'], 'fmt' => 'm', 'st' => 'grp'];
		$r[] = ['k' => 'st_agency', 'n' => t::w('pnl:Marketing agency', 'Маркетинг агенттігі'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => 'st_hall', 'n' => t::w('pnl:Sellers, cashiers', 'Сатушылар, кассирлер'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => 'st_other', 'n' => t::w('pnl:Other', 'Басқада'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => '', 't' => 'gap'];
		$r[] = ['k' => 'own', 'n' => t::w('pnl:Management (owner share)', 'Басшылық (иесінің үлесі)'), 't' => 'sum', 'of' => ['own_hall'], 'fmt' => 'm', 'st' => 'grp'];
		$r[] = ['k' => 'own_hall', 'n' => t::w('pnl:Owner share', 'Иесінің үлесі'), 't' => 'in', 'fmt' => 'm', 'st' => 'l1'];
		$r[] = ['k' => '', 't' => 'gap'];

		// ---------- Нәтиже ----------
		$r[] = ['k' => 'ebitda', 'n' => t::w('pnl:Operating profit (EBITDA)', 'Операциялық пайда (EBITDA)'), 't' => 'calc', 'f' => ['sub', 'margin', 'fix'], 'fmt' => 'm', 'st' => 'hd_o'];
		$r[] = ['k' => 'ebitda_p', 'n' => t::w('pnl:EBITDA margin, %', 'EBITDA маржасы, %'), 't' => 'calc', 'f' => ['pct', 'ebitda', 'sales'], 'fmt' => 'p', 'st' => 'b'];
		$r[] = ['k' => '', 't' => 'gap'];
		$r[] = ['k' => 'invest', 'n' => t::w('pnl:Reinvestment', 'Қайта салым (вложение)'), 't' => 'in', 'fmt' => 'm', 'st' => 'hd_g'];
		$r[] = ['k' => 'net', 'n' => t::w('pnl:Net profit', 'Таза пайда'), 't' => 'calc', 'f' => ['add', 'ebitda', 'invest'], 'fmt' => 'm', 'st' => 'hd_n'];
		$r[] = ['k' => 'net_p', 'n' => t::w('pnl:Net profit margin, %', 'Таза пайда маржасы, %'), 't' => 'calc', 'f' => ['pct', 'net', 'sales'], 'fmt' => 'p', 'st' => 'b'];

		return $r;
	}

	// Сақтауға рұқсат етілген кілттер: күнге — тек «in», жоспарға — «in» мен «auto»
	function rnp_keys($rows, $plan) {
		$k = [];
		foreach ($rows as $r) if ($r['t'] == 'in' || ($plan && $r['t'] == 'auto')) $k[$r['k']] = 1;
		return $k;
	}

	// Дүкенде бір арна (касса)
	function rnp_types($company) { return [2]; }

	// Кезең: d — ай ішіндегі күндер, w — ай ішіндегі апталар (?m=YYYY-MM), m — жыл айлары (?y=YYYY).
	// Қайтарады: mode, cols (баған кілттері), heads (баған аттары), cur (бүгінгі баған), r_start/r_end (күн аралығы),
	// p_start/p_end/p_to (тапсырыс уақыты), b_ord/b_pnl (SQL топтау өрнегі), title, prev_link, next_link, ym
	function rnp_period($today_bd, $now_dt, $fill = true) {
		$m_names = ['', t::w('Month 1', 'Қаңтар'), t::w('Month 2', 'Ақпан'), t::w('Month 3', 'Наурыз'), t::w('Month 4', 'Сәуір'), t::w('Month 5', 'Мамыр'), t::w('Month 6', 'Маусым'), t::w('Month 7', 'Шілде'), t::w('Month 8', 'Тамыз'), t::w('Month 9', 'Қыркүйек'), t::w('Month 10', 'Қазан'), t::w('Month 11', 'Қараша'), t::w('Month 12', 'Желтоқсан')];
		$m_low = ['', t::w('Month 1 of', 'қаңтар'), t::w('Month 2 of', 'ақпан'), t::w('Month 3 of', 'наурыз'), t::w('Month 4 of', 'сәуір'), t::w('Month 5 of', 'мамыр'), t::w('Month 6 of', 'маусым'), t::w('Month 7 of', 'шілде'), t::w('Month 8 of', 'тамыз'), t::w('Month 9 of', 'қыркүйек'), t::w('Month 10 of', 'қазан'), t::w('Month 11 of', 'қараша'), t::w('Month 12 of', 'желтоқсан')];
		$wd = [t::w('Su', 'Жс'), t::w('Mo', 'Дс'), t::w('Tu', 'Сс'), t::w('We', 'Ср'), t::w('Th', 'Бс'), t::w('Fr', 'Жм'), t::w('Sa', 'Сб')];
		$w_full = [t::w('Sunday', 'Жексенбі'), t::w('Monday', 'Дүйсенбі'), t::w('Tuesday', 'Сейсенбі'), t::w('Wednesday', 'Сәрсенбі'), t::w('Thursday', 'Бейсенбі'), t::w('Friday', 'Жұма'), t::w('Saturday', 'Сенбі')];

		// f = Толтыру (бір күн, өзгертуге болады); d, w, m, y = Қарау/анализ (тек оқу)
		// $fill = false — бетте толтыру жоқ (РНП: бәрі базадан мен ОПиУ-дан), тек Қарау
		$mode = in_array(@$_GET['mode'], $fill ? ['f', 'w', 'm', 'y'] : ['w', 'm', 'y'], true) ? $_GET['mode'] : 'w'; // әдепкі — осы апта
		$pm = $mode == 'f' ? 'd' : $mode; // кезең түрі
		$by = ($mode == 'm' && @$_GET['by'] == 'w') ? 'w' : 'd'; // Ай ішінде: күндер не апталар
		$bd = "DATE(DATE_SUB(ins_dt, INTERVAL 6 HOUR))"; // жұмыс күні
		$cols = []; $heads = [];

		// Әр көрініс тек БІР кезеңді көрсетеді (2026-11-03 пайдаланушы талабы):
		// Күн — бір күн, Апта — бір апта (7 күн), Ай — бір ай (күндері), Жыл — бір жыл (айлары).
		// Кезең ?d=YYYY-MM-DD күні арқылы беріледі (ескі ?m=YYYY-MM, ?y=YYYY да жүреді).
		$ad = $today_bd;
		if (preg_match('/^20\d{2}-\d{2}-\d{2}$/', (string)@$_GET['d']) && strtotime($_GET['d'])) $ad = date('Y-m-d', strtotime($_GET['d']));
		elseif (preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', (string)@$_GET['m'])) $ad = $_GET['m'] == substr($today_bd, 0, 7) ? $today_bd : $_GET['m'].'-01';
		elseif (preg_match('/^20\d{2}$/', (string)@$_GET['y'])) $ad = $_GET['y'] == substr($today_bd, 0, 4) ? $today_bd : $_GET['y'].'-01-01';
		$at = strtotime($ad);
		$day_head = function ($t) use ($wd) { $w = intval(date('w', $t)); return [date('d.m', $t), $wd[$w], $w == 0 || $w == 6]; };

		if ($pm == 'd') {
			$r_start = $ad;
			$r_end = date('Y-m-d', strtotime('+1 day', $at));
			$cols[] = $ad; $heads[$ad] = $day_head($at);
			$title = intval(date('j', $at)).' '.$m_low[intval(date('n', $at))].', '.mb_strtolower($w_full[intval(date('w', $at))]).($ad == $today_bd ? ' · '.t::w('i:today', 'бүгін') : '');
			$prev_d = date('Y-m-d', strtotime('-1 day', $at)); $next_d = $r_end;
			$b_ord = $bd; $b_pnl = "`day`";
		} elseif ($pm == 'w') {
			$ws = strtotime('-'.(intval(date('N', $at)) - 1).' day', $at);
			$r_start = date('Y-m-d', $ws);
			$r_end = date('Y-m-d', strtotime('+7 day', $ws));
			for ($i = 0; $i < 7; $i++) { $t = strtotime("+$i day", $ws); $k = date('Y-m-d', $t); $cols[] = $k; $heads[$k] = $day_head($t); }
			$we = strtotime('+6 day', $ws);
			$title = intval(date('j', $ws)).(date('n', $ws) != date('n', $we) ? ' '.$m_low[intval(date('n', $ws))] : '').' – '.intval(date('j', $we)).' '.$m_low[intval(date('n', $we))].($today_bd >= $r_start && $today_bd < $r_end ? ' · '.t::w('this week', 'осы апта') : '');
			$prev_d = date('Y-m-d', strtotime('-7 day', $ws)); $next_d = $r_end;
			$b_ord = $bd; $b_pnl = "`day`";
		} elseif ($pm == 'm') {
			$r_start = date('Y-m-01', $at);
			$r_end = date('Y-m-d', strtotime("$r_start +1 month"));
			if ($by == 'w') {
				// Ай → Апталар: Дс–Жс апталар, ай шекарасында қиылады (қосындысы айға тең)
				$n = 0;
				for ($t = strtotime($r_start); $t < strtotime($r_end); $t = $e + 86400) {
					$e = strtotime('+'.(7 - intval(date('N', $t))).' day', $t);
					if ($e >= strtotime($r_end)) $e = strtotime($r_end) - 86400;
					$k = 'w'.date('Y-m-d', $t); $n++;
					$cols[] = $k; $heads[$k] = [date('d', $t).'–'.date('d.m', $e), sprintf(t::w('Week %d', '%d-апта'), $n), false];
					if ($today_bd >= date('Y-m-d', $t) && $today_bd <= date('Y-m-d', $e)) $cur_w = $k;
				}
				$b_ord = "CONCAT('w', GREATEST(DATE_SUB($bd, INTERVAL WEEKDAY($bd) DAY), DATE('$r_start')))";
				$b_pnl = "CONCAT('w', GREATEST(DATE_SUB(`day`, INTERVAL WEEKDAY(`day`) DAY), DATE('$r_start')))";
			} else
			for ($t = strtotime($r_start); $t < strtotime($r_end); $t = strtotime('+1 day', $t)) { $k = date('Y-m-d', $t); $cols[] = $k; $heads[$k] = $day_head($t); }
			$title = $m_names[intval(date('n', $at))].' '.date('Y', $at);
			$prev_d = date('Y-m-d', strtotime("$r_start -1 month")); $next_d = $r_end;
			if ($by != 'w') { $b_ord = $bd; $b_pnl = "`day`"; }
		} else {
			$yy = intval(date('Y', $at));
			$r_start = "$yy-01-01"; $r_end = ($yy + 1).'-01-01';
			for ($i = 1; $i <= 12; $i++) { $k = $yy.'-'.str_pad($i, 2, '0', STR_PAD_LEFT); $cols[] = $k; $heads[$k] = [$m_names[$i], (string)$yy, false]; }
			$title = str_replace('{y}', $yy, t::w('Year {y}', '{y} жыл'));
			$prev_d = ($yy - 1).'-01-01'; $next_d = $r_end;
			$b_ord = "DATE_FORMAT($bd, '%Y-%m')";
			$b_pnl = "DATE_FORMAT(`day`, '%Y-%m')";
		}
		// бүгін осы кезеңге кірсе, бүгінгі баған белгіленеді
		$cur = $pm == 'y' ? substr($today_bd, 0, 7) : (isset($cur_w) ? $cur_w : $today_bd);
		$q_br = intval(@$_GET['branch']) ? '&branch='.intval($_GET['branch']) : ''; // точка сүзгісі сілтемелерде сақталады
		$q_by = ($by == 'w' ? '&by=w' : '').$q_br;
		$prev_link = "?mode=$mode&d=$prev_d$q_by";
		$next_link = "?mode=$mode&d=$next_d$q_by";
		$single = $pm == 'd';

		// Күн | Апта | Ай | Жыл ауыстырғышы: таңдалған күн сақталады (бүгін кезеңде болса — бүгін)
		$keep = ($today_bd >= $r_start && $today_bd < $r_end) ? $today_bd : $r_start;
		$mode_names = ['w' => t::w('Week', 'Апта'), 'm' => t::w('Month', 'Ай'), 'y' => t::w('Year', 'Жыл')]; // «Күн» көрінісі алынды (пайдаланушы): апта әдепкі
		$q_keep = ($keep == $today_bd ? '' : '&d='.$keep).$q_br;
		// Негізгісі — Қарау (Күн | Апта | Ай | Жыл). Толтыру — оң жақтағы бөлек «Запис қосу» батырмасы, ол әрқашан БҮГІНГІ күнді ашады.
		$mode_seg = '<div class="rnp_seg">';
		foreach ($mode_names as $k => $n) $mode_seg .= '<a class="rnp_seg_i'.($k == $mode ? ' rnp_seg_act' : '').'" href="?mode='.$k.$q_keep.'">'.htmlspecialchars($n).'</a>';
		$mode_seg .= '</div>';
		// Ай: қалай бөлінеді — Күндер не Апталар
		if ($mode == 'm') $mode_seg .= '<div class="rnp_seg rnp_seg_sub"><a class="rnp_seg_i'.($by != 'w' ? ' rnp_seg_act' : '').'" href="?mode=m'.$q_keep.'">'.t::h('Days', 'Күндер').'</a><a class="rnp_seg_i'.($by == 'w' ? ' rnp_seg_act' : '').'" href="?mode=m'.$q_keep.'&by=w">'.t::h('Weeks', 'Апталар').'</a></div>';
		$mode_add = !$fill ? '' : '<a class="rnp_add'.($mode == 'f' ? ' rnp_add_act' : '').'" href="?mode=f'.$q_br.'"><i class="fal fa-pen"></i>'.t::h('Add entry', 'Запис қосу').'</a>';
		$mode_name = $mode == 'f' ? t::w('Fill in', 'Толтыру') : $mode_names[$mode];
		$ym = substr($r_start, 0, 7);

		$p_start = "$r_start 06:00:00";
		$p_end = "$r_end 06:00:00";
		$p_to = ($now_dt < $p_end) ? $now_dt : $p_end; // алдағы предзаказдар есепке кірмейді
		$q_period = 'mode='.$mode.($keep == $today_bd ? '' : '&d='.$keep).($by == 'w' ? '&by=w' : ''); // точка ауыстырғышы үшін
		return compact('q_period', 'q_br', 'mode', 'cols', 'heads', 'cur', 'r_start', 'r_end', 'p_start', 'p_end', 'p_to', 'b_ord', 'b_pnl', 'bd', 'title', 'prev_link', 'next_link', 'ym', 'mode_name', 'mode_seg', 'mode_add', 'single', 'by');
	}
