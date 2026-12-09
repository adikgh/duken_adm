// Чек редакторы (2026-12-09): ортада қағаз (кассадағы order_print.php-мен бірдей құрылым), бөлігін басқанда сол бөлімнің баптауы.
// Сақтау, логотип, әдепкіге қайтару — receipt/get.php (бұрынғыдай)
(function () {
	var tw = function (k, d) { return (window.bw && window.bw[k]) || d };
	function page() { return document.querySelector('.rc_page'); }
	function form() { return document.querySelector('.rc_form'); }

	var LBL = {
		kz: { l_name: 'Атауы', l_qty: 'Саны', l_sum: 'Сомасы', l_total: 'ЖАЛПЫ', l_topay: 'ТӨЛЕУГЕ', l_client: 'Клиент', l_ph: 'Нөмір' },
		ru: { l_name: 'Наименование', l_qty: 'Кол.', l_sum: 'Сумма', l_total: 'ОБЩИЙ', l_topay: 'К ОПЛАТЕ', l_client: 'Клиент', l_ph: 'Номер' }
	};
	var ITEMS = [
		{ ru: 'Хлеб белый', kz: 'Ақ нан', q: '1', s: 250 },
		{ ru: 'Молоко 3,2% 1 л', kz: 'Сүт 3,2% 1 л', q: '2', s: 1180 },
		{ ru: 'Сыр красный', kz: 'Қызыл ірімшік', q: '0,45 кг', s: 2025 },
		{ ru: 'Кока-кола 1 л', kz: 'Кока-кола 1 л', q: '1', s: 790 }
	];
	var ZN = { head: tw('rc:Header', 'Басы'), info: tw('rc:Number, date', 'Нөмір, күні'), items: tw('Goods', 'Тауарлар'), client: tw('Client', 'Клиент'), foot: tw('rc:Footer', 'Соңы') };
	var base = null; // сақталған күй (өзгеріс бар ма)

	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
	function nl(s) { return esc(s).replace(/\n/g, '<br>'); }

	function cfg() {
		var f = form(), c = {};
		if (!f) return c;
		Array.prototype.forEach.call(f.elements, function (e) {
			if (!e.name) return;
			if (e.type === 'checkbox') c[e.name] = e.checked;
			else if (e.type === 'radio') { if (e.checked) c[e.name] = e.value; }
			else if (e.type !== 'file') c[e.name] = e.value;
		});
		return c;
	}
	function snap() { var c = cfg(); delete c.lw_pick; return JSON.stringify(c); }

	// Қағаздағы бір бөлік: басқанда баптауы ашылады
	function zone(z, html, ghost) {
		return '<div class="rc_z' + (ghost ? ' rc_ghost' : '') + '" data-z="' + z + '"><span class="rc_zl">' + ZN[z] + '</span>' + html + '</div>';
	}

	function render() {
		var p = page(), box = p && p.querySelector('.rc_paper');
		if (!box) return;
		var c = cfg(), d = p.dataset;
		var w = c.width === '0' ? +d.bw : +c.width;
		var sum = 0, h = '', x;
		ITEMS.forEach(function (i) { sum += i.s; });
		var cp = (p.querySelector('[name=pv_copy]:checked') || {}).value || '1';

		// Басы
		x = '';
		if (c.logo_on && c.logo) x += '<div class="rc_logo"><img src="' + esc(c.logo) + '" style="width:' + (+c.logo_w || 60) + '%"></div>';
		else if (c.logo_on) x += '<div class="rc_ph"><i class="fal fa-image"></i> ' + esc(tw('Logo not uploaded', 'Логотип жүктелмеген')) + '</div>';
		if (c.title_on) x += '<div class="branch_name">' + esc(c.rtitle || d.title) + '</div>';
		if (c.head_text) x += '<div class="rc_htxt">' + nl(c.head_text) + '</div>';
		if (c.show_status && cp !== '1') x += '<div class="pred_order"><div>' + esc(tw('PRINTED', 'БАСЫЛДЫ')) + ' · ' + cp + '</div></div>';
		h += x ? zone('head', '<div class="head">' + x + '</div>') : zone('head', '<div class="rc_ph">+ ' + esc(tw('Receipt header is empty', 'Чектің басы бос')) + '</div>', 1);

		// Нөмір, күні
		x = '';
		if (c.show_number) x += '<div class="number' + (c.big_number ? ' rc_bign' : '') + '">' + '№ 01-0042</div>' /* чек коды (032): экранда КК-СССС */;
		if (c.show_date) { var t = new Date(), z = function (n) { return (n < 10 ? '0' : '') + n; };
			x += '<div class="head_bd"><b>' + z(t.getDate()) + '-' + z(t.getMonth() + 1) + '-' + t.getFullYear() + ', ' + z(t.getHours()) + ':' + z(t.getMinutes()) + '</b></div>'; }
		if (c.show_additional) x += '<div class="additional">' + (c.item_lang === 'kz' ? 'Пакетсіз' : 'Без пакета') + '</div>';
		h += x ? zone('info', '<div class="head2">' + x + '</div>') : zone('info', '<div class="rc_ph">+ ' + esc(tw('No number and date', 'Нөмір мен күні жоқ')) + '</div>', 1);

		// Тауарлар
		x = '<table><tr class="tr_border"><td><b>' + esc(c.l_name) + '</b></td><td class="c_q"><b>' + esc(c.l_qty) + '</b></td><td class="c_s"><b>' + esc(c.l_sum) + '</b></td></tr>';
		ITEMS.forEach(function (i, n) {
			x += '<tr class="tr"><td>' + (c.item_num ? (n + 1) + '. ' : '') + esc(i[c.item_lang] || i.ru) + '</td><td class="c_q san">' + i.q + '</td><td class="c_s">' + i.s + '</td></tr>';
		});
		var sep = '<tr class="tr_sep2"><td colspan="3"></td></tr><tr class="tr_sep1"><td colspan="3"></td></tr><tr class="tr_sep2"><td colspan="3"></td></tr>';
		x += sep + '<tr class="tr"><td><b>' + esc(c.l_total) + '</b></td><td></td><td class="c_s"><b>' + sum + '</b></td></tr>';
		if (c.show_topay) x += sep + '<tr class="tr"><td><b>' + esc(c.l_topay) + '</b></td><td></td><td class="c_s"><b>' + sum + '</b></td></tr>';
		h += zone('items', x + '</table>');

		// Клиент
		x = '';
		if (c.show_phone) x += '<p>' + esc(c.l_ph) + ': <b>87001234567</b></p>';
		if (c.show_cashback) x += '<p>' + esc(tw('Cashback for order', 'Тапсырыс үшін кэшбэк')) + ': <b>+52</b></p><p>' + esc(tw('Cashback balance', 'Жиналған кэшбэк')) + ': <b>1 240</b></p>';
		h += c.show_client && x ? zone('client', '<div class="clens"><div class="clens1">' + esc(c.l_client) + '</div><div class="clens2">' + x + '</div></div>')
			: zone('client', '<div class="rc_ph">+ ' + esc(tw('Client section is off', 'Клиент бөлімі өшірулі')) + '</div>', 1);

		// Соңы
		h += c.footer ? zone('foot', '<div class="rc_foot">' + nl(c.footer) + '</div>') : zone('foot', '<div class="rc_ph">+ ' + esc(tw('Add footer text', 'Соңына жазу қосу')) + '</div>', 1);

		box.className = 'rc_paper app p' + w + ' fs_' + c.font + ' ts_' + c.title_size;
		box.innerHTML = h;
		var on = p.querySelector('.rc_tab.on'); if (on) mark(on.dataset.t);
		deps(p, c);
		dirty();
	}

	// Тәуелді бөлімдер
	function deps(p, c) {
		var t = function (s, on) { var e = p.querySelector(s); if (e) e.classList.toggle('rc_off', !on); };
		t('.rc_logo_f', c.logo_on); t('.rc_title_f', c.title_on); t('.rc_num_f', c.show_number); t('.rc_cl_f', c.show_client);
	}

	// Сақталмаған өзгеріс
	function dirty() {
		var p = page(); if (!p || base === null) return;
		var ch = snap() !== base;
		p.classList.toggle('rc_dirty', ch);
		var s = p.querySelector('.rc_save'); if (s) s.disabled = !ch;
		var st = p.querySelector('.rc_state'); if (st) st.textContent = ch ? tw('There are unsaved changes', 'Сақталмаған өзгеріс бар') : tw('Everything is saved', 'Барлығы сақталған');
	}

	// Бөлім ашу (таб + қағаздағы белгі)
	function open(t) {
		var p = page(); if (!p) return;
		p.querySelectorAll('.rc_tab').forEach(function (b) { b.classList.toggle('on', b.dataset.t === t); });
		p.querySelectorAll('.rc_sec').forEach(function (s) { s.classList.toggle('on', s.dataset.t === t); });
		mark(t);
	}
	function mark(t) { page().querySelectorAll('.rc_z').forEach(function (z) { z.classList.toggle('on', z.dataset.z === t); }); }

	function post(act, data, done) {
		data.append('csrf', page().dataset.csrf);
		fetch('/receipt/get.php?' + act, { method: 'POST', body: data })
			.then(function (r) { return r.json(); })
			.then(done)
			.catch(function () { mess(tw('Connection error, try again', 'Байланыс қатесі, қайта көріңіз')); });
	}

	function setLogo(url) {
		var p = page(), f = form();
		f.elements.logo.value = url;
		var img = p.querySelector('.rc_logo_i');
		img.src = url; img.classList.toggle('dsp_n', !url);
		p.querySelector('.rc_logo_box .fa-image').classList.toggle('dsp_n', !!url);
		p.querySelector('.rc_logo_del').classList.toggle('dsp_n', !url);
		p.querySelector('.rs_logo_up span').textContent = url ? tw('Replace', 'Ауыстыру') : tw('Upload', 'Жүктеу');
		if (url) f.elements.logo_on.checked = true;
		render();
	}

	function init() {
		if (!page()) return;
		render();
		base = snap();
		dirty();
	}

	$(document).on('input change', '.rc_form, .rc_tools', render);
	$(document).on('ajx:done', init);

	$(document).on('click', '.rc_tab', function () { open(this.dataset.t); });
	$(document).on('click', '.rc_z', function () {
		open(this.dataset.z);
		if (window.matchMedia('(max-width: 999px)').matches) { var f = form(); if (f) f.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
	});

	// Логотип өлшемі → logo_w
	$(document).on('change', '[name=lw_pick]', function () { form().elements.logo_w.value = this.value; render(); });

	// Чек тілі: тауар атауы + жазулар (өзгертілмеген жазулар ғана ауысады)
	$(document).on('change', '.rc_lang input', function () {
		var to = LBL[this.value], from = LBL[this.value === 'kz' ? 'ru' : 'kz'], f = form();
		for (var k in to) if (f.elements[k] && (f.elements[k].value === from[k] || f.elements[k].value === '')) f.elements[k].value = to[k];
		render();
	});

	// Дайын жазу
	$(document).on('click', '.rc_tip', function () {
		var t = form().elements.footer, s = this.textContent.trim();
		if (t.value.indexOf(s) < 0) t.value = t.value.trim() ? t.value.trim() + '\n' + s : s;
		render();
	});

	$(document).on('submit', '.rc_form', function (e) {
		e.preventDefault();
		var btn = this.querySelector('.rc_save'); btn.disabled = true;
		post('save', new FormData(this), function (r) {
			if (r.ok) base = snap();
			dirty();
			mess(r.ok ? tw('Saved successfully', 'Сәтті сақталды') : (r.msg || tw('Error', 'Қате')));
		});
	});
	// Ctrl+S — сақтау
	$(document).on('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'ы') && page()) { e.preventDefault(); var b = page().querySelector('.rc_save'); if (b && !b.disabled) b.click(); }
	});
	window.addEventListener('beforeunload', function (e) { var p = page(); if (p && p.classList.contains('rc_dirty')) { e.preventDefault(); e.returnValue = ''; } });

	$(document).on('click', '.rc_reset', function () {
		var b = this.dataset.b || '', fd = new FormData(); if (b) fd.append('bid', b); // точка: барлық точкадағы чекке қайту
		ask(b ? tw('This branch receipt will be the same as in all branches. Agree?', 'Бұл точканың чегі барлық точкадағыдай болады. Келісесіз бе?') : tw('Reset the receipt to default? All settings will be deleted.', 'Чекті бастапқы күйге қайтарасыз ба? Барлық баптау өшеді.'), function () {
			post('reset', fd, function (r) {
				mess(r.ok ? tw('Done: default receipt', 'Сәтті: әдепкі чек') : (r.msg || tw('Error', 'Қате')));
				if (r.ok) { base = null; ajx('.rc_page', init); }
			});
		}, { ok: tw('Reset', 'Қайтару'), danger: true });
	});

	// Сынақ басу: қағаз ғана жасырын iframe-де (белгілер мен бос бөліктерсіз) браузердің принтеріне шығады
	$(document).on('click', '.rc_test', function () {
		var pp = page().querySelector('.rc_paper').cloneNode(true), w = /p58/.test(pp.className) ? 58 : 80;
		pp.querySelectorAll('.rc_ghost, .rc_zl, .rc_ph').forEach(function (e) { e.remove(); });
		pp.querySelectorAll('.rc_z').forEach(function (e) { e.classList.remove('on'); });
		var css = (document.querySelector('link[href*="receipt.css"]') || {}).href || '/assets/css/receipt.css';
		var fr = document.createElement('iframe');
		fr.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
		document.body.appendChild(fr);
		var d = fr.contentDocument;
		d.open();
		d.write('<!doctype html><html><head><meta charset="utf-8"><link rel="stylesheet" href="' + css + '"><style>@page{size:' + w + 'mm auto;margin:0}body{margin:0}.rc_paper{box-shadow:none;padding:0 2mm}.rc_paper .rc_z{outline:0;background:none;cursor:default}</style></head><body>' + pp.outerHTML + '</body></html>');
		d.close();
		fr.onload = function () { fr.contentWindow.focus(); fr.contentWindow.print(); setTimeout(function () { fr.remove(); }, 1000); };
	});

	// Логотип: браузерде кішірейтіп (ені 512px), ақ фонға қойып, PNG қылады
	$(document).on('change', '.rc_logo_up', function () {
		var file = this.files && this.files[0]; this.value = '';
		if (!file) return;
		if (!/^image\//.test(file.type)) return mess(tw('Image files only', 'Тек сурет файлы'));
		var rd = new FileReader();
		rd.onload = function () {
			var im = new Image();
			im.onload = function () {
				var k = Math.min(1, 512 / im.naturalWidth), cv = document.createElement('canvas');
				cv.width = Math.max(1, Math.round(im.naturalWidth * k)); cv.height = Math.max(1, Math.round(im.naturalHeight * k));
				var x = cv.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, cv.width, cv.height); x.drawImage(im, 0, 0, cv.width, cv.height);
				var url = cv.toDataURL('image/png');
				if (url.length > 400000) url = cv.toDataURL('image/jpeg', 0.85);
				if (url.length > 400000) return mess(tw('Logo is too large, choose a smaller image', 'Логотип тым үлкен, кішірек сурет таңдаңыз'));
				setLogo(url);
				mess(tw('Logo added, now press «Save»', 'Логотип қосылды, енді «Сақтау» басыңыз'), 'warn');
			};
			im.onerror = function () { mess(tw('Image could not be opened', 'Сурет ашылмады')); };
			im.src = rd.result;
		};
		rd.readAsDataURL(file);
	});
	$(document).on('click', '.rc_logo_del', function () { setLogo(''); });

	init();
})();
