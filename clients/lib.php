<?
	// Клиенттер: база, тапсырыстармен байланыс, көмекші функциялар.
	// Клиенттер `company_client` кестесінде, жұмысшылардың `user` кестесінен бөлек сақталады.
	// Тапсырыс клиентке retail_orders.client_id арқылы байланысады (телефон бойынша).

	class clients {

		// Төленген және қайтарылмаған тапсырыс
		const OK = "ro.paid = 1 and ro.order_status not in (5, 6, 10)";

		// Кестені және client_id бағанын жасау (бір рет, кейін ештеңе істемейді)
		public static function install() {
			db::query("CREATE TABLE IF NOT EXISTS `company_client` (
				`id` int(11) NOT NULL AUTO_INCREMENT,
				`company_id` int(11) NOT NULL,
				`phone` varchar(15) NOT NULL,
				`name` varchar(255) DEFAULT NULL,
				`address` text DEFAULT NULL,
				`note` text DEFAULT NULL,
				`archive` tinyint(1) NOT NULL DEFAULT 0,
				`orders_cnt` int(11) NOT NULL DEFAULT 0,
				`total_sum` int(11) NOT NULL DEFAULT 0,
				`first_dt` datetime DEFAULT NULL,
				`last_dt` datetime DEFAULT NULL,
				`ins_dt` datetime NOT NULL DEFAULT current_timestamp(),
				`upd_dt` datetime DEFAULT NULL,
				PRIMARY KEY (`id`),
				UNIQUE KEY `company_phone` (`company_id`, `phone`),
				KEY `last_dt` (`last_dt`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

			if (!mysqli_num_rows(db::query("SHOW COLUMNS FROM `retail_orders` LIKE 'client_id'"))) {
				db::query("ALTER TABLE `retail_orders` ADD COLUMN `client_id` int(11) DEFAULT NULL AFTER `phone`");
				db::query("ALTER TABLE `retail_orders` ADD KEY `client_id` (`client_id`)");
			}

			// Сырттан (SayFood т.б.) көшірілген тарих: sync() оны біздің тапсырыстарға қосады
			if (!mysqli_num_rows(db::query("SHOW COLUMNS FROM `company_client` LIKE 'ext_orders_cnt'"))) {
				db::query("ALTER TABLE `company_client`
					ADD COLUMN `ext_orders_cnt` int(11) NOT NULL DEFAULT 0 COMMENT 'сырттан көшірілген тапсырыс саны',
					ADD COLUMN `ext_total_sum` int(11) NOT NULL DEFAULT 0 COMMENT 'сырттан көшірілген сома',
					ADD COLUMN `ext_first_dt` datetime DEFAULT NULL,
					ADD COLUMN `ext_last_dt` datetime DEFAULT NULL");
			}
		}

		// user_id жоқ клиенттерге user жасап, байлау (user = барлық адам, логин = телефон)
		public static function link_users() {
			db::query("insert ignore into `user` (`name`, `phone`, `ins_dt`)
				select COALESCE(MAX(NULLIF(TRIM(c.name), '')), ''), c.phone, MIN(c.ins_dt)
				from company_client c where c.user_id is null group by c.phone");
			db::query("update company_client c join `user` u on u.phone = c.phone set c.user_id = u.id where c.user_id is null");
		}

		// Телефонды 10 санға келтіру: "8 (705) 893-77-45", "87058937745", "+77058937745" -> "7058937745"
		public static function norm_phone($p) {
			$d = preg_replace('/\D+/', '', (string)$p);
			if (strlen($d) == 11 && ($d[0] == '8' || $d[0] == '7')) $d = substr($d, 1);
			return (strlen($d) == 10 && $d[0] == '7') ? $d : '';
		}

		// Әдемі телефон: 8 (705) 893-77-45
		public static function phone_view($p) {
			$p = (string)$p;
			if (strlen($p) != 10) return htmlspecialchars($p);
			return '8 ('.substr($p, 0, 3).') '.substr($p, 3, 3).'-'.substr($p, 6, 2).'-'.substr($p, 8, 2);
		}

		// Әдемі күн: 23 қаз 2026, 14:05
		public static function dt($v, $time = true) {
			if (!$v || substr($v, 0, 4) == '0000') return '—';
			$m = ['', t::w('k:қаң~2', 'қаң'), t::w('k:ақп~2', 'ақп'), t::w('k:нау~2', 'нау'), t::w('k:сәу~2', 'сәу'), t::w('k:мам~2', 'мам'), t::w('k:мау~2', 'мау'), t::w('k:шіл~2', 'шіл'), t::w('k:там~2', 'там'), t::w('k:қыр~2', 'қыр'), t::w('k:қаз~2', 'қаз'), t::w('k:қар~2', 'қар'), t::w('k:жел~2', 'жел')];
			$t = strtotime($v);
			$s = date('j', $t).' '.$m[(int)date('n', $t)];
			if (date('Y', $t) != date('Y')) $s .= ' '.date('Y', $t);
			if ($time) $s .= ', '.date('H:i', $t);
			return $s;
		}
		public static function month($ym) {
			$m = ['', t::w('k:Қаң', 'Қаң'), t::w('k:Ақп', 'Ақп'), t::w('k:Нау', 'Нау'), t::w('k:Сәу', 'Сәу'), t::w('k:Мам', 'Мам'), t::w('k:Мау', 'Мау'), t::w('k:Шіл', 'Шіл'), t::w('k:Там', 'Там'), t::w('k:Қыр', 'Қыр'), t::w('k:Қаз', 'Қаз'), t::w('k:Қар', 'Қар'), t::w('k:Жел', 'Жел')];
			return $m[(int)substr($ym, 5, 2)];
		}
		public static function ago($v) {
			if (!$v) return '';
			$d = (int)floor((time() - strtotime($v)) / 86400);
			if ($d <= 0) return t::w('k:бүгін', 'бүгін');
			if ($d == 1) return t::w('k:кеше', 'кеше');
			return $d.t::w('k: күн бұрын', ' күн бұрын');
		}
		public static function sum($v) { return number_format((int)$v, 0, '', ' ').' ₸'; }

		// Клиент қарызы (pos кассасы, 006_debt_return.sql): қарызға сатылған тапсырыстардың қалдығы + ескі «қарызға» (төленбеген, Аяқталды).
		// $client = 0 → [client_id => қарыз] бүкіл компания бойынша. Кесте жоқ болса бос.
		public static function debts($cmp, $client = 0) {
			try {
				if (!mysqli_num_rows(db::query("SHOW COLUMNS FROM `retail_orders` LIKE 'debt_sum'")) || !mysqli_num_rows(db::query("SHOW TABLES LIKE 'client_debt_pay'")) || !mysqli_num_rows(db::query("SHOW TABLES LIKE 'retail_return'"))) return [];
			} catch (Throwable $e) { return []; }
			$cmp = (int)$cmp; $cw = $client ? " and o.client_id = ".(int)$client : '';
			$r = [];
			$q = db::query("select o.client_id, sum(o.debt_sum - ifnull((select sum(p.amount) from client_debt_pay p where p.order_id = o.id), 0)
				- ifnull((select sum(x.debt_off) from retail_return x where x.order_id = o.id), 0)) d
				from retail_orders o where o.company_id = '$cmp' and o.debt_sum > 0 and o.paid = 1 and o.client_id is not null and (o.order_status is null or o.order_status not in (5, 6, 10))$cw group by o.client_id");
			while ($q && $x = mysqli_fetch_assoc($q)) if ((int)$x['d'] > 0) $r[(int)$x['client_id']] = (int)$x['d'];
			$q = db::query("select o.client_id, sum(o.total) d from retail_orders o where o.company_id = '$cmp' and o.payment_method = 'unpaid' and o.order_status = 4 and o.client_id is not null$cw group by o.client_id");
			while ($q && $x = mysqli_fetch_assoc($q)) $r[(int)$x['client_id']] = ($r[(int)$x['client_id']] ?? 0) + (int)$x['d'];
			return $r;
		}
		// Қарыз төлемдері (соңғылары, компактты)
		public static function debt_pays($cmp, $client, $limit = 15) {
			try { if (!mysqli_num_rows(db::query("SHOW TABLES LIKE 'client_debt_pay'"))) return []; } catch (Throwable $e) { return []; }
			$q = db::query("select p.*, o.number onum, u.name uname from client_debt_pay p left join retail_orders o on o.id = p.order_id left join user u on u.id = p.user_id
				where p.company_id = '".(int)$cmp."' and p.client_id = '".(int)$client."' order by p.id desc limit ".(int)$limit);
			$a = []; while ($q && $x = mysqli_fetch_assoc($q)) $a[] = $x;
			return $a;
		}

		// Сегмент (барлық уақыт бойынша)
		public static function segment($c) {
			$cnt = (int)$c['orders_cnt'];
			if ($c['archive']) return ['archive', t::w('k:Архив', 'Архив')];
			if ($cnt >= 2 && $c['last_dt'] && strtotime($c['last_dt']) < time() - 30 * 86400) return ['sleep', t::w('k:Ұйықтап қалған', 'Ұйықтап қалған')];
			if ($cnt >= 5) return ['loyal', t::w('k:Тұрақты', 'Тұрақты')];
			if ($cnt >= 2) return ['back', t::w('k:Қайта келген', 'Қайта келген')];
			return ['new', t::w('k:Жаңа', 'Жаңа')];
		}

		// Тапсырыстарды клиенттерге байланыстыру және кэшті жаңарту
		public static function sync($company) {
			$company = (int)$company;

			// Соңғы 3 күнде телефоны өзгерген тапсырыстарды қайта байланыстыру
			$rc = db::query("select ro.id, ro.phone, ro.client_id, c.phone cphone from retail_orders ro
				left join company_client c on c.id = ro.client_id
				where ro.client_id is not null and ro.ins_dt > NOW() - INTERVAL 3 DAY");
			while ($rc && $r = mysqli_fetch_assoc($rc)) {
				if (self::norm_phone($r['phone']) !== (string)$r['cphone']) db::query("update retail_orders set client_id = NULL where id = '".(int)$r['id']."'");
			}

			// Байланыспаған тапсырыстар: телефондарды жинап, бір сұраумен байланыстыру
			$q = db::query("select id, company_id, phone, ins_dt from retail_orders
				where client_id is null and phone is not null and phone <> '' and company_id is not null");
			if ($q && mysqli_num_rows($q)) {
				db::query("CREATE TEMPORARY TABLE IF NOT EXISTS tmp_cl (oid int NOT NULL PRIMARY KEY, company_id int, ph varchar(15), dt datetime, KEY k (company_id, ph))
					ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
				db::query("TRUNCATE tmp_cl");
				$rows = [];
				while ($r = mysqli_fetch_assoc($q)) {
					$dt = mysqli_real_escape_string(db::$connect, (string)$r['ins_dt']);
					$rows[] = "('".(int)$r['id']."', '".(int)$r['company_id']."', '".self::norm_phone($r['phone'])."', '$dt')";
					if (count($rows) >= 1000) { db::query("insert into tmp_cl values ".implode(',', $rows)); $rows = []; }
				}
				if ($rows) db::query("insert into tmp_cl values ".implode(',', $rows));

				// жаңа клиенттер (ph бос болса телефон дұрыс емес)
				db::query("insert ignore into company_client (company_id, phone, ins_dt)
					select company_id, ph, MIN(dt) from tmp_cl where ph <> '' group by company_id, ph");
				self::link_users();
				// тапсырысқа client_id қою (0 = телефон дұрыс емес)
				db::query("update retail_orders ro
					join tmp_cl t on t.oid = ro.id
					left join company_client c on c.company_id = t.company_id and c.phone = t.ph and t.ph <> ''
					set ro.client_id = IFNULL(c.id, 0)
					where ro.client_id is null");
				db::query("DROP TEMPORARY TABLE IF EXISTS tmp_cl");
			}

			// Кэш: саны, сомасы, алғашқы/соңғы күн, соңғы мекенжай
			db::query("update company_client c left join (
					select ro.client_id, COUNT(*) cnt, SUM(ro.total) s, MIN(ro.ins_dt) f, MAX(ro.ins_dt) l
					from retail_orders ro where ro.company_id = '$company' and ro.client_id > 0 and ".self::OK."
					group by ro.client_id
				) a on a.client_id = c.id
				set c.orders_cnt = IFNULL(a.cnt, 0) + c.ext_orders_cnt,
					c.total_sum = IFNULL(a.s, 0) + c.ext_total_sum,
					c.first_dt = IF(c.ext_first_dt IS NOT NULL AND (a.f IS NULL OR c.ext_first_dt < a.f), c.ext_first_dt, a.f),
					c.last_dt = IF(c.ext_last_dt IS NOT NULL AND (a.l IS NULL OR c.ext_last_dt > a.l), c.ext_last_dt, a.l)
				where c.company_id = '$company'");
			db::query("update company_client c set c.address = (
					select ro.address from retail_orders ro where ro.client_id = c.id and ro.address is not null and ro.address <> '' order by ro.ins_dt desc limit 1
				) where c.company_id = '$company' and (c.address is null or c.address = '')");
		}

		// Кезең: ?p=d|w|m|y (Күндік | Апталық | Айлық | Жылдық), ?d=YYYY-MM-DD — қай кезең (‹ › арқылы)
		public static function period() {
			$p = @$_GET['p'];
			if (!in_array($p, ['d', 'w', 'm', 'y'], true)) $p = 'm';
			$today = date('Y-m-d', time() - 6 * 3600); // жұмыс күні 06:00-ден
			$ad = $today;
			if (preg_match('/^20\d{2}-\d{2}-\d{2}$/', (string)@$_GET['d']) && strtotime($_GET['d'])) $ad = date('Y-m-d', strtotime($_GET['d']));
			$at = strtotime($ad);
			$ml = ['', t::w('k:қаңтар~2', 'қаңтар'), t::w('k:ақпан~2', 'ақпан'), t::w('k:наурыз~2', 'наурыз'), t::w('k:сәуір~2', 'сәуір'), t::w('k:мамыр~2', 'мамыр'), t::w('k:маусым~2', 'маусым'), t::w('k:шілде~2', 'шілде'), t::w('k:тамыз~2', 'тамыз'), t::w('k:қыркүйек~2', 'қыркүйек'), t::w('k:қазан~2', 'қазан'), t::w('k:қараша~2', 'қараша'), t::w('k:желтоқсан~2', 'желтоқсан')];
			$mn = ['', t::w('k:Қаңтар', 'Қаңтар'), t::w('k:Ақпан', 'Ақпан'), t::w('k:Наурыз', 'Наурыз'), t::w('k:Сәуір', 'Сәуір'), t::w('k:Мамыр', 'Мамыр'), t::w('k:Маусым', 'Маусым'), t::w('k:Шілде', 'Шілде'), t::w('k:Тамыз', 'Тамыз'), t::w('k:Қыркүйек', 'Қыркүйек'), t::w('k:Қазан', 'Қазан'), t::w('k:Қараша', 'Қараша'), t::w('k:Желтоқсан', 'Желтоқсан')];
			if ($p == 'd') {
				$f = $t = $ad;
				$prev = date('Y-m-d', strtotime('-1 day', $at)); $next = date('Y-m-d', strtotime('+1 day', $at));
				$title = intval(date('j', $at)).' '.$ml[intval(date('n', $at))].($ad == $today ? t::w('k: · бүгін', ' · бүгін') : '');
			} elseif ($p == 'w') {
				$ws = strtotime('-'.(intval(date('N', $at)) - 1).' day', $at); $we = strtotime('+6 day', $ws);
				$f = date('Y-m-d', $ws); $t = date('Y-m-d', $we);
				$prev = date('Y-m-d', strtotime('-7 day', $ws)); $next = date('Y-m-d', strtotime('+7 day', $ws));
				$title = intval(date('j', $ws)).(date('n', $ws) != date('n', $we) ? ' '.$ml[intval(date('n', $ws))] : '').' – '.intval(date('j', $we)).' '.$ml[intval(date('n', $we))].($today >= $f && $today <= $t ? t::w('k: · осы апта', ' · осы апта') : '');
			} elseif ($p == 'm') {
				$f = date('Y-m-01', $at); $t = date('Y-m-t', $at);
				$prev = date('Y-m-d', strtotime("$f -1 month")); $next = date('Y-m-d', strtotime("$f +1 month"));
				$title = $mn[intval(date('n', $at))].' '.date('Y', $at);
			} else {
				$yy = date('Y', $at); $f = "$yy-01-01"; $t = "$yy-12-31";
				$prev = ($yy - 1).'-01-01'; $next = ($yy + 1).'-01-01';
				$title = $yy.t::w('k: жыл', ' жыл');
			}
			return [
				'p' => $p, 'from' => $f, 'to' => $t, 'title' => $title, 'prev' => $prev, 'next' => $next,
				'is_next' => $next <= $today, // болашаққа өтпейміз
				'start' => $f.' 06:00:00',
				'end' => date('Y-m-d 06:00:00', strtotime($t.' +1 day')),
			];
	}
	}
