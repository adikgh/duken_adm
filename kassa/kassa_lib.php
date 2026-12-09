<?
	// Дүкен кассасы: кезең бойынша тірі есеп (сатылым, төлем түрлері, қайтару, отказ, жеңілдік, кассадағы ақша).
	// Ережелер смена X/Z есебімен (pos shift/calc.php) және сату тізімімен (orders/) бірдей:
	//  - сатылым: нөмірі бар чек, статусы отказ емес (5, 6, 10); күні ins_dt бойынша;
	//  - аралас төлем бөліктеріне бөлінеді: pay_cash / pay_qr / pay_transfer (карта) / pay_bank (перевод, 036) / debt_sum;
	//  - қайтару өз күнімен (retail_return.ins_dt), refund_sum төлем түрі бойынша, debt_off — қарыздан;
	//  - кассадағы ақша = қолма-қол сатылым − қолма-қол қайтару + енгізу − алу + қарыз өтеу (қолма-қол).
	require_once dirname(__DIR__).'/config/ret_report.php';

	class kas {
		const BAD = [5, 6, 10];

		public static function zero() {
			return ['n' => 0, 'sum' => 0, 'cash' => 0, 'qr' => 0, 'tr' => 0, 'bank' => 0, 'debt' => 0, 'cashback' => 0, 'disc' => 0, 'disc_n' => 0,
				'r_n' => 0, 'r_sum' => 0, 'r_cash' => 0, 'r_qr' => 0, 'r_tr' => 0, 'r_bank' => 0, 'r_debt' => 0,
				'o_n' => 0, 'o_sum' => 0, 'dp_cash' => 0, 'dp_qr' => 0, 'dp_tr' => 0, 'dp_bank' => 0, 'in' => 0, 'out' => 0];
		}

		private static function has($t) { return mysqli_num_rows(db::query("SHOW TABLES LIKE '$t'")) > 0; }

		// Қайтарады: ['all' => сандар, 'user' => [uid => сандар], 'branch' => [bid => сандар]]
		public static function calc($cmp, $br, $uid, $start, $end) {
			$out = ['all' => self::zero(), 'user' => [], 'branch' => []];
			$add = function ($u, $b, $vals) use (&$out) {
				foreach ([['user', (int)$u], ['branch', (int)$b]] as [$g, $k]) {
					if (!isset($out[$g][$k])) $out[$g][$k] = self::zero();
					foreach ($vals as $f => $v) $out[$g][$k][$f] += (int)$v;
				}
				foreach ($vals as $f => $v) $out['all'][$f] += (int)$v;
			};
			// сүзгі: компания, кезең, точка, кассир
			$w = function ($a = '') use ($cmp, $br, $uid, $start, $end) {
				$s = "{$a}company_id = ? and {$a}ins_dt >= ? and {$a}ins_dt < ?"; $p = [(int)$cmp, (string)$start, (string)$end];
				if ($br) { $s .= " and {$a}branch_id = ?"; $p[] = (int)$br; }
				if ($uid) { $s .= " and {$a}user_id = ?"; $p[] = (int)$uid; }
				return [$s, $p];
			};
			$bad = implode(',', self::BAD);
			$bk = paytp::bank_ok() ? 'pay_bank' : '0'; // Перевод (036): бағаны жоқ базада 0

			// Сатылым және отказ
			[$s, $p] = $w();
			foreach (stk::all("select user_id u, branch_id b,
					sum(order_status is null or order_status not in ($bad)) n,
					sum(if(order_status is null or order_status not in ($bad), total, 0)) sm,
					sum(if(order_status is null or order_status not in ($bad), pay_cash, 0)) cash,
					sum(if(order_status is null or order_status not in ($bad), pay_qr, 0)) qr,
					sum(if(order_status is null or order_status not in ($bad), pay_transfer, 0)) tr,
					sum(if(order_status is null or order_status not in ($bad), $bk, 0)) bank,
					sum(if(order_status is null or order_status not in ($bad), debt_sum, 0)) debt,
					sum(if(order_status is null or order_status not in ($bad), pay_cashback, 0)) cb,
					sum(if(order_status is null or order_status not in ($bad), promo_discount + gift_discount, 0)) disc,
					sum(order_status in ($bad)) o_n, sum(if(order_status in ($bad), total, 0)) o_sum
				from retail_orders where $s and number is not null group by u, b", $p) as $r)
				$add($r['u'], $r['b'], ['n' => $r['n'], 'sum' => $r['sm'], 'cash' => $r['cash'], 'qr' => $r['qr'], 'tr' => $r['tr'], 'bank' => $r['bank'], 'debt' => $r['debt'],
					'cashback' => $r['cb'], 'disc' => $r['disc'], 'o_n' => $r['o_n'], 'o_sum' => $r['o_sum']]);

			// Жол жеңілдігі (010: price0 — бастапқы баға, тек дана тауар)
			[$s, $p] = $w('o.');
			foreach (stk::all("select o.user_id u, o.branch_id b, sum((op.price0 - op.price) * op.quantity) d, count(distinct o.id) c
				from retail_orders_products op join retail_orders o on o.id = op.order_id
				where $s and o.number is not null and (o.order_status is null or o.order_status not in ($bad))
				and op.price0 is not null and op.price0 > op.price and ifnull(op.weight, 0) <= 0 group by u, b", $p) as $r)
				$add($r['u'], $r['b'], ['disc' => $r['d']]);
			// жеңілдігі бар чек саны (акция, сыйлық не жол жеңілдігі)
			foreach (stk::all("select o.user_id u, o.branch_id b, count(*) c from retail_orders o
				where $s and o.number is not null and (o.order_status is null or o.order_status not in ($bad))
				and (o.promo_discount + o.gift_discount > 0 or exists (select 1 from retail_orders_products op where op.order_id = o.id and op.price0 is not null and op.price0 > op.price and ifnull(op.weight, 0) <= 0))
				group by u, b", $p) as $r)
				$add($r['u'], $r['b'], ['disc_n' => $r['c']]);

			// Қайтарулар (config/ret_report.php ережесі: кейін отказ болған тапсырыстың қайтаруы шегерілмейді)
			if (rrep::ok()) {
				[$s, $p] = $w('r.');
				foreach (stk::all("select r.user_id u, r.branch_id b, count(*) n, sum(r.refund_sum + r.debt_off) t,
						sum(if(r.method = 'cash', r.refund_sum, 0)) c, sum(if(r.method = 'qr', r.refund_sum, 0)) q, sum(if(r.method = 'transfer', r.refund_sum, 0)) tr, sum(if(r.method = 'bank', r.refund_sum, 0)) bk, sum(r.debt_off) d
					from retail_return r join retail_orders o on o.id = r.order_id
					where $s and o.number is not null and (o.order_status is null or o.order_status not in ($bad)) group by u, b", $p) as $r)
					$add($r['u'], $r['b'], ['r_n' => $r['n'], 'r_sum' => $r['t'], 'r_cash' => $r['c'], 'r_qr' => $r['q'], 'r_tr' => $r['tr'], 'r_bank' => $r['bk'], 'r_debt' => $r['d']]);
			}

			// Қарыз өтеулері (client_debt_pay)
			if (self::has('client_debt_pay')) {
				[$s, $p] = $w();
				foreach (stk::all("select user_id u, branch_id b, sum(if(method = 'cash', amount, 0)) c, sum(if(method = 'qr', amount, 0)) q, sum(if(method = 'transfer', amount, 0)) t, sum(if(method = 'bank', amount, 0)) bk
					from client_debt_pay where $s group by u, b", $p) as $r)
					$add($r['u'], $r['b'], ['dp_cash' => $r['c'], 'dp_qr' => $r['q'], 'dp_tr' => $r['t'], 'dp_bank' => $r['bk']]);
			}

			// Ақша енгізу / алу (смена)
			if (self::has('retail_shift_cash')) {
				[$s, $p] = $w();
				foreach (stk::all("select user_id u, branch_id b, sum(if(type = 'in', amount, 0)) i, sum(if(type = 'out', amount, 0)) o from retail_shift_cash where $s group by u, b", $p) as $r)
					$add($r['u'], $r['b'], ['in' => $r['i'], 'out' => $r['o']]);
			}

			foreach (['user', 'branch'] as $g) ksort($out[$g]);
			return $out;
		}

		// Туынды сандар: таза түсім, орташа чек, кассадағы ақша
		public static function net($r) { return $r['sum'] - $r['r_sum']; }
		public static function avg($r) { return $r['n'] ? (int)round($r['sum'] / $r['n']) : 0; }
		public static function drawer($r) { return $r['cash'] - $r['r_cash'] + $r['in'] - $r['out'] + $r['dp_cash']; }
	}
