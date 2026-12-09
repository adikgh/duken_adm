<?
	// Есептер үшін қайтару құжаттары (retail_return, 006_debt_return.sql). Бір орында: есептер SQL-ды көшіріп жазбасын.
	//
	// Ережелер:
	//  - Қайтару өз күнімен (retail_return.ins_dt) есептеледі, түпнұсқа сатылым күні өзгермейді;
	//  - қайтарылған құны (total) = refund_sum + debt_off: клиентке қайтқан ақша + жабылған қарыз (қарыз ақша емес, бірақ түсімнен шегеріледі);
	//  - төлем түрлері бойынша (cash/qr/transfer) тек refund_sum шегеріледі (debt_off ақша қозғалысы емес);
	//  - тапсырыс кейін ескі статуспен (5/6/10) отказ болса — сатылым есептен өзі шығады, сондықтан оның қайтарулары шегерілмейді (екі рет шегерілмеу үшін);
	//  - тапсырыс саны (чек саны) қайтарумен азаймайды, тек сома, тауар саны мен төлем түрлері.
	// Бір кезең [from, to) компания (+ точка) бойынша. $expr — топтау өрнегі: r. (қайтару) және o. (тапсырыс) бағандары, ins_dt өзі r.ins_dt болады.
	class rrep {
		const BAD = '5, 6, 10';
		private static $ok = null;

		public static function ok() {
			if (self::$ok === null) {
				try {
					self::$ok = mysqli_num_rows(db::query("SHOW TABLES LIKE 'retail_return'")) > 0 && mysqli_num_rows(db::query("SHOW TABLES LIKE 'retail_return_item'")) > 0;
				} catch (Throwable $e) { self::$ok = false; }
			}
			return self::$ok;
		}

		public static function zero() { return ['n' => 0, 'total' => 0, 'refund' => 0, 'debt_off' => 0, 'cash' => 0, 'qr' => 0, 'transfer' => 0, 'bank' => 0]; }

		private static function cond($company, $from, $to, $branch) {
			$w = "r.company_id = ? and r.ins_dt >= ? and r.ins_dt < ? and o.number is not null and (o.order_status is null or o.order_status not in (".self::BAD."))";
			$p = [(int)$company, (string)$from, (string)$to];
			if ((int)$branch) { $w .= " and r.branch_id = ?"; $p[] = (int)$branch; }
			return [$w, $p];
		}
		private static function sel() {
			return "count(*) n, ifnull(sum(r.refund_sum + r.debt_off), 0) total, ifnull(sum(r.refund_sum), 0) refund, ifnull(sum(r.debt_off), 0) debt_off,
				ifnull(sum(case when r.method = 'cash' then r.refund_sum end), 0) cash, ifnull(sum(case when r.method = 'qr' then r.refund_sum end), 0) qr,
				ifnull(sum(case when r.method = 'transfer' then r.refund_sum end), 0) transfer, ifnull(sum(case when r.method = 'bank' then r.refund_sum end), 0) bank";
		}
		private static function ints($r) { foreach (self::zero() as $k => $v) $r[$k] = (int)@$r[$k]; return $r; }

		// Кезеңнің жалпы қосындысы
		public static function sum($company, $from, $to, $branch = 0) {
			if (!self::ok()) return self::zero();
			[$w, $p] = self::cond($company, $from, $to, $branch);
			$r = stk::row("select ".self::sel()." from retail_return r join retail_orders o on o.id = r.order_id where $w", $p);
			return self::ints((array)$r);
		}

		// Топтап: [кілт => қосынды]. Мысалы 'DATE(DATE_SUB(ins_dt, INTERVAL 6 HOUR))', 'o.order_type', 'r.branch_id', 'r.user_id', 'HOUR(ins_dt)'
		public static function by($company, $from, $to, $branch, $expr) {
			if (!self::ok()) return [];
			$expr = preg_replace('/(?<![.\w])ins_dt\b/', 'r.ins_dt', (string)$expr);
			[$w, $p] = self::cond($company, $from, $to, $branch);
			$out = [];
			foreach (stk::all("select ($expr) k, ".self::sel()." from retail_return r join retail_orders o on o.id = r.order_id where $w group by k", $p) as $r) $out[(string)$r['k']] = self::ints($r);
			return $out;
		}

		// Тауар бойынша қайтарылғаны: [product_id => ['qty', 'gross' (qty * бағасы, сатылым есептерімен бірдей негіз), 'sum' (жеңілдікпен), 'catalog_id']]
		public static function items($company, $from, $to, $branch = 0) {
			if (!self::ok()) return [];
			[$w, $p] = self::cond($company, $from, $to, $branch);
			$out = [];
			foreach (stk::all("select i.product_id, ifnull(sum(i.qty), 0) qty, ifnull(sum(i.qty * i.price), 0) gross, ifnull(sum(i.sum), 0) sm, max(pr.catalog_id) catalog_id
				from retail_return_item i join retail_return r on r.id = i.return_id join retail_orders o on o.id = r.order_id left join product pr on pr.id = i.product_id
				where $w group by i.product_id", $p) as $r)
				$out[(int)$r['product_id']] = ['qty' => (int)$r['qty'], 'gross' => (int)$r['gross'], 'sum' => (int)$r['sm'], 'catalog_id' => (int)$r['catalog_id']];
			return $out;
		}

		// Қайтарылған тауар саны топ бойынша: [кілт => qty], мысалы 'r.branch_id'
		public static function qty_by($company, $from, $to, $branch, $expr) {
			if (!self::ok()) return [];
			[$w, $p] = self::cond($company, $from, $to, $branch);
			$out = [];
			foreach (stk::all("select ($expr) k, ifnull(sum(i.qty), 0) qty from retail_return_item i join retail_return r on r.id = i.return_id join retail_orders o on o.id = r.order_id where $w group by k", $p) as $r) $out[(string)$r['k']] = (int)$r['qty'];
			return $out;
		}
	}
