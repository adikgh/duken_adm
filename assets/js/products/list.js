// Тауар базасы (products/index.php): іздеу, санат, бет-бетімен жүктеу, жылдам форма, топтап өзгерту. Сервер: /products/act.php
(function () {
	var pg = document.querySelector('.pl_page'); if (!pg) return;
	var CSRF = pg.dataset.csrf, $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var tw = function (k, d) { return (window.bw && window.bw[k]) || d };
	var msg = function (t, k) { if (window.mess) mess(t, k); else alert(t); };
	var rowsEl = $('.pl_rows'), moreW = $('.pl_more_w'), moreB = $('.pl_more'), none = $('.pl_none'), totEl = $('.pl_tot');
	var st = { q: $('.pl_q').value.trim(), cat: $('.pl_cat_f').value, arh: $('.pl_tabs .wb_tab_act').dataset.arh || '0', next: +moreB.dataset.next || 0 };
	var sel = {}, seq = 0, busy = false;

	function post(act, data) {
		var fd = new FormData(); fd.append('csrf', CSRF);
		Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
		return fetch('/products/act.php?' + act, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
	}
	function qs(o) { return Object.keys(o).map(function (k) { return k + '=' + encodeURIComponent(o[k]); }).join('&'); }
	function filt() { return { q: st.q, cat: st.cat, arh: st.arh }; }

	// ---- тізім ----
	function load(reset) {
		var my = ++seq, off = reset ? 0 : st.next;
		moreB.classList.add('wb_btn_wait');
		return fetch('/products/act.php?list&' + qs(filt()) + '&off=' + off, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
			if (my !== seq) return;
			moreB.classList.remove('wb_btn_wait');
			if (!d.ok) { msg(d.msg || tw('Error', 'Қате шықты'), 'err'); return; }
			if (reset) rowsEl.innerHTML = d.html; else rowsEl.insertAdjacentHTML('beforeend', d.html);
			st.next = d.next; moreW.hidden = !d.more; none.hidden = d.total > 0;
			totEl.textContent = tw('%d products', '%d тауар').replace('%d', d.total);
			$$('.pl_sel', rowsEl).forEach(function (c) { c.checked = !!sel[c.value]; });
			bulkBar();
		}).catch(function () { if (my === seq) { moreB.classList.remove('wb_btn_wait'); msg(tw('net_err', 'Байланыс қатесі, қайта көріңіз'), 'err'); } });
	}
	function sync() {
		history.replaceState(null, '', '?' + qs(filt()));
		$('.pl_exp').href = '/products/export.php?' + qs(filt());
	}
	sync();
	var tq = null;
	$('.pl_q').addEventListener('input', function () {
		st.q = this.value.trim();
		// жүктелген жолдар бірден сүзіледі, сосын сервер толық нәтижені береді
		var q = st.q.toLowerCase(), any = false;
		$$('.pr_row', rowsEl).forEach(function (r) { var ok = !q || r.dataset.name.indexOf(q) > -1; r.hidden = !ok; if (ok) any = true; });
		none.hidden = any;
		clearTimeout(tq); tq = setTimeout(function () { sync(); load(true); }, 250);
	});
	// сканер не Enter: бірден іздейді
	$('.pl_q').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(tq); st.q = this.value.trim(); sync(); load(true); } });
	// berik_admin.js тізімді безендіреді (.bsel) де, jQuery 'change' жібереді: сондықтан jQuery арқылы тыңдаймыз
	var onCat = function () { st.cat = $('.pl_cat_f').value; sync(); load(true); };
	if (window.jQuery) jQuery('.pl_cat_f').on('change', onCat); else $('.pl_cat_f').addEventListener('change', onCat);
	$$('.pl_tabs .wb_tab').forEach(function (a) {
		a.addEventListener('click', function (e) {
			e.preventDefault(); st.arh = a.dataset.arh;
			$$('.pl_tabs .wb_tab').forEach(function (x) { x.classList.toggle('wb_tab_act', x === a); });
			sel = {}; sync(); load(true);
		});
	});
	moreB.addEventListener('click', function () { load(false); });
	// төмен жеткенде өзі жүктейді
	if ('IntersectionObserver' in window) new IntersectionObserver(function (es) { if (es[0].isIntersecting && !moreW.hidden && !moreB.classList.contains('wb_btn_wait')) load(false); }, { rootMargin: '300px' }).observe(moreW);

	// ---- таңдау және топтап өзгерту ----
	function bulkBar() {
		var n = Object.keys(sel).length, b = $('.pl_bulk');
		b.hidden = !n; $('.pl_bn').textContent = n;
		var vis = $$('.pl_sel', rowsEl); $('.pl_all').checked = vis.length > 0 && vis.every(function (c) { return c.checked; });
		$('.pl_bop[data-op="arh"]').hidden = st.arh === '1';
	}
	rowsEl.addEventListener('change', function (e) { var c = e.target.closest('.pl_sel'); if (!c) return; if (c.checked) sel[c.value] = 1; else delete sel[c.value]; bulkBar(); });
	$('.pl_all').addEventListener('change', function () { var on = this.checked; $$('.pl_sel', rowsEl).forEach(function (c) { if (c.closest('.pr_row').hidden) return; c.checked = on; if (on) sel[c.value] = 1; else delete sel[c.value]; }); bulkBar(); });
	$('.pl_bx').addEventListener('click', function () { sel = {}; $$('.pl_sel', rowsEl).forEach(function (c) { c.checked = false; }); bulkBar(); });

	var bp = $('.pl_bpop'), bop = 'cat';
	function bclose() { bp.classList.remove('pop_bl_act'); }
	$$('.pl_bclose', bp).forEach(function (x) { x.addEventListener('click', bclose); });
	function bvl() {
		var op = ($('.pb_op:checked') || {}).value;
		$('.pb_v_l').textContent = op === 'set' ? tw('New price, ₸', 'Жаңа баға, ₸') : op === 'pct' ? tw('Percent, %', 'Пайыз, %') : tw('Amount, ₸ (+ or −)', 'Сома, ₸ (+ не −)');
		$('.pb_hint').hidden = op !== 'pct';
	}
	$$('.pb_op').forEach(function (r) { r.addEventListener('change', bvl); });
	$('.pb_cat').addEventListener('change', function () { $('.pb_cat_new').hidden = this.value !== 'new'; if (this.value === 'new') $('.pb_cat_new').focus(); });
	$$('.pl_bop').forEach(function (b) {
		b.addEventListener('click', function () {
			var ids = Object.keys(sel); if (!ids.length) return;
			if (b.dataset.op === 'arh') {
				ask(tw('Send %d products to the archive? They will not be sold at the cash desk.', '%d тауарды архивке жібереміз бе? Олар кассада сатылмайды.').replace('%d', ids.length), function () { bulk({ op: 'arh' }); }, { ok: tw('To archive', 'Архивке'), danger: true });
				return;
			}
			bop = b.dataset.op;
			$('.pl_b_cat').hidden = bop !== 'cat'; $('.pl_b_price').hidden = bop !== 'price';
			$('.pl_bpop_h').textContent = bop === 'cat' ? tw('Change category', 'Санатты өзгерту') : tw('Change price', 'Бағаны өзгерту');
			$('.pl_bpop_n').textContent = tw('%d products selected', '%d тауар таңдалды').replace('%d', ids.length);
			$('.pb_err').hidden = true; $('.pb_v').value = ''; bvl();
			bp.classList.add('pop_bl_act');
			setTimeout(function () { (bop === 'cat' ? $('.pb_cat') : $('.pb_v')).focus(); }, 300);
		});
	});
	// Штрихкоды жоқтарға ішкі EAN-13: таңдалғандар не барлығы
	function genBc(all) {
		var ids = Object.keys(sel); if (!all && !ids.length) return;
		ask(all ? tw('Create internal EAN-13 (2…) for all on-sale products without a barcode?', 'Сатылымдағы штрихкоды жоқ барлық тауарға ішкі EAN-13 (2…) жасаймыз ба?') : tw('Create internal EAN-13 (2…) for those of %d products without a barcode?', '%d тауардың штрихкоды жоқтарына ішкі EAN-13 (2…) жасаймыз ба?').replace('%d', ids.length), function () {
			if (busy) return; busy = true;
			post('gen_bulk', all ? { all: 1 } : { ids: JSON.stringify(ids) }).then(function (r) {
				busy = false;
				if (!r.ok) { msg(r.msg, 'err'); return; }
				if (!all) sel = {};
				msg(r.n ? tw('Barcodes created: %d products', 'Штрихкод жасалды: %d тауар').replace('%d', r.n) : tw('All products have a barcode', 'Барлық тауарда штрихкод бар'), 'ok'); load(true);
			}).catch(function () { busy = false; msg(tw('net_err', 'Байланыс қатесі, қайта көріңіз'), 'err'); });
		}, { ok: tw('Create', 'Жасау') });
	}
	$('.pl_gen').addEventListener('click', function () { genBc(false); });
	// ценник / жапсырма: терезе (label_pop.js: өлшем, сан, көрініс, басу); ол жоқ болса бөлек бет
	$('.pl_lbl').addEventListener('click', function () { var ids = Object.keys(sel); if (!ids.length) return; if (window.lbPop) lbPop(ids); else location.href = '/products/labels.php?ids=' + ids.join(','); });
	$('.pl_gen_all').addEventListener('click', function () { genBc(true); });
	function bulk(d) {
		if (busy) return; busy = true;
		d.ids = JSON.stringify(Object.keys(sel));
		return post('bulk', d).then(function (r) {
			busy = false;
			if (!r.ok) { $('.pb_err').textContent = r.msg; $('.pb_err').hidden = false; msg(r.msg, 'err'); return; }
			bclose(); sel = {}; msg(tw('Saved: %d products changed', 'Сақталды: %d тауар өзгерді').replace('%d', r.n), 'ok'); load(true);
		}).catch(function () { busy = false; msg(tw('net_err', 'Байланыс қатесі, қайта көріңіз'), 'err'); });
	}
	$('.pb_go').addEventListener('click', function () {
		if (bop === 'cat') bulk({ op: 'cat', cat: $('.pb_cat').value, cat_new: $('.pb_cat_new').value });
		else bulk({ op: $('.pb_op:checked').value, field: $('.pb_field').value, v: $('.pb_v').value });
	});
	$('.pb_v').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('.pb_go').click(); } });

	// ---- архив ----
	rowsEl.addEventListener('click', function (e) {
		var a = e.target.closest('.pl_arh, .pl_unarh'); if (!a) return;
		var v = a.classList.contains('pl_arh') ? 1 : 0;
		var go = function () { post('arh', { id: a.dataset.id, v: v }).then(function (r) { if (!r.ok) { msg(r.msg, 'err'); return; } msg(v ? tw('Sent to archive', 'Архивке жіберілді') : tw('Restored from archive', 'Архивтен шығарылды'), 'ok'); load(true); }); };
		if (v) ask(tw('Send the product to the archive? It will not be sold at the cash desk; you can restore it later.', 'Тауарды архивке жібереміз бе? Ол кассада сатылмайды, кейін қайтаруға болады.'), go, { ok: tw('To archive', 'Архивке'), danger: true }); else go();
	});

	// ---- жылдам форма ----
	var pop = $('.pl_pop'), f = function (c) { return pop.querySelector(c); }, bcs = [], file = null;
	function close() { pop.classList.remove('pop_bl_act'); }
	$$('.pl_close', pop).forEach(function (x) { x.addEventListener('click', close); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { if (pop.classList.contains('pop_bl_act')) close(); if (bp.classList.contains('pop_bl_act')) bclose(); } });
	function err(t, fld) {
		f('.pf_err').textContent = t || ''; f('.pf_err').hidden = !t;
		$$('[data-f]', pop).forEach(function (x) { x.classList.toggle('pf_bad', !!fld && x.dataset.f === fld); });
		if (fld && f('[data-f="' + fld + '"]')) f('[data-f="' + fld + '"]').focus();
	}
	function bcDraw() {
		f('.pf_bcs').innerHTML = bcs.map(function (c, i) { return '<span class="bc_chip pf_chip"><b></b><button type="button" class="bc_x" data-i="' + i + '" title="' + tw('Remove', 'Алып тастау') + '"><i class="fal fa-times"></i></button></span>'; }).join('');
		$$('.pf_chip b', pop).forEach(function (b, i) { b.textContent = bcs[i]; });
	}
	function bcErr(t) { f('.pf_bc_err').textContent = t || ''; f('.pf_bc_err').hidden = !t; f('.pf_bc_in').classList.toggle('pf_bad', !!t); }
	function bcAdd(code) {
		code = (code || '').trim(); if (!code) return;
		if (!/^[\p{L}\p{N}._-]{1,64}$/u.test(code)) { bcErr(tw('Invalid barcode: letters and digits only, up to 64 characters', 'Штрихкод дұрыс емес: тек әріп пен сан, ең көбі 64 таңба')); return; }
		if (bcs.indexOf(code) > -1) { bcErr(tw('This barcode is already in the list', 'Бұл штрихкод тізімде бар')); f('.pf_bc_in').select(); return; }
		// компания ішінде бос па: тексеріп барып қосамыз
		fetch('/products/act.php?bc_chk&code=' + encodeURIComponent(code) + '&id=' + f('.pf_id').value, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
			if (!d.ok) { bcErr(d.msg); f('.pf_bc_in').select(); return; }
			bcs.push(code); bcDraw(); bcErr(''); f('.pf_bc_in').value = ''; f('.pf_bc_in').focus();
		}).catch(function () { bcErr(tw('net_err', 'Байланыс қатесі, қайта көріңіз')); });
	}
	f('.pf_bcs').addEventListener('click', function (e) { var x = e.target.closest('.bc_x'); if (!x) return; bcs.splice(+x.dataset.i, 1); bcDraw(); });
	f('.pf_bc_add').addEventListener('click', function () { bcAdd(f('.pf_bc_in').value); });
	f('.pf_bc_gen').addEventListener('click', function () {
		fetch('/products/act.php?gen', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) { if (d.ok) bcAdd(d.code); else bcErr(d.msg); });
	});
	// Enter форманы кездейсоқ сақтамайды: штрихкод өрісінде — штрихкод қосады, басқасында — келесі өріске өтеді. Ctrl+Enter — сақтау
	pop.addEventListener('keydown', function (e) {
		if (e.key !== 'Enter' || e.target.tagName === 'BUTTON') return;
		e.preventDefault();
		if (e.ctrlKey || e.metaKey) { f('.pf_save').click(); return; }
		if (e.target.classList.contains('pf_bc_in')) { bcAdd(e.target.value); return; }
		var all = $$('.pf input:not([type=hidden]):not([type=file]):not([hidden]), .pf select', pop).filter(function (x) { return x.offsetParent; }), i = all.indexOf(e.target);
		if (i > -1 && all[i + 1]) all[i + 1].focus();
	});
	f('.pf_cat').addEventListener('change', function () { f('.pf_cat_new').hidden = this.value !== 'new'; if (this.value === 'new') f('.pf_cat_new').focus(); });
	f('.pf_file').addEventListener('change', function () {
		file = this.files && this.files[0] || null;
		if (file && !/^image\/(jpeg|png|webp)$/.test(file.type)) { file = null; this.value = ''; msg(tw('Only JPG, PNG or WEBP images', 'Тек JPG, PNG немесе WEBP сурет'), 'err'); return; }
		if (file && file.size > 15 * 1024 * 1024) { file = null; this.value = ''; msg(tw('File is too big (up to 15 MB)', 'Файл тым үлкен (15 МБ дейін)'), 'err'); return; }
		imgShow(file ? URL.createObjectURL(file) : '');
	});
	function imgShow(u) { f('.pf_img_v').innerHTML = u ? '<img alt="">' : '<i class="fal fa-image"></i>'; if (u) f('.pf_img_v img').src = u; }
	function fill(p) {
		p = p || {};
		f('.pf_id').value = p.id || 0;
		f('.pf_name').value = p.name || '';
		var c = String(p.cat || 0); f('.pf_cat').value = f('.pf_cat option[value="' + c + '"]') ? c : '0';
		f('.pf_cat_new').value = ''; f('.pf_cat_new').hidden = true;
		$$('.pf_unit', pop).forEach(function (r) { r.checked = (p.unit || (p.kg ? 'kg' : 'pc')) === r.value; });
		f('.pf_cost').value = p.cost ? p.cost : ''; f('.pf_price').value = p.price ? p.price : '';
		if (f('.pf_opt')) f('.pf_opt').value = p.opt === '' || p.opt == null ? '' : p.opt;
		f('.pf_art').value = p.article || ''; f('.pf_min').value = p.min ? p.min : '';
		if (f('.pf_plu')) { f('.pf_plu').value = p.plu || ''; pluShow(); }
		bcs = (p.bcs || []).slice(); bcDraw(); bcErr(''); f('.pf_bc_in').value = '';
		file = null; f('.pf_file').value = ''; imgShow(p.img || '');
		f('.pl_pop_h').textContent = p.id ? tw('Edit product', 'Тауарды өзгерту') : tw('Add product', 'Тауар қосу');
		f('.pf_more_b').hidden = !!p.id;
		f('.pf_card').hidden = !p.id; f('.pf_card').href = '/products/item/?id=' + (p.id || 0);
		err('');
	}
	// PLU тек кг тауарға
	function pluShow() { var w = f('.pf_plu_w'); if (!w) return; w.hidden = (($('.pf_unit:checked', pop) || {}).value || 'pc') !== 'kg'; w.style.display = w.hidden ? 'none' : ''; }
	$$('.pf_unit', pop).forEach(function (r) { r.addEventListener('change', pluShow); });
	function open(p) {
		fill(p); pop.classList.add('pop_bl_act');
		setTimeout(function () { f('.pf_name').focus(); }, 300);
	}
	$('.pl_add').addEventListener('click', function () { open(st.cat && st.cat !== '0' ? { cat: st.cat } : null); });
	rowsEl.addEventListener('click', function (e) {
		var b = e.target.closest('.pl_edit'); if (!b) return;
		fetch('/products/act.php?one&id=' + b.dataset.id, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) { if (d.ok) open(d.p); else msg(d.msg, 'err'); });
	});
	function upImg(id) {
		if (!file) return Promise.resolve();
		var fd = new FormData(); fd.append('id', id); fd.append('file', file);
		return fetch('/products/item/photo.php?up', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); })
			.then(function (d) { if (!d.ok) msg(tw('Photo not saved', 'Фото сақталмады'), 'err'); }).catch(function () { msg(tw('Photo not saved', 'Фото сақталмады'), 'err'); });
	}
	$$('.pf_save', pop).forEach(function (sb) {
		sb.addEventListener('click', function () {
			if (busy) return;
			var pending = f('.pf_bc_in').value.trim();
			if (pending && bcs.indexOf(pending) < 0) { bcAdd(pending); err(tw('There was an unadded code in the barcode field: it was added to the list, check and save again', 'Штрихкод өрісінде қосылмаған код бар: тізімге қосылды, тексеріп, қайта сақтаңыз'), 'bc'); return; }
			if (!f('.pf_name').value.trim()) { err(tw('Enter name', 'Атауын жазыңыз'), 'name'); return; }
			var d = { id: f('.pf_id').value, name: f('.pf_name').value, cat: f('.pf_cat').value, cat_new: f('.pf_cat_new').value,
				unit: ($('.pf_unit:checked', pop) || {}).value || 'pc', cost: f('.pf_cost').value, price: f('.pf_price').value,
				article: f('.pf_art').value, min: f('.pf_min').value, bcs: JSON.stringify(bcs) };
			if (f('.pf_opt')) d.opt = f('.pf_opt').value;
			if (f('.pf_plu')) d.plu = f('.pf_plu').value;
			busy = true; sb.classList.add('wb_btn_wait');
			post('save', d).then(function (r) {
				if (!r.ok) { busy = false; sb.classList.remove('wb_btn_wait'); err(r.msg, r.f); return; }
				return upImg(r.id).then(function () {
					busy = false; sb.classList.remove('wb_btn_wait');
					msg(tw('Saved', 'Сақталды'), 'ok');
					// жаңа санат тізімдерге қосылады
					if (d.cat === 'new' && r.cat) $$('.pf_cat, .pb_cat, .pl_cat_f').forEach(function (s) {
						var o = document.createElement('option'); o.value = r.cat; o.textContent = d.cat_new.trim();
						s.insertBefore(o, s.querySelector('option[value="new"], option[value="0"]:last-child') || null);
						if (window.jQuery) jQuery(s).trigger('change.bsel'); // безендірілген тізім жаңарады
					});
					if (sb.dataset.more) { var c = f('.pf_cat').value === 'new' ? r.cat : f('.pf_cat').value, un = d.unit; fill({ cat: c, unit: un }); f('.pf_name').focus(); }
					else close();
					load(true);
				});
			}).catch(function () { busy = false; sb.classList.remove('wb_btn_wait'); err(tw('net_err', 'Байланыс қатесі, қайта көріңіз')); });
		});
	});
	if (f('.pf_plu')) f('.pf_plu').addEventListener('input', function () { this.value = this.value.replace(/\D/g, ''); });
	$$('.pf_cost, .pf_price, .pf_opt, .pf_min, .pb_v').forEach(function (i) { i.addEventListener('input', function () { this.value = this.value.replace(/[^\d.,\-−]/g, ''); }); });
})();
