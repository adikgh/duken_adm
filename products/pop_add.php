   <!--  -->
   <div class="pop_bl pop_bl2 product_add_block">
      <div class="pop_bl_a product_add_back"></div>
      <div class="pop_bl_c">
         <div class="head_c">
            <h4><?=t::h('k:Тауар қосу', 'Тауар қосу')?></h4>
            <div class="btn btn_dd product_add_back"><i class="fal fa-times"></i></div>
         </div>
         <div class="pop_bl_cl">
            <div class="form_c">
                              <div class="form_im">
                  <div class="form_span"><?=t::h('k:Атауы:', 'Атауы:')?></div>
                  <input type="text" class="form_txt pr_name" placeholder="<?=t::h('k:Мысалы: Тема + кола', 'Мысалы: Тема + кола')?>" data-lenght="1">
                  <i class="fal fa-text form_icon"></i>
               </div>
               <div class="form_im">
                  <div class="form_span"><?=t::h('k:Бағасы:', 'Бағасы:')?></div>
                  <input type="tel" class="form_txt fr_price pr_price" placeholder="0" data-lenght="1">
                  <i class="fal fa-tenge form_icon"></i>
               </div>
               <div class="form_im form_sel">
                  <div class="form_span"><?=t::h('k:Каталог:', 'Каталог:')?></div>
                  <i class="fal fa-folder form_icon"></i>
                  <div class="form_txt sel_clc pr_catalog" data-val=""><?=t::h('k:Каталогты таңдаңыз', 'Каталогты таңдаңыз')?></div>
                  <i class="fal fa-caret-down form_icon_sel"></i>
                  <div class="form_im_sel sel_clc_i">
                     <? $catalog = db::query("select * from product_catalog where company_id = '$company' and (arh is null or arh = 0)".(isset($pf_k) ? $pf_k : '')." order by number asc"); ?>
                     <? while ($catalog_d = mysqli_fetch_assoc($catalog)): ?>
                        <div class="form_im_seli" data-val="<?=$catalog_d['id']?>"><?=htmlspecialchars($catalog_d['name_'.$lang] ?: $catalog_d['name_ru'])?></div>
                     <? endwhile ?>
                  </div>
               </div>
            </div>

            <? if (fun::has_col('product', 'article')): ?>
            <div class="form_c">
               <div class="form_im">
                  <div class="form_span"><?=t::w('Article', 'Артикул')?>:</div>
                  <input type="text" class="form_txt pr_article" maxlength="64" placeholder="<?=t::w('Optional', 'Міндетті емес')?>" autocomplete="off">
                  <i class="fal fa-hashtag form_icon"></i>
               </div>
               <div class="form_im">
                  <div class="form_span"><?=t::w('Barcode', 'Штрихкод')?>:</div>
                  <input type="text" class="form_txt pr_barcode" maxlength="64" placeholder="<?=t::w('Scan or leave empty', 'Сканерлеңіз не бос қалдырыңыз')?>" autocomplete="off">
                  <i class="fal fa-barcode form_icon"></i>
               </div>
            </div>
            <? endif ?>
            <? if (class_exists('pbr') && pbr::load($company)): $pdef = isset($pf) && $pf > 0 ? $pf : 0; ?>
            <div class="form_c">
               <div class="form_im">
                  <div class="form_span"><?=t::h('k:Точка:', 'Точка:')?></div>
                  <select class="form_txt pr_branch">
                     <? if (!$pdef): ?><option value=""><?=t::h('k:Точканы таңдаңыз', 'Точканы таңдаңыз')?></option><? endif ?>
                     <? foreach (pbr::$list as $bid => $bn): ?><option value="<?=$bid?>" <?=($bid == $pdef ? 'selected' : '')?>><?=htmlspecialchars($bn)?></option><? endforeach ?>
                  </select>
               </div>
            </div>
            <? endif ?>
            <div class="form_c">
               <div class="form_im">
                  <div class="btn product_add"><i class="far fa-check"></i><span><?=t::h('k:Қосу', 'Қосу')?></span></div>
               </div>
            </div>

         </div>
      </div>
   </div>


   <!--  -->
   <div class="pop_bl pop_bl2 product2_add_block">
      <div class="pop_bl_a product2_add_back"></div>
      <div class="pop_bl_c">
         <div class="head_c">
            <h4><?=t::h('k:Көшірме жасау', 'Көшірме жасау')?></h4>
            <div class="btn btn_dd product2_add_back"><i class="fal fa-times"></i></div>
         </div>
         <div class="pop_bl_cl"></div>
      </div>
   </div>

   <!-- upd item quantity -->
   <div class="pop_bl pop_bl2 pitem_updq_block">
      <div class="pop_bl_a pitem_updq_back"></div>
      <div class="pop_bl_c">
         <div class="head_c">
            <h4><?=t::h('k:Корректировка количество', 'Корректировка количество')?></h4>
            <div class="btn btn_dd pitem_updq_back"><i class="fal fa-times"></i></div>
         </div>
         <div class="pop_bl_cl lazy_c"></div>
      </div>
   </div>