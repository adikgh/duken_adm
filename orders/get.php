<? include "../config/core.php"; if (!$user_id) exit('none'); // кірмеген адамға жабық (2026-11-21 аудит)
   
   // Статус тарихы (кассадағыдай): Статус / Өзгерістер. Дүкенде тек «Сатылды» (4) мен «Бас тарту» (5) (013)
   if(isset($_GET['status_log'])) {
      if (session_status() == PHP_SESSION_ACTIVE) session_write_close(); // сессия бұғаттамасын (басқа сұраныстарды күтпейді)
      $oid = (int)@$_POST['id'];
      $o = mysqli_fetch_assoc(db::query("select * from retail_orders where id = '$oid' and company_id = '".(int)$company."' limit 1"));
      if (!$o) exit();
      $lg_on = (bool)mysqli_num_rows(db::query("SHOW TABLES LIKE 'retail_orders_log'"));
      $last = [];
      if ($lg_on) {
         $lg = db::query("select new_value sid, max(ins_dt) dt from retail_orders_log where order_id = '$oid' and field = 'status' group by new_value");
         while ($l = mysqli_fetch_assoc($lg)) $last[(int)$l['sid']] = $l['dt'];
      }
      $cur = (int)$o['order_status'];
      $rows = [];
      $sts = db::query("select * from retail_orders_status where id in (4, 5) order by number asc");
      while ($s = mysqli_fetch_assoc($sts)) {
         $sid = (int)$s['id']; $dt = @$last[$sid];
         if ($sid == 4 && !$dt && $cur != 5) $dt = $o['upd_dt'] ?: $o['ins_dt']; // «Сатылды»: төленген күн
         if ($sid != $cur && !$dt) continue; // өтпеген статус көрсетілмейді
         $rows[] = ['nm' => t::st($sid), 'clr' => $s['clr'] ?: '#9aa0a6', 'dt' => $dt, 'on' => ($dt || $cur == $sid), 'cur' => $cur == $sid];
      }
      if (!(int)$o['paid']) $rows = []; // ашық себет: статус жоқ

      // 2-бөлім: өзгерістер (қысқаша)
      $ch_rows = [];
      if ($lg_on) {
         $lbl = ['created' => t::w('Created', 'Жасалды'), 'phone' => t::w('Phone', 'Телефон'), 'additional' => t::w('Notes', 'Қосымша'), 'total' => t::w('Amount', 'Сома'), 'pay_cash' => t::w('Cash', 'Қолма-қол'), 'pay_qr' => 'Kaspi QR', 'pay_transfer' => t::w('Card / transfer', 'Карта / аударым'), 'pay_red' => 'RED', 'payment_method' => t::w('Payment', 'Төлем'), 'items' => t::w('Goods', 'Тауарлар'), 'refuse_reason' => t::w('Cancellation reason', 'Бас тарту себебі'), 'debt' => t::w('Debt', 'Қарыз'), 'line_price' => t::w('Price changed', 'Баға өзгерді'), 'line_disc' => t::w('Line discount', 'Жол жеңілдігі'), 'line_uni' => t::w('Universal item', 'Әмбебап тауар'), 'receipt_disc' => t::w('Receipt discount', 'Чек жеңілдігі')];
         $pm = ['transfer' => t::w('Card / transfer', 'Карта / аударым'), 'qr' => 'Kaspi QR', 'cash' => t::w('Cash', 'Қолма-қол'), 'mixed' => t::w('Mixed', 'Аралас'), 'mix' => t::w('Mixed', 'Аралас'), 'unpaid' => t::w('Unpaid', 'Төленбеген'), 'red' => 'RED', 'debt' => t::w('Debt', 'Қарыз')];
         $hv = function ($f, $v) use ($pm) {
            if ($v === null || $v === '') return '—';
            $v = trim(html_entity_decode(strip_tags((string)$v))); // атауларда <b> тегтері болуы мүмкін
            if ($f == 'payment_method') return @$pm[$v] ?: $v;
            if (in_array($f, ['total','pay_qr','pay_cash','pay_transfer','pay_red','debt'])) return number_format((float)$v, 0, '', ' ').' ₸';
            if ($f == 'phone' && strlen(preg_replace('/\D/', '', $v)) == 10) { $p = preg_replace('/\D/', '', $v); return '8 ('.substr($p,0,3).') '.substr($p,3,3).'-'.substr($p,6,2).'-'.substr($p,8,2); }
            return $v;
         };
         // Тауарлар: тек айырмасы — «+Сүт», «−Нан», «Нан 1→2»
         $parse = function ($v) { $m = []; foreach (array_filter(array_map('trim', explode(';', trim(html_entity_decode(strip_tags((string)$v)))))) as $it) { if (preg_match('/^(.*?)\s*×(\d+)$/u', $it, $x)) $m[trim($x[1])] = (int)$x[2]; else $m[$it] = 1; } return $m; };
         $idiff = function ($old, $new) use ($parse) {
            $a = $parse($old); $b = $parse($new); $out = [];
            foreach ($b as $n => $q) if (!isset($a[$n])) $out[] = ['add', '+'.$n.($q > 1 ? ' ×'.$q : '')]; elseif ($a[$n] != $q) $out[] = ['qn', $n.' '.$a[$n].'→'.$q];
            foreach ($a as $n => $q) if (!isset($b[$n])) $out[] = ['del', '−'.$n];
            return $out;
         };
         $ch = db::query("select * from retail_orders_log where order_id = '$oid' and field <> 'status' order by id desc limit 60");
         $all = []; while ($c = mysqli_fetch_assoc($ch)) $all[] = $c;
         // Тауар өзгергенде сома (Сома, қолма-қол) өзі қайта есептеледі: оларды бөлек жол етпей, тауарлар жолына қосамыз
         $it_at = []; foreach ($all as $c) if ($c['field'] == 'items') $it_at[$c['ins_dt']] = true;
         $sum_at = []; foreach ($all as $c) if ($c['field'] == 'total' && isset($it_at[$c['ins_dt']])) $sum_at[$c['ins_dt']] = $c;
         foreach ($all as $c) {
            $f = $c['field']; $u = $c['user_id'] ? fun::user($c['user_id']) : null;
            if (($f == 'total' || $f == 'pay_cash') && isset($it_at[$c['ins_dt']])) continue;
            if ($f == 'created') $val = '<span class="oh_new">'.htmlspecialchars((string)$c['new_value']).'</span>';
            elseif ($f == 'items') {
               $val = ''; foreach ($idiff($c['old_value'], $c['new_value']) as $d) $val .= '<span class="oh_it oh_it_'.$d[0].'">'.htmlspecialchars($d[1]).'</span>';
               if (isset($sum_at[$c['ins_dt']])) { $t = $sum_at[$c['ins_dt']]; $val .= '<span class="oh_sum">'.htmlspecialchars(t::w('Amount', 'Сома')).': '.((string)$t['old_value'] !== '' ? '<s>'.htmlspecialchars($hv('total', $t['old_value'])).'</s> → ' : '').'<b>'.htmlspecialchars($hv('total', $t['new_value'])).'</b></span>'; }
               if ($val === '') continue;
            }
            else $val = ((string)$c['old_value'] === '' ? '' : '<s>'.htmlspecialchars($hv($f, $c['old_value'])).'</s> → ').'<b>'.htmlspecialchars($hv($f, $c['new_value'])).'</b>';
            $ch_rows[] = '<div class="oh_cl"><div class="oh_cl_t"><span class="oh_cl_f">'.htmlspecialchars(@$lbl[$f] ?: $f).'</span><small>'.date('H:i', strtotime($c['ins_dt'])).($u ? ' · '.htmlspecialchars((string)@$u['name']) : '').'</small></div><div class="oh_cl_v">'.$val.'</div></div>';
         }
      }

      echo '<div class="oh_tabs"><span class="oh_tab oh_tab_act" data-t="st">'.t::h('Status', 'Статус').'</span><span class="oh_tab" data-t="ch">'.t::h('Changes', 'Өзгерістер').($ch_rows ? ' <i>'.count($ch_rows).'</i>' : '').'</span></div>';
      echo '<div class="oh_pane" data-p="st"><div class="oh_list">';
      foreach ($rows as $i => $r) {
         $nx = @$rows[$i + 1];
         echo '<div class="oh_row'.($r['cur'] ? ' oh_cur' : '').($r['on'] ? ' oh_on' : '').'" style="--c:'.htmlspecialchars($r['clr']).';--n:'.htmlspecialchars($nx ? $nx['clr'] : $r['clr']).';--i:'.$i.'"><em class="oh_dot"></em><span class="oh_nm">'.htmlspecialchars($r['nm']).'</span>'
            .($r['dt'] ? '<span class="oh_dt"><b>'.date('H:i', strtotime($r['dt'])).'</b><small>'.date('d.m.Y', strtotime($r['dt'])).'</small></span>' : '').'</div>';
      }
      echo '</div><div class="oh_foot">';
      if (@$o['upd_dt']) echo '<div class="oh_row"><span class="oh_nm">'.t::h('Last change', 'Соңғы өзгеріс').'</span><span class="oh_dt"><b>'.date('H:i', strtotime($o['upd_dt'])).'</b><small>'.date('d.m.Y', strtotime($o['upd_dt'])).'</small></span></div>';
      $au = $o['user_id'] ? fun::user($o['user_id']) : null;
      echo '<div class="oh_row"><span class="oh_nm">'.t::h('Seller', 'Сатушы').'</span><span class="oh_dt"><b>'.htmlspecialchars((string)@$au['name']).'</b></span></div>';
      echo '</div></div>';
      echo '<div class="oh_pane dsp_n" data-p="ch">'.($ch_rows ? implode('', $ch_rows) : '<div class="oh_empty">'.t::h('No changes yet', 'Әзірге өзгеріс жоқ').'</div>').'</div>';
      exit();
   }

   // 
	if(isset($_GET['delete'])) {
      $id = (int)@$_POST['id'];
      $del = db::query("DELETE FROM `retail_orders` where id = '$id' and company_id = '".(int)$company."'");
      if ($del) echo 'yes';

      exit();
	}



   // 
	if(isset($_GET['change_status'])) { // Admin: статусты қолмен өзгерту
		$id = (int)@$_POST['id'];
		$order_id = (int)@$_POST['order_id'];
      if (@$user_right['positions_id'] == 3) { echo 'none'; exit(); } // кассир admin-да статус өзгертпейді
      $old = mysqli_fetch_assoc(db::query("select order_status from retail_orders where id = '$order_id' and company_id = '".(int)$company."' limit 1"));
      $ok = mysqli_num_rows(db::query("select id from retail_orders_status where id = '$id'"));
      if (!$old || !$ok || !in_array($id, [4, 5], true)) { echo 'none'; exit(); } // дүкен (013): тек «Сатылды» мен «Бас тарту»
      $reason = mb_substr(trim(strip_tags((string)@$_POST['reason'])), 0, 255);
      if ($id == 5 && $reason === '') { echo 'need_reason'; exit(); } // бас тарту себебі міндетті
      if ($id == 5) { $rs = mysqli_real_escape_string(db::$connect, $reason); db::query("UPDATE `retail_orders` SET refuse_reason = '$rs' WHERE id = '$order_id'"); db::query("INSERT INTO `retail_orders_log` (order_id, field, old_value, new_value, user_id, ins_dt) VALUES ('$order_id', 'refuse_reason', NULL, '$rs', '".(int)@$user_id."', '".date('Y-m-d H:i:s')."')"); }
      $upd = db::query("UPDATE `retail_orders` SET order_status = '$id', upd_dt = '".date('Y-m-d H:i:s')."' WHERE id = '$order_id'");
      db::query("INSERT INTO `retail_orders_log` (order_id, field, old_value, new_value, user_id, ins_dt) VALUES ('$order_id', 'status', '".(int)$old['order_status']."', '$id', '".(int)@$user_id."', '".date('Y-m-d H:i:s')."')");
      echo 'yes';

      exit();
	}
