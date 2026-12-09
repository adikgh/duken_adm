<? include "../config/core.php"; if (!$user_id) exit; // кірмегенге жабық (2026-11-21 аудит) ?>

   <!--  -->
   <? if (isset($_GET['product_search'])): ?>
		<? $search = strip_tags($_POST['result']); ?>

         <? $item = db::query("select *, GROUP_CONCAT(product_id) from product_item where arh = 0 and (article like '%$search%') or (barcode like '%$search%') GROUP BY product_id HAVING COUNT(product_id) > 1 order by ins_dt desc limit 50"); ?>
         <? if (mysqli_num_rows($item)): ?>

            <? while ($pr_d = mysqli_fetch_assoc($item)): ?>
               <? $number++; ?>
               <? $product_d = product::product($pr_d['product_id']); ?>

               <div class="uc_ui uc_ui2">
                  <div class="uc_uil">
                     <div class="uc_ui_number"><?=$number?></div>
                     <a class="uc_uiln" href="/products/item/?id=<?=$product_d['id']?>">
                        <div class="uc_ui_img lazy_img" data-src="/assets/uploads/products/<?=product::product_img($product_d['id'])?>"><?=(product::product_img($product_d['id'])!=null?'':'<i class="fal fa-box"></i>')?></div>
                        <div class="uc_uinu">
                           <div class="uc_ui_name"><?=$product_d['name_ru']?></div>
                           <? if ($product_d['catalog_id'] || $product_d['brand_id']): ?>
                              <div class="uc_ui_cont">
                                 <? if ($product_d['catalog_id']): ?> <div><?=product::pr_catalog_name($product_d['catalog_id'], $lang)?></div> <? endif ?>
                                 <? if ($product_d['brand_id']): ?> <div><?=(product::pr_brand($product_d['brand_id']))['name']?></div> <? endif ?>
                              </div>
                           <? endif ?>
                        </div>
                     </a>
                     <div class="uc_uin_other"><?=product::product_article($product_d['id'])?></div>
                     <div class="uc_uin_other"><?=product::product_warehouses($product_d['id'])?></div>
                     <div class="uc_uin_other"><?=product::product_price($product_d['id'])?></div>
                     <div class="uc_uin_other " product_quantity_add_pop data-id="<?=$product_d['id']?>"><?=product::product_quantity($product_d['id'])?> <?=t::h('k:шт', 'шт')?></div>
                  </div>
                  <div class="uc_uib">
                     <div class="uc_uibo"><i class="fal fa-ellipsis-v"></i></div>
                     <div class="menu_c uc_uibs">
                        <a class="menu_ci" target="_blank" href="/products/item/?id=<?=$product_d['id']?>">
                           <div class="menu_cin"><i class="fal fa-external-link"></i></div>
                           <div class="menu_cih"><?=t::h('k:Открыть товар', 'Открыть товар')?></div>
                        </a>
                        <div class="menu_ci product2_add_pop" data-id="<?=$product_d['id']?>">
                           <div class="menu_cin"><i class="fal fa-clone"></i></div>
                           <div class="menu_cih"><?=t::h('k:Дублировать товар', 'Дублировать товар')?></div>
                        </div>
                        <!-- <div class="menu_ci " data-id="<?=$product_d['id']?>">
                           <div class="menu_cin"><i class="fal fa-archive"></i></div>
                           <div class="menu_cih"><?=t::h('k:Архивировать товар', 'Архивировать товар')?></div>
                        </div> -->
                        <div class="menu_ci uc_uib_del pr_btn_delete" data-title2="Удалить товар" data-id="<?=$product_d['id']?>">
                           <div class="menu_cin"><i class="fal fa-trash-alt"></i></div>
                           <div class="menu_cih"><?=t::h('k:Удалить товар', 'Удалить товар')?></div>
                        </div>
                     </div>
                  </div>
               </div>
            <? endwhile ?>

         <? else: ?>
            
            <? // атауы, артикулы не штрихкоды бойынша (дәл штрихкод сәйкес келсе — алдымен)
            require_once __DIR__.'/../config/barcode.php';
            $s_like = '%'.addcslashes($search, '%_').'%';
            $s_w = "name_ru like ? or name_kz like ?"; $s_p = [$s_like, $s_like]; $s_o = '';
            if (fun::has_col('product', 'article')) { $s_w .= " or article like ?"; $s_p[] = $s_like; }
            if (bc::ok()) {
               $s_w .= " or id in (select product_id from product_barcode where company_id = ? and barcode like ?)"; $s_p[] = (int)$company; $s_p[] = $s_like;
               $s_o = "(id in (select product_id from product_barcode where company_id = ? and barcode = ?)) desc, "; $s_q = [(int)$company, (string)$search];
            }
            $product = stk::q("select * from product where company_id = ? and arh = 0 and ($s_w) order by {$s_o}ins_dt desc limit 50", array_merge([(int)$company], $s_p, $s_o ? $s_q : [])); ?>
            <? while ($pr_d = mysqli_fetch_assoc($product)): ?>
               <? $number++; ?>
   
               <div class="uc_ui uc_ui2">
                  <div class="uc_uil">
                     <div class="uc_ui_number"><?=$number?></div>
                     <a class="uc_uiln" href="/products/item/?id=<?=$pr_d['id']?>">
                        <div class="uc_ui_img lazy_img" data-src="/assets/uploads/products/<?=product::product_img($pr_d['id'])?>"><?=(product::product_img($pr_d['id'])!=null?'':'<i class="fal fa-box"></i>')?></div>
                        <div class="uc_uinu">
                           <div class="uc_ui_name"><?=$pr_d['name_ru']?></div>
                           <? if ($pr_d['catalog_id'] || $pr_d['brand_id']): ?>
                              <div class="uc_ui_cont">
                                 <? if ($pr_d['catalog_id']): ?> <div><?=product::pr_catalog_name($pr_d['catalog_id'], $lang)?></div> <? endif ?>
                                 <? if ($pr_d['brand_id']): ?> <div><?=(product::pr_brand($pr_d['brand_id']))['name']?></div> <? endif ?>
                              </div>
                           <? endif ?>
                        </div>
                     </a>
                     <div class="uc_uin_other"><?=product::product_article($pr_d['id'])?></div>
                     <div class="uc_uin_other"><?=product::product_warehouses($pr_d['id'])?></div>
                     <div class="uc_uin_other"><?=product::product_price($pr_d['id'])?></div>
                     <div class="uc_uin_other " product_quantity_add_pop data-id="<?=$pr_d['id']?>"><?=product::product_quantity($pr_d['id'])?> <?=t::h('k:шт', 'шт')?></div>
                  </div>
                  <div class="uc_uib">
                     <div class="uc_uibo"><i class="fal fa-ellipsis-v"></i></div>
                     <div class="menu_c uc_uibs">
                        <a class="menu_ci" target="_blank" href="/products/item/?id=<?=$pr_d['id']?>">
                           <div class="menu_cin"><i class="fal fa-external-link"></i></div>
                           <div class="menu_cih"><?=t::h('k:Открыть товар', 'Открыть товар')?></div>
                        </a>
                        <div class="menu_ci product2_add_pop" data-id="<?=$pr_d['id']?>">
                           <div class="menu_cin"><i class="fal fa-clone"></i></div>
                           <div class="menu_cih"><?=t::h('k:Дублировать товар', 'Дублировать товар')?></div>
                        </div>
                        <!-- <div class="menu_ci " data-id="<?=$pr_d['id']?>">
                           <div class="menu_cin"><i class="fal fa-archive"></i></div>
                           <div class="menu_cih"><?=t::h('k:Архивировать товар', 'Архивировать товар')?></div>
                        </div> -->
                        <div class="menu_ci uc_uib_del pr_btn_delete" data-title2="Удалить товар" data-id="<?=$pr_d['id']?>">
                           <div class="menu_cin"><i class="fal fa-trash-alt"></i></div>
                           <div class="menu_cih"><?=t::h('k:Удалить товар', 'Удалить товар')?></div>
                        </div>
                     </div>
                  </div>
               </div>
            <? endwhile ?>
            
         <? endif ?>
         
		<? exit(); ?>
	<? endif ?>