<? include "../config/core.php"; 

    if (!$user_id) exit; // кірмеген адам чекті ашпайды (2026-11-21 аудит)
    if (@$_GET['orderID']) {
        $orderID = (int)$_GET['orderID'];
        $o_cw = @$user_right['positions_id'] == 1 ? '' : " and company_id = '".(int)$company."'";

        $cashbox = db::query("select * from retail_orders where id = '$orderID'$o_cw");
        if (mysqli_num_rows($cashbox)) {
            $cashbox_d = mysqli_fetch_assoc($cashbox);
        }
    }


    $number = 1;

?>


<style>

    html {margin:0; padding:0;}
    body {width:70mm; margin:0; padding:5px; font-size:16px; font-family: Arial, Helvetica, sans-serif;}
    .tr td {padding:3px 0;}
    .tr_title td {border-top:3px solid #000; border-bottom:3px solid #000; text-align:center; font-size:36px; overflow:hidden;}
    .tr_head td {padding:3px 0; border-bottom:1px dashed #000;}
    .tr_border td {border-bottom:1px solid #000;}
    .tr_sep td {padding:0; border-bottom:1px solid #000;}

</style>


<? require_once __DIR__.'/tot.php';
   $cmp_n = mysqli_fetch_assoc(db::query("select name from company where id = '".(int)$cashbox_d['company_id']."'"));
   $br_n = $cashbox_d['branch_id'] ? mysqli_fetch_assoc(db::query("select name from company_branch where id = '".(int)$cashbox_d['branch_id']."'")) : null;
   $rt_p = (int)mysqli_fetch_row(db::query("select ifnull(sum(total), 0) from retail_return where order_id = '".(int)$cashbox_d['id']."'"))[0];
   $items_p = 0; ?>
<table width="100%" border="0" cellpadding="0" cellspacing="0">
    <tbody>
        <tr class="tr_title">
            <td colspan="3"><?=htmlspecialchars((string)@$cmp_n['name'])?></td>
        </tr>
        <? if ($br_n): ?><tr class="tr"><td colspan="3" align="center"><?=htmlspecialchars($br_n['name'])?></td></tr><? endif ?>
        <tr class="tr">
            <td colspan="3">
                <br><?=$cashbox_d['upd_dt'] ?: $cashbox_d['ins_dt']?>
            </td>
        </tr>
        <tr class="tr">
            <td colspan="3"><b><?=t::h('Receipt №', 'Чек №')?>: <?=htmlspecialchars(fun::onum_pfx($cashbox_d['branch_id']).$cashbox_d['number'])?></b></td>
        </tr>
        <tr class="tr_border">
            <td><br><b><?=t::h('Name', 'Атауы')?></b></td>
            <td width="40" align="center"><b><?=t::h('Qty', 'Саны')?></b></td>
            <td width="50" align="right"><b><?=t::h('Amount', 'Сома')?></b></td>
        </tr>

        <? $cashboxp = db::query("select * from retail_orders_products where order_id = '$orderID' order by ins_dt asc"); ?>
        <? while ($sel_d = mysqli_fetch_assoc($cashboxp)): ?>
            <? $product = product::product($sel_d['product_id']); $items_p += $sel_d['quantity'] * $sel_d['price']; ?>
            <tr class="tr" valign="top">
                <td align="left"><?=$number?>. <?=htmlspecialchars((string)$product['name_ru'])?></td>
                <td align="center"><?=$sel_d['quantity']?></td>
                <td align="right"><?=or_money($sel_d['quantity'] * $sel_d['price'])?></td>
            </tr>
            <? $number++ ?>
        <? endwhile ?>
        <tr class="tr_sep">
            <td colspan="3"></td>
        </tr>
        <? $tp = or_tot($cashbox_d, $items_p, $rt_p); ?>
        <tr class="tr"><td align="left" colspan="2"><?=t::h('Amount', 'Сома')?></td><td align="right"><?=or_money($tp['sum'])?></td></tr>
        <? if ($tp['disc'] > 0): ?><tr class="tr"><td align="left" colspan="2"><?=t::h('Discount', 'Жеңілдік')?></td><td align="right">−<?=or_money($tp['disc'])?></td></tr><? endif ?>
        <? foreach ($tp['pay'] as $pn => $pv): ?>
        <tr class="tr" valign="top">
            <td align="left" colspan="2"><?=htmlspecialchars($pn)?></td>
            <td align="right"><?=or_money($pv)?></td>
        </tr>
        <? endforeach ?>
        <? if ($tp['ret'] > 0): ?><tr class="tr"><td align="left" colspan="2"><?=t::h('i:Returned', 'Қайтарылды')?></td><td align="right">−<?=or_money($tp['ret'])?></td></tr><? endif ?>
        <tr class="tr_sep">
            <td colspan="3"></td>
        </tr>
        <tr class="tr">
            <td align="left" colspan="2"><b><?=t::h('Net amount', 'Таза')?></b></td>
            <td align="right"><b><?=or_money($tp['net'])?></b></td>
        </tr>
        <? if (trim((string)$cashbox_d['phone']) !== ''): ?>
        <tr class="tr">
            <td align="left" colspan="3"><?=t::h('Phone', 'Телефон')?>: 8<?=htmlspecialchars($cashbox_d['phone'])?></td>
        </tr>
        <? endif ?>
    </tbody>
</table>


<script type="text/javascript">
    window.onload = function() {
	    window.print();
    }
</script>