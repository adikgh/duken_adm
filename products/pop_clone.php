<?php include "../config/core.php"; if (!$user_id) exit; // кірмегенге жабық (2026-11-21 аудит) ?>
   
   <!--  -->
   <? if (isset($_GET['clone'])): ?>
		<? $id = strip_tags($_POST['id']); ?>
      <? $product_d = product::product($id); ?>
      <? $pitem_d = product::pr_item_one($id); ?>
      <? $view_d = product::pr_item_view_one($id); ?>

      <div class="form_c">
         <div class="form_head"><?=t::h('k:Основные:', 'Основные:')?></div>
         <div class="form_im">
            <div class="form_span"><?=t::h('k:Наименование товара:', 'Наименование товара:')?></div>
            <input type="text" class="form_im_txt dpr_name" placeholder="<?=t::h('k:Введите наименование', 'Введите наименование')?>" data-lenght="1" value="<?=$product_d['name_ru']?>" />
            <i class="fal fa-text form_icon"></i>
         </div>
         <div class="form_im">
            <div class="form_span"><?=t::h('k:Артикул товара:', 'Артикул товара:')?></div>
            <input type="text" class="form_im_txt dpr_article" placeholder="<?=t::h('k:Введите артикул', 'Введите артикул')?>" data-lenght="3" />
            <i class="fal fa-barcode form_icon"></i>
         </div>
         <div class="form_im">
            <div class="form_span"><?=t::h('k:Штрих-код:', 'Штрих-код:')?></div>
            <input type="tel" class="form_im_txt dpr_barcode" placeholder="<?=t::h('k:Сканируйте код', 'Сканируйте код')?>" data-lenght="8" />
            <i class="fal fa-barcode form_icon"></i>
         </div>
         <div class="form_im form_sel">
            <div class="form_span"><?=t::h('k:Склад:', 'Склад:')?></div>
            <i class="fal fa-warehouse-alt form_icon"></i>
            <div class="form_im_txt sel_clc dpr_warehouses" data-val="5"><?=t::h('k:Точка продажа', 'Точка продажа')?></div>
            <i class="fal fa-caret-down form_icon_sel"></i>
            <div class="form_im_sel sel_clc_i">
               <? $warehouses = db::query("select * from product_warehouses"); ?>
               <? while ($warehouses_d = mysqli_fetch_assoc($warehouses)): ?>
                  <div class="form_im_seli" data-val="<?=$warehouses_d['id']?>"><?=$warehouses_d['name']?></div>
               <? endwhile ?>
            </div>
         </div>
         <div class="form_im">
            <div class="form_span"><?=t::h('k:Количество:', 'Количество:')?></div>
            <input type="tel" class="form_im_txt fr_number dpr_quantity" placeholder="0" data-lenght="1" value="<?=$view_d['quantity']?>" data-val="<?=$view_d['quantity']?>" />
            <i class="fal fa-hashtag form_icon"></i>
         </div>
         <div class="form_im">
            <div class="form_span"><?=t::h('k:Цена продажи:', 'Цена продажи:')?></div>
            <input type="tel" class="form_im_txt fr_price dpr_price" placeholder="0" data-lenght="1" value="<?=$pitem_d['price']?>" data-val="<?=$pitem_d['price']?>" />
            <i class="fal fa-tenge form_icon"></i>
         </div>
         <div class="form_im form_im_toggle">
            <div class="form_span"><?=t::h('k:Доп. цены:', 'Доп. цены:')?></div>
            <input type="checkbox" class="info_inp" data-val="" />
            <div class="form_im_toggle_btn price1_clc"></div>
         </div>
         <div class="price1_bl">
            <div class="form_im">
               <div class="form_span"><?=t::h('k:Закупочная цена:', 'Закупочная цена:')?></div>
               <input type="tel" class="form_im_txt fr_price dpr_purchase_price" placeholder="0" data-lenght="1" value="<?=$pitem_d['purchase_price']?>" data-val="<?=$pitem_d['purchase_price']?>" />
               <i class="fal fa-tenge form_icon"></i>
            </div>
            <div class="form_im">
               <div class="form_span"><?=t::h('k:Оптовая цена:', 'Оптовая цена:')?></div>
               <input type="tel" class="form_im_txt fr_price dpr_discount_price" placeholder="0" data-lenght="1" value="<?=$pitem_d['discount_price']?>" data-val="<?=$pitem_d['discount_price']?>" />
               <i class="fal fa-tenge form_icon"></i>
            </div>
         </div>
      </div>

      <div class="form_c">
         <div class="form_head"><?=t::h('k:Дополнительные:', 'Дополнительные:')?></div>
         <div class="form_im">
            <div class="form_span"><?=t::h('k:Бренд:', 'Бренд:')?></div>
            <input type="text" class="form_im_txt dpr_brand" placeholder="<?=t::h('k:Введите бренда', 'Введите бренда')?>" data-lenght="1" value="<?=(product::pr_brand($product_d['brand_id']))['name']?>" />
            <i class="fal fa-text form_icon"></i>
         </div>
         <div class="form_im form_sel">
            <div class="form_span"><?=t::h('k:Категория товара:', 'Категория товара:')?></div>
            <i class="fal fa-inventory form_icon"></i>
            <div class="form_im_txt sel_clc dpr_catalog" data-val="<?=$product_d['catalog_id']?>"><?=($product_d['catalog_id']?(product::pr_catalog($product_d['catalog_id']))['name_ru']:t::w('k:Выберите категорию', 'Выберите категорию'))?></div>
            <i class="fal fa-caret-down form_icon_sel"></i>
            <div class="form_im_sel sel_clc_i">
               <? $catalog = db::query("select * from product_catalog"); ?>
               <? while ($catalog_d = mysqli_fetch_assoc($catalog)): ?>
                  <div class="form_im_seli" data-val="<?=$catalog_d['id']?>"><?=$catalog_d['name_ru']?></div>
               <? endwhile ?>
            </div>
         </div>
         <div class="form_im form_sel">
            <div class="form_span"><?=t::h('k:Цвет товара:', 'Цвет товара:')?></div>
            <i class="fal fa-palette form_icon"></i>
            <input type="text" class="form_im_txt dpr_color" placeholder="<?=t::h('k:Введите цвет', 'Введите цвет')?>" data-lenght="2" value="<?=(product::pr_color($pitem_d['color_id']))['name_ru']?>" />
         </div>
         <div class="form_im form_sel">
            <div class="form_span"><?=t::h('k:Размер товара:', 'Размер товара:')?></div>
            <i class="fal fa-ruler form_icon"></i>
            <input type="text" class="form_im_txt dpr_size" placeholder="<?=t::h('k:Введите размер', 'Введите размер')?>" data-lenght="2" value="<?=(product::pr_size($pitem_d['size_id']))['name']?>" />
         </div>
      </div>
      
      <div class="form_c">
         <div class="form_head"><?=t::h('k:Добавить изображение товара:', 'Добавить изображение товара:')?></div>
         <div class="form_im">
            <input type="file" class="file dsp_n product_img dpr_img" accept=".png, .jpeg, .jpg">
            <div class="form_im_img lazy_img dpr_img_add" data-txt="<?=t::h('k:Обновить изображение', 'Обновить изображение')?>"><?=t::h('k:Выберите с устройства', 'Выберите с устройства')?></div>
         </div>
      </div>

      <div class="form_c">
         <div class="form_im">
            <input type="hidden" class="dpr_branch" value="<?=(int)@$product_d['branch_id']?>">
            <div class="btn dproduct_add">
               <span><?=t::h('k:Добавить', 'Добавить')?></span>
            </div>
         </div>
      </div>

		<? exit(); ?>
	<? endif ?>