<?php include "apcore.php"; if (!$user_id) exit; // кірмегенге жабық (2026-11-21 аудит)

	// 
	$pod_menu_name = 'characteristic';
?>
<?php include "../../block/header.php"; ?>

	<div class="pitem">

		<? include "aheader.php"; ?>

		<div class="ds_nr"><i class="fal fa-ghost"></i><p><?=t::h('k:В разработке', 'В разработке')?></p></div>

		<!-- <div class="item_c">
			<div class="item_is"><?=t::h('k:Характеристика:', 'Характеристика:')?></div>
			<div class="item_ib">

				<div class="item_isi">
					<div class="item_isin"><?=t::h('k:Размеры:', 'Размеры:')?></div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Высота, мм', 'Высота, мм')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
				</div>
				<div class="item_isi">
					<div class="item_isin"><?=t::h('k:Лампы:', 'Лампы:')?></div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Количество ламп', 'Количество ламп')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Мощность лампы, W', 'Мощность лампы, W')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Общая мощность, W', 'Общая мощность, W')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Тип цоколя', 'Тип цоколя')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Тип лампочки (основной)', 'Тип лампочки (основной)')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Напряжение, V', 'Напряжение, V')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
				</div>
				<div class="item_isi">
					<div class="item_isin"><?=t::h('k:Цвет и материал:', 'Цвет и материал:')?></div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Виды материалов', 'Виды материалов')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Материал арматуры', 'Материал арматуры')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Материал плафонов', 'Материал плафонов')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Цвет арматуры', 'Цвет арматуры')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Цвет плафонов', 'Цвет плафонов')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
				</div>
				<div class="item_isi">
					<div class="item_isin"><?=t::h('k:Дополнительно:', 'Дополнительно:')?></div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Степень защиты, IP', 'Степень защиты, IP')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Место установки', 'Место установки')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
					<div class="item_isic">
						<div class="item_isicn"><?=t::h('k:Гарантия производителя', 'Гарантия производителя')?></div>
						<div class="form_im">
							<input type="text" value="<?=$product_d['name_ru']?>" />
						</div>
					</div>
				</div>

			</div>
		</div> -->

	</div>


<?php include "../../block/footer.php"; ?>

   <!--  -->
   <div class="pop_bl pop_bl2 pitem_add_block">
      <div class="pop_bl_a pitem_add_back"></div>
      <div class="pop_bl_c">
         <div class="head_c">
            <h4><?=t::h('k:Добавить вид товара', 'Добавить вид товара')?></h4>
            <div class="btn btn_dd pitem_add_back"><i class="fal fa-times"></i></div>
         </div>
         <div class="pop_bl_cl">
            <div class="form_c">
               <div class="form_head"><?=t::h('k:Общие данные:', 'Общие данные:')?></div>
               <div class="form_im">
                  <div class="form_span"><?=t::h('k:Артикул товара:', 'Артикул товара:')?></div>
                  <i class="fal fa-barcode form_icon"></i>
                  <input type="text" class="form_im_txt pitem_article" placeholder="<?=t::h('k:Введите артикул', 'Введите артикул')?>" data-lenght="3">
               </div>
               <div class="form_im">
                  <div class="form_span"><?=t::h('k:Штрих-код:', 'Штрих-код:')?></div>
                  <i class="fal fa-barcode form_icon"></i>
                  <input type="tel" class="form_im_txt pitem_barcode" placeholder="<?=t::h('k:Сканируйте код', 'Сканируйте код')?>" data-lenght="8">
               </div>
               <div class="form_im">
                  <div class="form_span"><?=t::h('k:Количество:', 'Количество:')?></div>
                  <i class="fal fa-hashtag form_icon"></i>
                  <input type="tel" class="form_im_txt fr_number pitem_quantity" placeholder="0" data-lenght="1">
               </div>
               <div class="form_im">
                  <div class="form_span"><?=t::h('k:Цена продажи:', 'Цена продажи:')?></div>
                  <i class="fal fa-tenge form_icon"></i>
                  <input type="tel" class="form_im_txt fr_price pitem_price" placeholder="0" data-lenght="1">
               </div>

               <div class="form_im form_im_toggle">
                  <div class="form_span"><?=t::h('k:Доп. цены:', 'Доп. цены:')?></div>
                  <input type="checkbox" class="info_inp" data-val="" />
                  <div class="form_im_toggle_btn price1_clc"></div>
               </div>
               <div class="price1_bl">
                  <div class="form_im">
                     <div class="form_span"><?=t::h('k:Закупочная цена:', 'Закупочная цена:')?></div>
                     <i class="fal fa-tenge form_icon"></i>
                     <input type="tel" class="form_im_txt fr_price pitem_purchase_price" placeholder="0" data-lenght="1">
                  </div>
                  <div class="form_im">
                     <div class="form_span"><?=t::h('k:Скидочная цена:', 'Скидочная цена:')?></div>
                     <i class="fal fa-tenge form_icon"></i>
                     <input type="tel" class="form_im_txt fr_price pitem_discount_price" placeholder="0" data-lenght="1">
                  </div>
               </div>
					
               <div class="form_im form_im_toggle">
                  <div class="form_span"><?=t::h('k:Добавить параметры:', 'Добавить параметры:')?></div>
                  <input type="checkbox" class="info_inp" data-val="" />
                  <div class="form_im_toggle_btn setting1_clc"></div>
               </div>
               <div class="setting1_bl">
                  <div class="form_im form_sel">
                     <div class="form_span"><?=t::h('k:Цвет товара:', 'Цвет товара:')?></div>
                     <i class="fal fa-palette form_icon"></i>
                     <input type="text" class="form_im_txt color" placeholder="<?=t::h('k:Выберите цвет', 'Выберите цвет')?>" data-txt="<?=t::h('k:Выберите цвет', 'Выберите цвет')?>" data-lenght="2">
                  </div>
                  <div class="form_im form_sel">
                     <div class="form_span"><?=t::h('k:Размер товара:', 'Размер товара:')?></div>
                     <i class="fal fa-ruler form_icon"></i>
                     <input type="text" class="form_im_txt size" placeholder="<?=t::h('k:Выберите размер', 'Выберите размер')?>" data-txt="<?=t::h('k:Выберите размер', 'Выберите размер')?>" data-lenght="2">
                  </div>
               </div>
            </div>

				<div class="form_c">
               <div class="form_head"><?=t::h('k:Добавить изображение товара:', 'Добавить изображение товара:')?></div>
               <div class="form_im">
                  <input type="file" class="file dsp_n product_img pitem_img" accept=".png, .jpeg, .jpg">
                  <div class="form_im_img lazy_img pitem_img_add" data-txt="<?=t::h('k:Обновить изображение', 'Обновить изображение')?>"><?=t::h('k:Выберите с устройства', 'Выберите с устройства')?></div>
               </div>
            </div>

            <div class="form_c">
					<div class="form_im">
						<div class="btn pitem_add" data-id="<?=$product_id?>"><span><?=t::h('k:Добавить', 'Добавить')?></span></div>
					</div>
				</div>
         </div>
      </div>
   </div>



	<!--  -->
	<div class="pop_bl pop_bl2 pitem_upd_block">
      <div class="pop_bl_a pitem_upd_back"></div>
      <div class="pop_bl_c">
         <div class="head_c">
            <h4><?=t::h('k:Обновить вид товара', 'Обновить вид товара')?></h4>
            <div class="btn btn_dd pitem_upd_back"><i class="fal fa-times"></i></div>
         </div>
         <div class="pop_bl_cl lazy_c"></div>
      </div>
   </div>