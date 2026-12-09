<? include "config/core.php";

	// Кірген адам бірден Аналитикаға (Статистика) барады.
	// Кассир (рөл 3) үшін /stats/ өзі /kassa/-ға жібереді.
	$sign_home = '/stats/';
	if ($user_id) { header('location: '.$sign_home); exit(); }


	// site setting
	$menu_name = 'main';
	$page_title = t::w('Admin sign-in', 'Админге кіру'); // site_menu-дегі «Вход в кассу» орнына
	$site_set['menu'] = false;
	$site_set['footer'] = false;
	$css = ['sign'];
	$js = ['sign'];
?>
<? include "block/header.php"; ?>

	<div class="u_sign">
		<div class="lg_wrap">

			<!-- Сол жақ: бренд (телефонда жоғарғы жасыл жолақ) -->
			<div class="lg_side">
				<div class="lg_brand">
					<span class="lg_logo"><img src="/assets/img/logo/berik-icon.svg" alt="Berik Duken" width="44" height="44"></span>
					<span class="lg_name"><span>Berik <b>Duken</b></span><small>Admin</small></span>
				</div>
				<div class="lg_side_t">
					<h2 class="lg_slogan"><?=t::h('Manage your business in one place', 'Кәсібіңізді бір жерден басқарыңыз')?></h2>
					<ul class="lg_feats">
						<li><i class="fal fa-chart-line"></i><span><?=t::h('Analytics and statistics', 'Аналитика мен статистика')?></span></li>
						<li><i class="fal fa-cash-register"></i><span><?=t::h('Cashbox and stock accounting', 'Касса және склад есебі')?></span></li>
						<li><i class="fal fa-receipt"></i><span><?=t::h('Sales and products', 'Сатылымдар мен тауарлар')?></span></li>
					</ul>
				</div>
				<div class="lg_side_f">© Berik Duken, <?=date('Y')?></div>
			</div>

			<!-- Оң жақ: кіру формасы -->
			<div class="lg_main">
				<div class="usign_c">
					<div class="lg_head">
						<span class="lg_badge"><i class="far fa-shield-check"></i> <?=t::h('Admin', 'Админ')?></span>
						<h1 class="lg_h"><?=t::h('Sign in to the system', 'Жүйеге кіру')?></h1>
						<p class="lg_p"><?=t::h('Enter your phone number and password', 'Телефон нөміріңіз бен парольді жазыңыз')?></p>
					</div>
					<? include "block/sign_form.php"; ?>
				</div>
				<a class="lg_made gprog_bl gp_made" href="https://gprog.kz" target="_blank" rel="noopener"><span><?=t::h('Made at gprog 1', '#gprog-та')?></span><span class="gprog_heart"><i class="fas fa-heart"></i></span><span><?=t::h('Made at gprog 2', 'жасалған')?></span></a>
			</div>

		</div>
	</div>

<? include "block/footer.php"; ?>
