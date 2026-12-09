<? if ($site_set['menu']): ?>
	<div class="aheader">
		<div class="bl_c">
			<div class="aheader_c">
				<? // Бөлім ішіндегі бет болса «← Ата бөлім» батырмасы. Бет өзі $page_back бермесе, адрес бойынша (2026-11-20)
					if (empty($page_back)) {
						$pb_self = strtok((string)@$_SERVER['SCRIPT_NAME'], '?');
						$pb_map = [
							'/products/item/index.php' => ['/products/', t::w('Goods', 'Тауарлар')],
							'/products/archive/index.php' => ['/products/', t::w('Goods', 'Тауарлар')],
							'/products/add/index.php' => ['/products/', t::w('Goods', 'Тауарлар')],
						];
						if (isset($pb_map[$pb_self])) $page_back = $pb_map[$pb_self];
					}
					$ah_title = isset($page_key) ? t::w($page_key, $page_name) : @$page_name; ?>
				<!-- Бет атауы мәзір қатарында, мәзірмен бір биіктікте (2026-11-20, user) -->
				<div class="aheader_tl">
					<? if (!empty($page_back)): ?><a class="aheader_bk" href="<?=$page_back[0]?>"><i class="far fa-arrow-left"></i><span><?=$page_back[1]?></span></a><? endif ?>
					<? if ($ah_title !== ''): ?><div class="aheader_h"><?=$ah_title?></div><? endif ?>
				</div>
				<!-- <div class="aheader_l">
					<div class="alogo" href="/">
						<div class="alogo_i lazy_logo" data-src="/assets/img/logo/logo.png"></div>
					</div>
				</div> -->
				<div class="aheader_r">
					<? if (count(@$my_companies ?: []) > 1): // компания таңдау: тек 2+ компанияға кіре алатын адамға (config/core.php) ?>
						<div class="head_rk">
							<select name="company" class="on_sort_company" >
								<? // рет company.number бойынша (config/core.php). data-val — norm.js осыны оқиды ?>
								<? foreach ($my_companies as $cid => $cd): ?>
									<? $ccode = htmlspecialchars(ltrim((string)$cd['code'], '#')); ?>
									<option value="<?=$ccode?>" data-val="<?=$ccode?>" data-sub="<?=htmlspecialchars(ucfirst((string)$cd['city']))?>" <?=($company == $cid?'selected':'')?>><?=htmlspecialchars($cd['name'])?></option>
								<? endforeach ?>
							</select>
						</div>
					<? endif ?>
					<div class="mp_top">
						<div class="mp_topc">

							<? if ($user_right['positions_id'] == 3): ?>
								<a class="mp_topi <?=($menu_name=='kassa'?'mp_topi_act':'')?>" href="/kassa/?time=<?=$time_sort?>"><i class="fal fa-cash-register"></i><span><?=t::w('Cashbox', 'Касса')?></span></a>
							<? else: ?>
								<? // Аналитика беттері арасында ауысқанда таңдалған күн мен кезең (Күн/Апта/Ай/Жыл) сақталады
									$an_d = null; $an_p = 'day';
									if (in_array(@$menu_name, ['stats', 'abc']) && !empty($p_start_d) && isset($mode)) { $an_p = ['d' => 'day', 'w' => 'week', 'm' => 'month', 'y' => 'year'][$mode] ?? 'day'; $an_d = $mode == 'd' ? ($dd ?? $p_start_d) : ($mode == 'w' ? ($wd0 ?? $p_start_d) : $p_start_d); }
									elseif (in_array(@$menu_name, ['order_product', 'order_user']) && isset($period)) { $an_p = $period; $an_d = $time_pick ?? $time_sort; }
									$an_q = 'time='.urlencode($an_d ?: $time_sort).($an_d && $an_p != 'day' ? '&period='.$an_p : '');
									$an_sq = !$an_d ? '' : '?'.($an_p == 'week' ? 'mode=w&w='.$an_d : ($an_p == 'month' ? 'mode=m&m='.substr($an_d, 0, 7) : ($an_p == 'year' ? 'mode=y&y='.substr($an_d, 0, 4) : 'mode=d&d='.$an_d))); ?>
								<? $an_act = in_array($menu_name, ['order_product', 'order_user', 'stats', 'abc', 'kassa', 'opiu']) || strpos((string)$menu_name, 'client') === 0; ?>
								<!-- Аналитика мен Статистика: компьютерде бір батырма, ішінен екі бет ашылады. Телефондағы төменгі мәзір .mp_topi сілтемелерін бөлек көшіреді. -->
								<div class="mp_dd <?=$an_act?'mp_dd_act':''?>">
									<a class="mp_dd_t" href="/stats/<?=htmlspecialchars($an_sq)?>" tabindex="0"><i class="fal fa-chart-pie"></i><span><?=t::w('Analytics', 'Аналитика')?></span><i class="far fa-angle-down mp_dd_ar"></i></a>
									<div class="mp_dd_c">
										<!-- Статистика негізгі бет: Аналитиканы басқанда осы ашылады -->
										<a class="mp_dd_i <?=($menu_name=='stats'?'mp_dd_i_act':'')?>" href="/stats/<?=htmlspecialchars($an_sq)?>"><i class="fal fa-chart-line"></i><span><?=t::w('Statistics', 'Статистика')?></span></a>
										<div class="mp_dd_sep"></div>
										<a class="mp_dd_i <?=($menu_name=='order_product'?'mp_dd_i_act':'')?>" href="/dashboard/order_product.php?<?=htmlspecialchars($an_q)?>"><i class="fal fa-box"></i><span><?=t::w('Goods', 'Тауарлар')?></span></a>
										<a class="mp_dd_i <?=($menu_name=='abc'?'mp_dd_i_act':'')?>" href="/abc/<?=htmlspecialchars($an_sq)?>"><i class="fal fa-sort-amount-down"></i><span><?=t::w('ABC analysis', 'ABC анализ')?></span></a>
										<div class="mp_dd_sep"></div>
										<!-- Касса есебі мен ОПиУ (бұрын бөлек «Касса» мәзірі болған, 2026-12-09) -->
										<a class="mp_dd_i <?=($menu_name=='kassa'?'mp_dd_i_act':'')?>" href="/kassa/?time=<?=$time_sort?>"><i class="fal fa-cash-register"></i><span><?=t::w('Cashbox', 'Касса')?></span></a>
										<a class="mp_dd_i <?=($menu_name=='opiu'?'mp_dd_i_act':'')?>" href="/opiu/"><i class="fal fa-table"></i><span><?=t::w('PnL report', 'ОПиУ')?></span></a>
										<div class="mp_dd_sep"></div>
										<a class="mp_dd_i <?=(strpos((string)$menu_name, 'client') === 0?'mp_dd_i_act':'')?>" href="/clients/"><i class="fal fa-users"></i><span><?=t::w('Clients', 'Клиенттер')?></span></a>
										<a class="mp_dd_i <?=($menu_name=='order_user'?'mp_dd_i_act':'')?>" href="/dashboard/order_user.php?<?=htmlspecialchars($an_q)?>"><i class="fal fa-user-headset"></i><span><?=t::w('Operator', 'Оператор')?></span></a>
									</div>
									<!-- телефондағы төменгі мәзір үшін (компьютерде көрінбейді) -->
									<a class="mp_topi mp_dd_m <?=(in_array($menu_name, ['order_product', 'order_user', 'abc'])?'mp_topi_act':'')?>" href="/stats/<?=htmlspecialchars($an_sq)?>"><i class="fal fa-chart-bar"></i><span><?=t::w('Analytics', 'Аналитика')?></span></a>
									<a class="mp_topi mp_dd_m <?=($menu_name=='stats'?'mp_topi_act':'')?>" href="/stats/<?=htmlspecialchars($an_sq)?>"><i class="fal fa-chart-line"></i><span><?=t::w('Statistics', 'Статистика')?></span></a>
								</div>
								<style>
									.mp_dd{ position: relative; display: flex; }
									.mp_dd_t{ display: flex; align-items: center; gap: 10px; height: 48px; padding: 0 16px; border-radius: 10px; font-size: 15px; font-weight: 500; color: var(--bp-text2, #545a56); cursor: pointer; user-select: none; transition: .15s; }
									.mp_dd_t i{ font-size: 18px; line-height: 1; color: var(--bp-muted, #767c78); }
									.mp_dd_t .mp_dd_ar{ font-size: 14px; margin-left: -2px; transition: transform .15s; }
									.mp_dd:hover .mp_dd_t, .mp_dd:focus-within .mp_dd_t{ background: var(--bp-pill, #f1f3f0); }
									.mp_dd_act .mp_dd_t, .mp_dd_act:hover .mp_dd_t{ background: #e3f5ec; color: var(--bp-green-ink, #08794b); font-weight: 600; }
									.mp_dd_act .mp_dd_t i{ color: var(--bp-green, #0EA768); }
									.mp_dd:hover .mp_dd_ar, .mp_dd:focus-within .mp_dd_ar{ transform: rotate(180deg); }
									.mp_dd_c{ display: none; position: absolute; top: 100%; left: 0; z-index: 50; min-width: 100%; padding: 4px; background: #fff; border-radius: 14px; box-shadow: var(--bp-pop, 0 8px 24px rgba(0,0,0,.08)); flex-direction: column; gap: 2px; margin-top: 8px; }
									.mp_dd_c::before{ content: ''; position: absolute; left: 0; right: 0; top: -8px; height: 8px; }
									.mp_dd:hover .mp_dd_c, .mp_dd:focus-within .mp_dd_c{ display: flex; }
									.mp_dd_i{ display: flex; align-items: center; gap: 10px; height: 44px; padding: 0 12px; border-radius: 10px; font-size: 15px; font-weight: 500; color: var(--bp-text, #1c1f1d); white-space: nowrap; transition: background-color .15s, color .15s; }
									.mp_dd_i i{ width: 18px; text-align: center; font-size: 17px; color: var(--bp-muted, #767c78); }
									.mp_dd_i:hover{ background: var(--bp-pill, #f1f3f0); }
									.mp_dd_i_act, .mp_dd_i_act:hover{ background: #e3f5ec; color: var(--bp-green-ink, #08794b); font-weight: 600; }
									.mp_dd_i_act i{ color: var(--bp-green, #0EA768); }
									.mp_dd_sep{ height: 1px; margin: 4px 8px; background: var(--bp-line, #e6e8e4); }
									.mp_dd_m{ display: none !important; }
									@media (min-width: 769px){ .an_tabs_m{ display: none; } }
									@media (max-width: 1500px){ .mp_dd_t{ padding: 0 12px; gap: 8px; font-size: 15px; } }
								</style>
								<a class="mp_topi <?=($menu_name=='orders'?'mp_topi_act':'')?>" href="/orders/?time=<?=$time_sort?>"><i class="fal fa-receipt"></i><span><?=t::w('Orders', 'Тапсырыстар')?></span></a>
								<!-- Тауарлар мен Склад бір мәзірде (2026-12-09): жоғарыда тауар бөлімдері, сызықтан кейін склад құжаттары -->
								<? $pm = @$pod_menu_name; $sk_self = strtok((string)@$_SERVER['SCRIPT_NAME'], '?'); $sk_t = (string)@$_GET['t'];
									$sk_cur = $menu_name != 'stock' ? '' : ($sk_self == '/stock/docs.php' ? $sk_t : ['/stock/index.php' => 'index', '/stock/moves.php' => 'moves', '/stock/suppliers.php' => 'sup', '/stock/warehouses.php' => 'wh'][$sk_self] ?? '');
									$sk_items = ['index' => ['/stock/', 'fa-boxes-alt', 'Қалдықтар'], 'receive' => ['/stock/docs.php?t=receive', 'fa-truck-loading', 'Приемка'], 'writeoff' => ['/stock/docs.php?t=writeoff', 'fa-trash-alt', 'Есептен шығару'], 'count' => ['/stock/docs.php?t=count', 'fa-clipboard-list-check', 'Түгендеу'], 'transfer' => ['/stock/docs.php?t=transfer', 'fa-exchange', 'Ауыстыру'], 'oprih' => ['/stock/docs.php?t=oprih', 'fa-plus-square', 'Оприходование'], 'supplier_return' => ['/stock/docs.php?t=supplier_return', 'fa-undo', 'Жеткізушіге қайтару'], 'moves' => ['/stock/moves.php', 'fa-history', 'Журнал'], 'sup' => ['/stock/suppliers.php', 'fa-truck', 'Жеткізушілер'], 'wh' => ['/stock/warehouses.php', 'fa-warehouse', 'Складтар']]; ?>
								<div class="mp_dd <?=(in_array($menu_name, ['products', 'stock'])?'mp_dd_act':'')?>">
									<a class="mp_dd_t" href="/products/" tabindex="0"><i class="fal fa-box"></i><span><?=t::w('Goods', 'Тауарлар')?></span><i class="far fa-angle-down mp_dd_ar"></i></a>
									<div class="mp_dd_c mp_dd_c2">
										<div class="mp_dd_col">
											<div class="mp_dd_h"><?=t::w('Goods', 'Тауарлар')?></div>
											<a class="mp_dd_i <?=($menu_name=='products' && ($pm=='main' || $pm=='item')?'mp_dd_i_act':'')?>" href="/products/"><i class="fal fa-list-ul"></i><span><?=t::w('Goods list', 'Тауарлар тізімі')?></span></a>
											<a class="mp_dd_i <?=($menu_name=='products' && $pm=='catalog'?'mp_dd_i_act':'')?>" href="/products/catalog/"><i class="fal fa-folder"></i><span><?=t::w('Catalog', 'Каталог')?></span></a>
											<a class="mp_dd_i" href="/products/import.php"><i class="fal fa-file-import"></i><span><?=t::w('Import', 'Импорт')?></span></a>
											<a class="mp_dd_i" href="/products/export.php" download><i class="fal fa-file-export"></i><span><?=t::w('Export', 'Экспорт')?></span></a>
											<a class="mp_dd_i" href="/products/labels.php"><i class="fal fa-tags"></i><span><?=t::w('Print labels', 'Жапсырма басу')?></span></a>
										</div>
										<div class="mp_dd_col">
											<div class="mp_dd_h"><?=t::w('Stock', 'Склад')?></div>
											<? foreach ($sk_items as $sk => $sx): ?><a class="mp_dd_i <?=($sk_cur === $sk ? 'mp_dd_i_act' : '')?>" href="<?=$sx[0]?>"><i class="fal <?=$sx[1]?>"></i><span><?=$sx[2]?></span></a><? endforeach ?>
										</div>
									</div>
									<!-- телефондағы төменгі мәзір үшін -->
									<a class="mp_topi mp_dd_m <?=($menu_name=='products'?'mp_topi_act':'')?>" href="/products/"><i class="fal fa-box"></i><span><?=t::w('Goods', 'Тауарлар')?></span></a>
									<a class="mp_topi mp_dd_m <?=($menu_name=='stock'?'mp_topi_act':'')?>" href="/stock/"><i class="fal fa-boxes-alt"></i><span><?=t::w('Stock', 'Склад')?></span></a>
									<a class="mp_topi mp_dd_m <?=($menu_name=='kassa'?'mp_topi_act':'')?>" href="/kassa/?time=<?=$time_sort?>"><i class="fal fa-cash-register"></i><span><?=t::w('Cashbox', 'Касса')?></span></a>
									<a class="mp_topi mp_dd_m <?=($menu_name=='opiu'?'mp_topi_act':'')?>" href="/opiu/"><i class="fal fa-table"></i><span><?=t::w('PnL report', 'ОПиУ')?></span></a>
								</div>
								<style>
									.mp_dd_c2{ flex-direction: row !important; gap: 8px; padding: 8px; }
									.mp_dd_col{ display: flex; flex-direction: column; gap: 2px; min-width: 210px; }
									.mp_dd_col + .mp_dd_col{ padding-left: 8px; border-left: 1px solid var(--bp-line, #e6e8e4); }
									.mp_dd_h{ padding: 6px 12px 4px; font-size: 12px; font-weight: 600; color: var(--bp-muted, #767c78); text-transform: uppercase; letter-spacing: .03em; }
									.mp_dd:has(.mp_dd_c2) .mp_dd_c{ left: auto; right: 0; }
								</style>
								<!-- <a class="mp_topi <?=($menu_name=='opiu'?'mp_topi_act':'')?>" href="/opiu/?time=<?=$time_sort?>">Есеп</a> -->
																<!-- Клиенттер компьютерде Аналитика ішінде; бұл жасырын сілтеме тек телефонның «Тағы» бөлімі үшін -->
								<a class="mp_topi mp_dd_m <?=(strpos((string)$menu_name, 'client') === 0?'mp_topi_act':'')?>" href="/clients/"><i class="fal fa-users"></i><span><?=t::w('Clients', 'Клиенттер')?></span></a>
								<!-- <a class="mp_topi <?=($menu_name=='staff'?'mp_topi_act':'')?>" href="/staff/?time=<?=$time_sort?>">Жұмысшылар</a> -->
							<? endif ?>

						</div>
					</div>
					<!-- Касса программасын жүктеу: мәзірден бөлек, көрініп тұратын белгі (Wipon-дағыдай). kassa/app/ — жүктеу беті -->
					<a class="ah_app <?=(@$menu_name=='kassa_app'?'ah_app_act':'')?>" href="/kassa/app/" title="<?=t::w('Download cash desk app', 'Касса программасын жүктеу')?>" aria-label="<?=t::w('Download cash desk app', 'Касса программасын жүктеу')?>"><i class="fal fa-desktop"></i><span><?=t::w('Cash desk app', 'Касса программасы')?></span><i class="far fa-arrow-to-bottom ah_app_dl"></i></a>
					<style>
						.ah_app{ display: flex; align-items: center; gap: 10px; height: 56px; padding: 0 18px; margin-right: 12px; background: #fff; border-radius: 16px; box-shadow: var(--bp-shadow, 0 1px 4px rgba(0,0,0,.06)); color: var(--bp-text, #1c1f1d); font-size: 15px; font-weight: 500; white-space: nowrap; flex: 0 0 auto; transition: background-color .15s; }
						.ah_app i{ font-size: 18px; color: var(--bp-green, #0EA768); }
						.ah_app .ah_app_dl{ font-size: 14px; color: var(--bp-muted, #767c78); }
						.ah_app:hover, .ah_app_act{ background: #e3f5ec; color: var(--bp-green-ink, #08794b); }
						@media (max-width: 1500px){ .ah_app span, .ah_app .ah_app_dl{ display: none; } .ah_app{ width: 56px; padding: 0; justify-content: center; } }
						@media (max-width: 768px){ .ah_app{ display: none; } }
					</style>
					<div class="ub1_lx">
<?
								// аватар: файл бар болса сурет, жоқ болса аты-жөнінің бас әріптері
								$ava_url = (@$user['img'] && is_file($_SERVER['DOCUMENT_ROOT'].'/assets/uploads/users/'.basename($user['img']))) ? '/assets/uploads/users/'.rawurlencode(basename($user['img'])) : '';
								$ava_ini = htmlspecialchars(mb_strtoupper(mb_substr(trim((string)@$user['name']), 0, 1).mb_substr(trim((string)@$user['surname']), 0, 1)));
								if ($ava_ini === '') $ava_ini = '<i class="fal fa-user"></i>';
								$ava_html = $ava_url ? '<img src="'.$ava_url.'" alt="">' : $ava_ini;
							?>
						<div class="ub1_lt" href="/user/">
							<div class="ub1_ltf">
								<div class=""><?=htmlspecialchars((string)@$user['name'])?> <?=(@$user['surname']?htmlspecialchars(mb_substr($user['surname'],0,1)).'.':'')?></div>
								<span><?//=fun::user_staff_name($user_right['staff_id'])?></span>
							</div>
							<div class="ub1_lti ava_box"><?=$ava_html?></div>
						</div>
						<div class="menu_c acc_menu">
							<div class="acc_hd">
								<div class="acc_hd_av ava_box"><?=$ava_html?></div>
								<div class="acc_hd_t">
									<div><?=htmlspecialchars(trim(@$user['name'].' '.@$user['surname']))?></div>
									<? if (@$user['phone']): ?><span><?=@$user['phone']?></span><? endif ?>
								</div>
							</div>
							<div class="acc_lang">
								<div class="acc_lang_h"><i class="fal fa-globe"></i> <?=t::w('Language', 'Тіл')?></div>
								<div class="acc_lang_c">
									<? foreach ($langs_short as $lk => $lv): ?>
										<a class="acc_lang_i <?=($ui_lang==$lk?'acc_lang_act':'')?>" href="?<?=http_build_query(array_merge($_GET, ['lang' => $lk]))?>" title="<?=$langs[$lk]?>"><?=$lv?></a>
									<? endforeach ?>
								</div>
							</div>
							<div class="acc_list">
								<? if (@$user_right['positions_id'] != 3): // Компания баптаулары: company/index.php ?>
									<a class="menu_ci" href="/start/"><? // «Жұмысты бастау»: виджет X-пен жабылса осы жерден ашылады ?>
										<div class="menu_cin"><i class="fal fa-rocket"></i></div>
										<div class="menu_cih"><?=t::w('Get started', 'Жұмысты бастау')?></div>
									</a>
									<a class="menu_ci" href="/company/">
										<div class="menu_cin"><i class="fal fa-cog"></i></div>
										<div class="menu_cih"><?=t::w('Company settings', 'Компания баптаулары')?></div>
									</a>
								<? endif ?>
								<a class="menu_ci" href="/kassa/app/"><? // Касса программасы: телефонда жоғарғы белгі жасырын, сондықтан мұнда да ?>
									<div class="menu_cin"><i class="fal fa-desktop"></i></div>
									<div class="menu_cih"><?=t::w('Cash desk app', 'Касса программасы')?></div>
								</a>
								<a class="menu_ci" href="/team/">
									<div class="menu_cin"><i class="fal fa-user-headset"></i></div>
									<div class="menu_cih"><?=t::w('Staff', 'Жұмысшылар')?></div>
								</a>
								<? if (@$user_right['positions_id'] != 3): ?>
									<a class="menu_ci" href="/receipt/">
										<div class="menu_cin"><i class="fal fa-print"></i></div>
										<div class="menu_cih"><?=t::w('Receipt', 'Чек')?></div>
									</a>
									<a class="menu_ci" href="/printers/"><? // Принтерлер (2026-12-09, иесі): чек және жапсырма принтері ?>
										<div class="menu_cin"><i class="fal fa-barcode-alt"></i></div>
										<div class="menu_cih"><?=t::w('Printers', 'Принтерлер')?></div>
									</a>
									<a class="menu_ci" href="/promo/">
										<div class="menu_cin"><i class="fal fa-tags"></i></div>
										<div class="menu_cih"><?=t::w('Promotions', 'Акциялар')?></div>
									</a>
									<a class="menu_ci" href="/pay/">
										<div class="menu_cin"><i class="fal fa-wallet"></i></div>
										<div class="menu_cih"><?=t::w('Plan payment', 'Оплата')?></div>
									</a>
								<? endif ?>
								<a class="menu_ci ac_open" href="/acc/">
									<div class="menu_cin"><i class="fal fa-user"></i></div>
									<div class="menu_cih"><?=t::w('Account', 'Аккаунт')?></div>
								</a>
								<a class="menu_ci acc_exit" href="/exit.php">
									<div class="menu_cin"><i class="fal fa-sign-out"></i></div>
									<div class="menu_cih"><?=t::w('Log out', 'Шығу')?></div>
								</a>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<script>/* жоғарғы мәзір биіктігі: бет атауы астынан басталуы үшін (berik_admin.css --ah-h) */(function(){var h=document.querySelector('.aheader');if(!h)return;var s=function(){document.documentElement.style.setProperty('--ah-h',h.offsetHeight+'px')};s();addEventListener('resize',s);addEventListener('load',s)})();</script>
<? endif ?>

<!-- <? if ($site_set['menu']): ?>
   <div class="pmenu">
      <div class="pmenu_c">
         <a class="pmenu_i <?=($menu_name=='cashbox'?'pmenu_i_act':'')?>" href="/cashbox/">
				<i class="far fa-shopping-bag"></i>
				<span>Касса</span>
			</a>
         <a class="pmenu_i <?=($menu_name=='return'?'pmenu_i_act':'')?>" href="/return/">
				<i class="far fa-undo"></i>
				<span>Возврат</span>
			</a>
         <a class="pmenu_i <?=($menu_name=='orders'?'pmenu_i_act':'')?>" href="/orders/">
				<i class="far fa-list-ul"></i>
				<span>История</span>
			</a>
         <a class="pmenu_i <?=($menu_name=='acc'?'pmenu_i_act':'')?>" href="/acc/">
				<i class="far fa-user"></i>
				<span>Аккаунт</span>
			</a>
      </div>
   </div>
<? endif ?> -->


<? if ($site_set['menu']): ?>
	<div class="bl_c">
		<div class="head_c<?=(!empty($page_back) ? ' head_c_back' : '')?>">
			<? if (!empty($page_back)): // телефонда жоғарғы мәзір жасырын, сондықтан мұнда ?><a class="head_back head_back_m" href="<?=$page_back[0]?>"><i class="far fa-arrow-left"></i><?=$page_back[1]?></a><? endif ?>
			<h1><?=(isset($page_key) ? t::w($page_key, $page_name) : $page_name)?></h1>
			
		</div>
	</div>
<? endif ?>