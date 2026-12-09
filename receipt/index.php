<? include "../config/core.php";
	require_once "../config/receipt.php";

	if (!$user_id) { header('location: /'); exit; }
	if (@$user_right['positions_id'] == 3) { header('location: /kassa/'); exit; }

	// Чек редакторы (2026-12-09, қайта жасалды): ортада чек қағазы, бөлігін басқанда оң жақта сол бөлімнің баптауы.
	// Сақтау бұрынғыдай: receipt/get.php → company_receipt (точкада company_branch.receipt_cfg). Кассадағы чек: pos.duken.c/orders/order_print.php
	$cmp = (int)$company;
	if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
	// 2+ точкада әр точканың өз чегі (?b=id). b жоқ — барлық точкаға ортақ чек
	$brs = []; $q = db::query("select * from company_branch where company_id = '$cmp' order by number is null, number, id"); while ($q && $x = mysqli_fetch_assoc($q)) $brs[(int)$x['id']] = $x;
	$rb_on = count($brs) > 1 && mysqli_num_rows(db::query("SHOW COLUMNS FROM `company_branch` LIKE 'receipt_cfg'"));
	$rb = $rb_on ? (int)@$_GET['b'] : 0; if (!isset($brs[$rb])) $rb = 0;
	$rc = receipt::get($cmp, $rb);
	$rb_own = $rb ? receipt::own($cmp, $rb) : [];
	// Автомат чек: company.print (точкада bt::ot)
	$ap = mysqli_fetch_assoc(db::query("select `print` from company where id = '$cmp'"));
	if ($ap && $rb && class_exists('bt')) $ap = bt::ot($cmp, $rb, $ap + ['id' => $cmp]);
	$logo = $rc['logo']; unset($rc['logo']);

	// Алдын ала көрініс үшін точка (атауы, ені, нөмір коды): таңдалғаны не бірінші
	$br = $rb ? $brs[$rb] : (reset($brs) ?: []);
	$br_title = trim((string)@$br['print_title']) ?: 'Berik Duken';
	$br_w = (int)@$br['print_width'] == 58 ? 58 : 80;

	$h = function ($s) { return htmlspecialchars((string)$s); };
	$chk = function ($k) use ($rc) { return $rc[$k] ? 'checked' : ''; };
	// Ауыстырғыш: $hint — астындағы түсіндірме
	$sw = function ($k, $t, $hint = '') use ($chk, $h) {
		return '<label class="rs_sw rc_sw"><input type="checkbox" name="'.$k.'" value="1" '.$chk($k).'><span></span><b>'.$t.($hint ? '<small>'.$h($hint).'</small>' : '').'</b></label>';
	};
	// Сегмент (radio): $form — форманың сыртындағы өріс үшін
	$opt = function ($k, $list, $form = '') use ($rc) {
		$x = '';
		foreach ($list as $v => $t) $x .= '<label><input type="radio" name="'.$k.'" value="'.$v.'"'.($form ? ' form="'.$form.'"' : '').' '.((string)$rc[$k] === (string)$v ? 'checked' : '').'><i>'.$t.'</i></label>';
		return '<div class="rc_seg">'.$x.'</div>';
	};
	$inp = function ($k, $t, $max = 30, $ph = '') use ($rc, $h) {
		return '<label class="rc_f"><span>'.$t.'</span><input type="text" name="'.$k.'" class="cl_inp" maxlength="'.$max.'" autocomplete="off"'.($ph !== '' ? ' placeholder="'.$h($ph).'"' : '').' value="'.$h($rc[$k]).'"></label>';
	};
	// Логотип ені: 4 өлшем (бұрын 20–100 сырғытпа). Сақталған мән ең жақынына сәйкес келеді
	$lw = (int)$rc['logo_w']; $lws = [40 => 'Кіші', 60 => 'Орташа', 80 => 'Үлкен', 100 => 'Толық ені'];
	$lw_near = 60; foreach ($lws as $v => $t) if (abs($v - $lw) < abs($lw_near - $lw)) $lw_near = $v;

	$tabs = ['head' => ['fa-heading', 'Басы'], 'info' => ['fa-hashtag', 'Нөмір, күні'], 'items' => ['fa-list-ul', 'Тауарлар'], 'client' => ['fa-user', 'Клиент'], 'foot' => ['fa-align-center', 'Соңы']];

	// site setting
	$menu_name = 'receipt';
	$page_name = 'Чек';
	$css = ['clients', 'receipt'];
	$js = ['receipt'];
?>
<? include "../block/header.php"; ?>

<div class="bl_c cl_page rc_page" data-csrf="<?=$_SESSION['csrf']?>" data-title="<?=$h($br_title)?>" data-bw="<?=$br_w?>" data-code="<?=$h((string)@$br['code'])?>">

	<? if ($rb_on): ?>
	<nav class="rc_pts">
		<a href="/receipt/" class="<?=(!$rb ? 'on' : '')?>"><i class="fal fa-store"></i> <?=t::w('rc:All points', 'Барлық точка')?></a>
		<? foreach ($brs as $x): $o = receipt::own($cmp, (int)$x['id']); ?><a href="/receipt/?b=<?=(int)$x['id']?>" class="<?=($rb == $x['id'] ? 'on' : '')?>"><i class="fal fa-map-marker-alt"></i> <?=$h($x['name'])?><? if ($o): ?> <span class="rc_dot" title="<?=$h(t::w('rc:Own', 'Өз баптауы бар'))?>"></span><? endif ?></a><? endforeach ?>
	</nav>
	<div class="cl_small rc_pts_n"><?=$h($rb ? t::w('rc:point_note', 'Тек осы точканың чегі. «Барлық точка» чегінен өзгерткеніңіз ғана осында сақталады.') : t::w('rc:all_note', 'Барлық точканың чегі. Бір точканың чегі басқаша болса, жоғарыдан сол точканы таңдаңыз.'))?></div>
	<? endif ?>

	<div class="rc_wrap">

		<!-- Чек қағазы -->
		<section class="rc_stage">
			<div class="rc_tools">
				<div class="rc_tool"><span>Ені</span><?=$opt('width', ['0' => 'Точкадағыдай ('.$br_w.')', '80' => '80 мм', '58' => '58 мм'], 'rc_form')?></div>
				<div class="rc_tool rc_pv_t"><span>Көрініс</span><div class="rc_seg">
					<label><input type="radio" name="pv_copy" value="1" checked><i>Чек</i></label>
					<label><input type="radio" name="pv_copy" value="2"><i>Қайта басылған</i></label>
				</div></div>
				<? if ($ap): ?>
				<div class="rc_tool rc_auto">
					<input type="hidden" name="has_print" value="1" form="rc_form">
					<label class="rs_sw rs_sw_s" title="Касса «Сақтау» басқанда чек бірден басылады"><input type="checkbox" name="auto_print" value="1" form="rc_form" <?=((int)$ap['print'] == 1 ? 'checked' : '')?>><span></span><b>Чек өзі шықсын</b></label>
				</div>
				<? endif ?>
				<button type="button" class="cl_btn cl_btn_light rc_test" title="Браузер арқылы осы принтерге сынақ чек"><i class="fal fa-print"></i> Сынақ басу</button>
			</div>
			<div class="rc_desk"><div class="rc_paper"></div></div>
			<div class="rc_hint"><i class="fal fa-hand-pointer"></i> Чектің кез келген бөлігін басыңыз — сол бөлімнің баптауы ашылады. Тауарлар мен сомалар — мысал.</div>
		</section>

		<!-- Баптау -->
		<form class="rc_form rc_panel" id="rc_form" autocomplete="off">
			<? if ($rb): ?><input type="hidden" name="bid" value="<?=$rb?>"><? endif ?>
			<input type="hidden" name="logo_w" value="<?=$lw?>">

			<nav class="rc_tabs">
				<? $i = 0; foreach ($tabs as $k => $t): ?><button type="button" class="rc_tab<?=(!$i++ ? ' on' : '')?>" data-t="<?=$k?>"><i class="fal <?=$t[0]?>"></i><span><?=$t[1]?></span></button><? endforeach ?>
			</nav>

			<div class="rc_body">

				<!-- Басы -->
				<div class="rc_sec on" data-t="head">
					<div class="rc_sh">Чектің басы</div>
					<?=$sw('logo_on', 'Логотип', 'Термопринтер ақ-қара басады: анық, қара-ақ логотип жақсы шығады')?>
					<div class="rc_sub rc_logo_f">
						<div class="rs_logo_r<?=($rb ? ' dsp_n' : '')?>">
							<div class="rc_logo_box"><img class="rc_logo_i <?=($logo ? '' : 'dsp_n')?>" src="<?=$h($logo)?>" alt=""><i class="fal fa-image <?=($logo ? 'dsp_n' : '')?>"></i></div>
							<label class="cl_btn cl_btn_light rs_logo_up"><i class="fal fa-upload"></i> <span><?=($logo ? 'Ауыстыру' : 'Жүктеу')?></span><input type="file" class="rc_logo_up" accept="image/png,image/jpeg,image/webp" hidden></label>
							<button type="button" class="cl_btn cl_btn_light rc_logo_del <?=($logo ? '' : 'dsp_n')?>" title="Логотипті өшіру"><i class="fal fa-trash-alt"></i></button>
							<input type="hidden" name="logo" value="<?=$h($logo)?>">
						</div>
						<? if ($rb): ?><div class="cl_small">Логотип барлық точкаға ортақ, «Барлық точка» чегінде ауыстырылады.</div><? endif ?>
						<div class="rc_f"><span>Логотип өлшемі</span><div class="rc_seg rc_lw_seg"><? foreach ($lws as $v => $t): ?><label><input type="radio" name="lw_pick" value="<?=$v?>" <?=($v == $lw_near ? 'checked' : '')?>><i><?=$t?></i></label><? endforeach ?></div></div>
					</div>

					<?=$sw('title_on', 'Дүкен атауы')?>
					<div class="rc_sub rc_title_f">
						<label class="rc_f"><span>Атауы</span><input type="text" name="rtitle" class="cl_inp" maxlength="40" autocomplete="off" placeholder="<?=$h($br_title)?>" value="<?=$h($rc['rtitle'])?>"></label>
						<div class="cl_small">Бос қалса точканың атауы шығады: <?=$h($br_title)?></div>
						<div class="rc_f"><span>Атау өлшемі</span><?=$opt('title_size', ['s' => 'Кіші', 'm' => 'Орташа', 'l' => 'Үлкен'])?></div>
					</div>

					<label class="rc_f"><span>Атаудың астындағы жазу</span><textarea name="head_text" autocomplete="off" class="cl_inp" rows="3" maxlength="300" placeholder="Мекенжай, телефон, Instagram&#10;Мысалы: Ақтау, 12 мкр, 5 үй&#10;+7 700 000 00 00"><?=$h($rc['head_text'])?></textarea></label>
				</div>

				<!-- Нөмір, күні -->
				<div class="rc_sec" data-t="info">
					<div class="rc_sh">Нөмір, күні, белгілер</div>
					<?=$sw('show_number', 'Чек нөмірі')?>
					<div class="rc_sub rc_num_f"><?=$sw('big_number', 'Нөмір өте ірі', 'Клиентті нөмірмен шақырсаңыз ыңғайлы')?></div>
					<?=$sw('show_date', 'Күні мен уақыты')?>
					<?=$sw('show_additional', 'Түсініктеме', 'Кассир сатуға түсініктеме жазса, чекте шығады')?>
					<?=$sw('show_status', 'Қайта басу белгісі', 'Чекті екінші рет басқанда «РАСПЕЧАТАНО · 2» не «ИЗМЕНЕНО» деп жазылады')?>
				</div>

				<!-- Тауарлар -->
				<div class="rc_sec" data-t="items">
					<div class="rc_sh">Тауарлар және сома</div>
					<div class="rc_f"><span>Чек тілі <small>(тауар атауы мен жазулар бірден ауысады)</small></span>
						<div class="rc_seg rc_lang"><? foreach (['kz' => 'Қазақша', 'ru' => 'Орысша'] as $v => $t): ?><label><input type="radio" name="item_lang" value="<?=$v?>" <?=($rc['item_lang'] === $v ? 'checked' : '')?>><i><?=$t?></i></label><? endforeach ?></div>
					</div>
					<div class="rc_f"><span>Тауар жазуының өлшемі</span><?=$opt('font', ['s' => 'Кіші', 'm' => 'Орташа', 'l' => 'Үлкен'])?></div>
					<?=$sw('item_num', 'Тауарларды нөмірлеу', '1. 2. 3. деп')?>
					<?=$sw('show_topay', 'Төлеуге жолы', 'Жалпы сомадан кейін тағы бір жол')?>
					<div class="rc_f"><span>Жазулар</span></div>
					<div class="rc_grid3">
						<?=$inp('l_name', 'Тауар бағаны')?><?=$inp('l_qty', 'Саны')?><?=$inp('l_sum', 'Сомасы')?>
						<?=$inp('l_total', 'Жалпы')?><?=$inp('l_topay', 'Төлеуге')?>
					</div>
				</div>

				<!-- Клиент -->
				<div class="rc_sec" data-t="client">
					<div class="rc_sh">Клиент</div>
					<?=$sw('show_client', 'Клиент бөлімі', 'Сатуға клиент таңдалса ғана шығады')?>
					<div class="rc_sub rc_cl_f">
						<?=$sw('show_phone', 'Телефон нөмірі')?>
						<?=$sw('show_cashback', 'Кэшбэк және баланс')?>
						<div class="rc_grid3 rc_grid2"><?=$inp('l_client', 'Бөлім атауы')?><?=$inp('l_ph', 'Нөмір жолы')?></div>
					</div>
				</div>

				<!-- Соңы -->
				<div class="rc_sec" data-t="foot">
					<div class="rc_sh">Чектің соңы</div>
					<label class="rc_f"><span>Соңындағы жазу</span><textarea name="footer" autocomplete="off" class="cl_inp" rows="4" maxlength="500" placeholder="Мысалы: Рахмет! Тағы күтеміз :)&#10;Тауарды 14 күн ішінде чекпен қайтаруға болады"><?=$h($rc['footer'])?></textarea></label>
					<div class="rc_tips"><span>Дайын жазу:</span>
						<button type="button" class="rc_tip">Рахмет! Тағы күтеміз :)</button>
						<button type="button" class="rc_tip">Спасибо за покупку!</button>
						<button type="button" class="rc_tip">Тауарды 14 күн ішінде чекпен қайтаруға болады</button>
					</div>
				</div>

			</div>

			<div class="rc_bar">
				<? if ($rb): ?><? if ($rb_own): ?><button type="button" class="cl_btn cl_btn_light rc_reset" data-b="<?=$rb?>" title="<?=$h(t::w('rc:As all', 'Барлық точкадағыдай'))?>"><i class="fal fa-undo"></i> <span><?=t::w('rc:As all', 'Барлық точкадағыдай')?></span></button><? endif ?>
				<? else: ?><button type="button" class="cl_btn cl_btn_light rc_reset" title="Әдепкі чекке қайтару"><i class="fal fa-undo"></i> <span>Әдепкі</span></button><? endif ?>
				<span class="rc_state">Өзгеріс жоқ</span>
				<button type="submit" class="cl_btn cl_btn_green rc_save" disabled><i class="fal fa-check"></i> Сақтау</button>
			</div>
		</form>
	</div>

</div>

<? include "../block/footer.php"; ?>
