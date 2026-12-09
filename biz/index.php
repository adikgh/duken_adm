<? include "../config/core.php";
	require_once "../config/biz_template.php";

	// Бизнес түрі (шаблон): тізім, әр шаблонның санат/тауарлары, «Қолдану» батырмасы (тек Создатель мен Директор).
	// Қолдану қайта басылса қосарланбайды (btpl::apply атауы бойынша табады). Каталог бос емес болса — растау сұралады.
	if (!$user_id || !$company) { header('location: /'); exit; }
	$can = in_array((int)@$user_right['positions_id'], [1, 2], true);
	if (!$can) { header('location: /'); exit; }
	if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
	$h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
	$sum = function ($v) { return number_format((int)$v, 0, '', ' ').' ₸'; };

	// ---- қолдану (POST + CSRF), нәтиже сессия арқылы бір рет көрсетіледі ----
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		if (!hash_equals($_SESSION['csrf'], (string)@$_POST['csrf'])) $r = ['ok' => false, 'err' => t::w('k:Бетті жаңартып, қайта көріңіз', 'Бетті жаңартып, қайта көріңіз')];
		else $r = btpl::apply($company, (int)@$_POST['tpl']);
		$_SESSION['btpl_res'] = $r + ['tpl' => (int)@$_POST['tpl']];
		header('location: /biz/'.((int)@$_POST['tpl'] ? '#t'.(int)$_POST['tpl'] : '')); exit;
	}
	$res = @$_SESSION['btpl_res']; unset($_SESSION['btpl_res']);

	$list = btpl::all();
	$cur = btpl::of($company);
	$empty = btpl::catalog_empty($company);

	$menu_name = 'products';
	$page_name = t::w('k:Бизнес түрі', 'Бизнес түрі');
	$css = ['stock', 'biz'];
?>
<? include "../block/header.php"; ?>

<div class="bl_c wb_page bz_page">

	<p class="wb_sub"><?=t::h('k:Бизнес түрін таңдап, «Қолдану» батырмасын басыңыз: санаттар мен тауарлар бағасымен және штрихкодымен қосылады, қалдық нө~3ae5f1', 'Бизнес түрін таңдап, «Қолдану» батырмасын басыңыз: санаттар мен тауарлар бағасымен және штрихкодымен қосылады, қалдық нөл болады. Қайта басқанда бар тауар қайталанбайды.')?><? if ($cur): ?> <?=t::h('k:Қазіргі түр:', 'Қазіргі түр:')?> <b><?=$h($cur['name_kz'])?></b>.<? endif ?></p>

	<? if ($res): ?>
		<div class="wb_box bz_msg <?=($res['ok'] ? 'bz_ok' : 'bz_err')?>">
			<? if ($res['ok']): ?>
				<i class="fal fa-check-circle"></i> <?=t::h('k:Шаблон қолданылды: жаңа санат', 'Шаблон қолданылды: жаңа санат')?> <?=(int)$res['cats']?>, <?=t::h('k:жаңа тауар', 'жаңа тауар')?> <?=(int)$res['prods']?>, <?=t::h('k:штрихкод~2', 'штрихкод')?> <?=(int)$res['bc']?><?=($res['same'] ? t::w('k:, бұрыннан бар тауар ', ', бұрыннан бар тауар ').(int)$res['same'] : '')?>.
				<a href="/products/"><?=t::h('k:Тауарларға өту', 'Тауарларға өту')?></a>
			<? else: ?>
				<i class="fal fa-exclamation-circle"></i> <?=$h($res['err'])?>
			<? endif ?>
		</div>
	<? endif ?>

	<? if (!$list): ?>
		<div class="wb_box"><div class="wb_empty"><i class="fal fa-store"></i><div><?=t::h('k:Шаблон жоқ. 009_biz_template.sql іске қосылмаған болуы мүмкін.', 'Шаблон жоқ. 009_biz_template.sql іске қосылмаған болуы мүмкін.')?></div></div></div>
	<? endif ?>

	<? foreach ($list as $t): $cats = btpl::cats($t['id']); $prods = btpl::products($t['id']); $by = []; foreach ($prods as $p) $by[(int)$p['category_id']][] = $p; ?>
		<div class="wb_box bz_tpl<?=($cur && (int)$cur['id'] === (int)$t['id'] ? ' bz_cur' : '')?>" id="t<?=(int)$t['id']?>">
			<div class="wb_box_h">
				<div class="bz_ttl"><i class="fal <?=$h($t['icon'] ?: 'fa-store')?>"></i> <?=$h($t['name_kz'])?>
					<? if ($cur && (int)$cur['id'] === (int)$t['id']): ?><span class="wb_st wb_st_ok"><?=t::h('k:Қазіргі', 'Қазіргі')?></span><? endif ?></div>
				<form method="post" action="/biz/"<?=(!$empty ? ' data-ask="'.t::h('k:Каталогта тауар бар. Шаблонның жоқ санаттары мен тауарлары қосылады, барлары өзгермейді. Жалғастырасыз ба?', 'Каталогта тауар бар. Шаблонның жоқ санаттары мен тауарлары қосылады, барлары өзгермейді. Жалғастырасыз ба?').'"' : '')?>>
					<input type="hidden" name="csrf" value="<?=$h($_SESSION['csrf'])?>">
					<input type="hidden" name="tpl" value="<?=(int)$t['id']?>">
					<button type="submit" class="wb_btn wb_btn_green bz_apply"><i class="fal fa-magic"></i> <?=t::h('k:Қолдану', 'Қолдану')?></button>
				</form>
			</div>
			<div class="wb_small"><?=(int)$t['ccnt']?> <?=t::h('k:санат ·', 'санат ·')?> <?=(int)$t['pcnt']?> <?=t::h('k:тауар~2', 'тауар')?></div>
			<? if ($prods): ?>
				<details class="bz_det">
					<summary><?=t::h('k:Тауарларды көрсету', 'Тауарларды көрсету')?></summary>
					<? foreach ($cats as $c): if (empty($by[(int)$c['id']])) continue; ?>
						<div class="bz_cat"><?=$h($c['name'])?></div>
						<div class="wb_table bz_tbl">
							<? foreach ($by[(int)$c['id']] as $p): ?>
								<div class="wb_tr">
									<div class="wb_td wb_td_name"><div class="wb_name"><?=$h($p['name'])?></div><? if ($p['description']): ?><div class="wb_small"><?=$h($p['description'])?></div><? endif ?></div>
									<div class="wb_td" data-h="<?=t::h('k:Өлшем', 'Өлшем')?>"><?=$h($p['unit'])?></div>
									<div class="wb_td" data-h="<?=t::h('k:Баға', 'Баға')?>"><b><?=$sum($p['price'])?></b></div>
									<div class="wb_td" data-h="<?=t::h('k:Көтерме', 'Көтерме')?>"><?=($p['opt_price'] !== null ? $sum($p['opt_price']) : '—')?></div>
								</div>
							<? endforeach ?>
						</div>
					<? endforeach ?>
				</details>
			<? elseif ($cats): ?>
				<div class="bz_chips"><? foreach ($cats as $c): ?><span><?=$h($c['name'])?></span><? endforeach ?></div>
			<? endif ?>
		</div>
	<? endforeach ?>

</div>

<? include "../block/footer.php"; ?>
