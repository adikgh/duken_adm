<? include "../config/core.php"; ?>

    <? if (!$user_id) exit; // кірмеген адам тапсырысты көрмейді (2026-11-21 аудит)
       $id = (int)@$_POST['id'];
       $o_cw = @$user_right['positions_id'] == 1 ? '' : " and company_id = '".(int)$company."'"; ?>
	<? $orders = db::query("select * from retail_orders where id = '$id'$o_cw"); ?>
    <? $buy_d = mysqli_fetch_assoc($orders); if (!$buy_d) exit; ?>
    <? require_once __DIR__.'/tot.php';
       $rt = (int)mysqli_fetch_row(db::query("select ifnull(sum(total), 0) from retail_return where order_id = '$id'"))[0]; ?>

        <div class="uc_uil2_raz">
            <div class="uc_uil2_trt">
                <div class="uc_uil2_trt1"><?=t::w('Name', 'Атауы')?></div>
                <div class="uc_uil2_trt2"><?=t::w('Qty', 'Саны')?></div>
                <div class="uc_uil2_trt3"><?=t::w('Price', 'Бағасы')?></div>
            </div>
            <div class="uc_uil2_trc">
                <?
                    $cashboxp = db::query("select * from retail_orders_products where order_id = '".(int)$buy_d['id']."' order by ins_dt asc");
                    $number = 0; $items_sum = 0;
                ?>
                <? while ($sel_d = mysqli_fetch_assoc($cashboxp)): ?>
                    <?
                        $number++;
                        $sum = $sel_d['quantity'] * $sel_d['price'];
                        $items_sum += $sum;
                        $product_d = product::product($sel_d['product_id']);
                    ?>
                    <div class="uc_uil2_trt">
                        <div class="uc_uil2_trt1"><?=$number?>. <?=htmlspecialchars((string)$product_d['name_ru'])?></div>
                        <div class="uc_uil2_trt2"><?=$sel_d['quantity']?> <?=t::w('pcs', 'дана')?></div>
                        <div class="uc_uil2_trt3"><?=or_money($sum)?></div>
                    </div>
                <? endwhile ?>
            </div>
            <?=or_tot_html(or_tot($buy_d, $items_sum, $rt))?>
        </div>

	<? exit(); ?>