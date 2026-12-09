var tw = function (k, d) { return (typeof window.w == 'function' && window.w(k, d)) || (window.bw && window.bw[k]) || d };
// Склад бөлімі (Berik Duken, 2026-12-08): құжат редакторы, ең аз қалдық, складтар. Тек vanilla JS.
(function () {
	'use strict';
	var page = document.querySelector('.stk_page');
	if (!page) return;
	var csrf = page.getAttribute('data-csrf');

	function api(act, data) {
		var fd = new FormData();
		fd.append('csrf', csrf);
		Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
		return fetch('/stock/get.php?' + act, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.catch(function () { return { ok: false, msg: tw("k:Байланыс жоқ, қайта көріңіз", 'Байланыс жоқ, қайта көріңіз') }; });
	}
	function get(act, q) {
		return fetch('/stock/get.php?' + act + '&' + new URLSearchParams(q), { credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.catch(function () { return { ok: false, list: [] }; });
	}
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	function num(v) { var n = parseFloat(String(v).replace(/\s/g, '').replace(',', '.')); return isFinite(n) ? n : 0; }
	function qty(v) { return String(Math.round(num(v) * 1000) / 1000); }
	function sum(v) { return Math.round(num(v)).toLocaleString('ru-RU').replace(/,/g, ' ') + ' ₸'; }
	function wait(btn, on) { if (btn) btn.classList.toggle('wb_btn_wait', on); }
	function say(t) { if (window.mess) mess(esc(t)); else alert(t); }
	function sure(q, yes) { if (window.ask) ask(q, yes); else if (confirm(q)) yes(); }

	// ---------- Ең аз қалдық (Қалдықтар беті) ----------
	page.addEventListener('change', function (e) {
		var el = e.target.closest('.stk_min');
		if (!el) return;
		api('min', { id: el.getAttribute('data-id'), v: el.value }).then(function (r) {
			el.classList.toggle('stk_saved', !!r.ok);
			if (!r.ok) say(r.msg || tw("k:Сақталмады", 'Сақталмады'));
			setTimeout(function () { el.classList.remove('stk_saved'); }, 1200);
		});
	});

	// ---------- Құжат ----------
	var doc = page.querySelector('.stk_doc');
	if (doc && doc.getAttribute('data-posted') === '0') initDoc(doc);
	if (doc && doc.getAttribute('data-posted') === '1') {
		var un = doc.querySelector('.stk_unpost');
		if (un) un.addEventListener('click', function () {
			sure(tw("k:Өткізуді болдырмау керек пе? Складтағы өзгерістер кері жазылады (журналда екеуі де қалады).", 'Өткізуді болдырмау керек пе? Складтағы өзгерістер кері жазылады (журналда екеуі де қалады).'), function () {
				wait(un, true);
				api('unpost', { id: doc.getAttribute('data-id') }).then(function (r) {
					if (r.ok) location.reload(); else { wait(un, false); say(r.msg); }
				});
			});
		});
	}

	function initDoc(doc) {
		var type = doc.getAttribute('data-type');
		var rows = doc.querySelector('.stk_rows');
		var search = doc.querySelector('.stk_search');
		var drop = doc.querySelector('.stk_drop');
		var whSel = doc.querySelector('.stk_f_wh');
		var supSel = doc.querySelector('.stk_f_sup');
		var supNew = doc.querySelector('.stk_f_sup_new');
		var isCount = type === 'count';
		var found = [];
		var timer = null;

		function renumber() {
			var list = rows.querySelectorAll('.stk_row'), total = 0;
			list.forEach(function (r, i) {
				r.querySelector('.stk_n').textContent = i + 1;
				var s = num(r.querySelector('.stk_q').value) * num(r.querySelector('.stk_p').value);
				r.querySelector('.stk_s').textContent = sum(s);
				total += s;
			});
			doc.querySelector('.stk_total').textContent = sum(total);
			doc.querySelector('.stk_empty').classList.toggle('dsp_n', list.length > 0);
		}
		// бағасы: приемка мен оприходование — соңғы сатып алу бағасы, басқасы — складтағы орташа баға
		function defPrice(p) { return (type === 'receive' || type === 'oprih') ? (p.cost_price || p.cost) : (p.cost || p.cost_price); }
		function addRow(p, q) {
			var ex = rows.querySelector('.stk_row[data-pid="' + p.id + '"]');
			if (ex) { var qi = ex.querySelector('.stk_q'); if (!isCount) qi.value = qty(num(qi.value) + 1); qi.focus(); qi.select(); renumber(); return; }
			var r = document.createElement('div');
			r.className = 'wb_tr stk_row';
			r.setAttribute('data-pid', p.id);
			r.innerHTML =
				'<div class="wb_td wb_td_n stk_n"></div>' +
				'<div class="wb_td wb_td_name"><div class="wb_name">' + esc(p.name) + '</div><div class="wb_small">' + esc(p.unit) + '</div></div>' +
				'<div class="wb_td" data-h="' + (isCount ? tw("k:Есептік", 'Есептік') : tw("k:Қалдық", 'Қалдық')) + '">' + qty(p.qty) + '</div>' +
				tw("k:<div class=\"wb_td\" data-h=\"Саны\"><input class=\"wb_inp stk_q\" type=\"number\" min=\"0\" step=\"any\" aria-label=\"Саны\"></div>", '<div class="wb_td" data-h="Саны"><input class="wb_inp stk_q" type="number" min="0" step="any" aria-label="Саны"></div>') +
				tw("k:<div class=\"wb_td\" data-h=\"Бағасы\"><input class=\"wb_inp stk_p\" type=\"number\" min=\"0\" step=\"any\" aria-label=\"Бағасы\"></div>", '<div class="wb_td" data-h="Бағасы"><input class="wb_inp stk_p" type="number" min="0" step="any" aria-label="Бағасы"></div>') +
				tw("k:<div class=\"wb_td stk_s\" data-h=\"Сомасы\"></div>", '<div class="wb_td stk_s" data-h="Сомасы"></div>') +
				tw("k:<div class=\"wb_td wb_td_x\"><div class=\"wb_x stk_del\" title=\"Өшіру\"><i class=\"fal fa-times\"></i></div></div>", '<div class="wb_td wb_td_x"><div class="wb_x stk_del" title="Өшіру"><i class="fal fa-times"></i></div></div>');
			r.querySelector('.stk_q').value = q != null ? qty(q) : (isCount ? qty(p.qty) : 1);
			r.querySelector('.stk_p').value = Math.round(defPrice(p) * 100) / 100 || '';
			rows.appendChild(r);
			renumber();
			return r;
		}

		// іздеу
		function showDrop(list) {
			found = list;
			if (!list.length) { drop.innerHTML = tw("k:<div class=\"stk_drop_e\">Табылмады</div>", '<div class="stk_drop_e">Табылмады</div>'); drop.classList.remove('dsp_n'); return; }
			drop.innerHTML = list.map(function (p, i) {
				return '<div class="stk_drop_i' + (i === 0 ? ' stk_drop_act' : '') + '" data-i="' + i + '"><b>' + esc(p.name) + '</b><span>' + qty(p.qty) + ' ' + esc(p.unit) + ' · ' + sum(p.price) + '</span></div>';
			}).join('');
			drop.classList.remove('dsp_n');
		}
		function pick(i) {
			var p = found[i]; if (!p) return;
			var r = addRow(p);
			search.value = ''; drop.classList.add('dsp_n'); found = [];
			if (r) { var qi = r.querySelector('.stk_q'); qi.focus(); qi.select(); }
		}
		search.addEventListener('input', function () {
			clearTimeout(timer);
			var q = search.value.trim();
			if (q.length < 2) { drop.classList.add('dsp_n'); return; }
			timer = setTimeout(function () {
				get('search', { q: q, wh: whSel.value }).then(function (r) { if (search.value.trim() === q) showDrop(r.list || []); });
			}, 200);
		});
		// сканер: код + Enter → дәл штрихкод бойынша тауарды бірден қосады; табылмаса — әдеттегі іздеу
		function scanEnter() {
			var code = search.value.trim();
			if (!/^[\p{L}\p{N}._-]{4,64}$/u.test(code)) return false;
			get('scan', { code: code, wh: whSel.value }).then(function (r) {
				var p = (r.list || [])[0];
				if (p) { found = [p]; pick(0); return; }
				var a = drop.querySelector('.stk_drop_act'); if (a) pick(+a.getAttribute('data-i'));
				else if (/^\d{8,}$/.test(code)) { drop.innerHTML = tw("k:<div class=\"stk_drop_e\">Штрихкод табылмады: ", '<div class="stk_drop_e">Штрихкод табылмады: ') + esc(code) + '</div>'; drop.classList.remove('dsp_n'); }
			});
			return true;
		}
		search.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && search.value.trim() !== '') { e.preventDefault(); if (scanEnter()) return; }
			var items = drop.querySelectorAll('.stk_drop_i'); if (!items.length) return;
			var a = drop.querySelector('.stk_drop_act'), i = a ? +a.getAttribute('data-i') : 0;
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				e.preventDefault();
				i = Math.max(0, Math.min(items.length - 1, i + (e.key === 'ArrowDown' ? 1 : -1)));
				items.forEach(function (x) { x.classList.remove('stk_drop_act'); });
				items[i].classList.add('stk_drop_act');
			} else if (e.key === 'Enter') { e.preventDefault(); pick(i); }
			else if (e.key === 'Escape') drop.classList.add('dsp_n');
		});
		drop.addEventListener('mousedown', function (e) { var it = e.target.closest('.stk_drop_i'); if (it) { e.preventDefault(); pick(+it.getAttribute('data-i')); } });
		search.addEventListener('blur', function () { setTimeout(function () { drop.classList.add('dsp_n'); }, 150); });

		// түгендеу: барлық тауар (санағаны = есептік, адам айырмасын түзейді)
		var all = doc.querySelector('.stk_all');
		if (all) all.addEventListener('click', function () {
			wait(all, true);
			get('all', { wh: whSel.value }).then(function (r) {
				wait(all, false);
				(r.list || []).forEach(function (p) { if (!rows.querySelector('.stk_row[data-pid="' + p.id + '"]')) addRow(p); });
			});
		});

		rows.addEventListener('input', function (e) { if (e.target.matches('.stk_q, .stk_p')) renumber(); });
		rows.addEventListener('click', function (e) { var x = e.target.closest('.stk_del'); if (x) { x.closest('.stk_row').remove(); renumber(); } });
		if (supSel) supSel.addEventListener('change', function () { supNew.classList.toggle('dsp_n', supSel.value !== 'new'); if (supSel.value === 'new') supNew.focus(); });

		function val(sel) { var el = doc.querySelector(sel); return el ? el.value : ''; }
		doc.querySelectorAll('.stk_save').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var post = btn.getAttribute('data-post') === '1';
				var items = [];
				rows.querySelectorAll('.stk_row').forEach(function (r) {
					items.push({ pid: r.getAttribute('data-pid'), qty: r.querySelector('.stk_q').value, price: r.querySelector('.stk_p').value });
				});
				if (!items.length) { say(tw("k:Тауар қосыңыз", 'Тауар қосыңыз')); search.focus(); return; }
				var go = function () {
				wait(btn, true);
				api('save', {
					id: doc.getAttribute('data-id'), type: type, wh: whSel.value, wh2: val('.stk_f_wh2'),
					supplier: val('.stk_f_sup'), supplier_new: val('.stk_f_sup_new'), doc_no: val('.stk_f_docno'),
					date: val('.stk_f_date'), reason: val('.stk_f_reason'), comment: val('.stk_f_comment'),
					items: JSON.stringify(items), post: post ? 1 : 0
				}).then(function (r) {
					wait(btn, false);
					if (r.id) doc.setAttribute('data-id', r.id);
					if (!r.ok) { say(r.msg || tw("k:Сақталмады", 'Сақталмады')); if (r.id && String(location.search).indexOf('id=') < 0) history.replaceState(null, '', '/stock/doc.php?id=' + r.id); return; }
					location.href = '/stock/doc.php?id=' + r.id;
				});
				};
				if (post) sure(isCount ? tw("k:Түгендеуді өткізу керек пе? Айырмасы складқа жазылады.", 'Түгендеуді өткізу керек пе? Айырмасы складқа жазылады.') : tw("k:Құжатты өткізу керек пе? Склад қалдығы өзгереді.", 'Құжатты өткізу керек пе? Склад қалдығы өзгереді.'), go); else go();
			});
		});
		var rm = doc.querySelector('.stk_remove');
		if (rm) rm.addEventListener('click', function () {
			sure(tw("k:Жобаны өшіру керек пе?", 'Жобаны өшіру керек пе?'), function () {
				wait(rm, true);
				api('remove', { id: doc.getAttribute('data-id') }).then(function (r) { if (r.ok) location.href = r.url; else { wait(rm, false); say(r.msg); } });
			});
		});
		renumber();
	}

	// ---------- Складтар ----------
	var form = page.querySelector('.stk_wh_form');
	if (form) {
		var nm = form.querySelector('.stk_wh_name'), br = form.querySelector('.stk_wh_br'), df = form.querySelector('.stk_wh_def');
		var cancel = form.querySelector('.stk_wh_cancel');
		function reset() { form.setAttribute('data-id', 0); form.querySelector('.stk_wh_form_h').textContent = tw("k:Жаңа склад", 'Жаңа склад'); nm.value = ''; br.value = 0; df.value = 0; cancel.classList.add('dsp_n'); }
		cancel.addEventListener('click', reset);
		page.addEventListener('click', function (e) {
			var ed = e.target.closest('.stk_wh_edit'), ar = e.target.closest('.stk_wh_arch');
			if (ed) {
				var tr = ed.closest('.wb_tr');
				form.setAttribute('data-id', tr.getAttribute('data-id'));
				form.querySelector('.stk_wh_form_h').textContent = tw("k:Складты өзгерту", 'Складты өзгерту');
				nm.value = tr.getAttribute('data-name'); br.value = tr.getAttribute('data-br'); df.value = tr.getAttribute('data-def');
				cancel.classList.remove('dsp_n'); nm.focus(); window.scrollTo({ top: 0, behavior: 'smooth' });
			}
			if (ar) {
				api('wh_arch', { id: ar.closest('.wb_tr').getAttribute('data-id'), v: ar.getAttribute('data-v') }).then(function (r) { if (r.ok) location.reload(); else say(r.msg); });
			}
		});
		form.querySelector('.stk_wh_save').addEventListener('click', function () {
			var b = this; wait(b, true);
			api('wh_save', { id: form.getAttribute('data-id'), name: nm.value, br: br.value, def: df.value }).then(function (r) {
				wait(b, false); if (r.ok) location.reload(); else say(r.msg);
			});
		});
	}

	// ---------- Жеткізушілер ----------
	var sf = page.querySelector('.stk_sup_form');
	if (sf) {
		var sn = sf.querySelector('.stk_sup_name'), sp = sf.querySelector('.stk_sup_phone'), so = sf.querySelector('.stk_sup_note');
		function sfOpen(id, n, p, o) {
			sf.setAttribute('data-id', id); sf.querySelector('.stk_sup_form_h').textContent = id ? tw("k:Жеткізушіні өзгерту", 'Жеткізушіні өзгерту') : tw("k:Жаңа жеткізуші", 'Жаңа жеткізуші');
			sn.value = n; sp.value = p; so.value = o; sf.classList.remove('dsp_n'); sn.focus();
		}
		page.addEventListener('click', function (e) {
			var ed = e.target.closest('.stk_sup_edit'), ar = e.target.closest('.stk_sup_arch');
			if (e.target.closest('.stk_sup_new')) sfOpen(0, '', '', '');
			if (e.target.closest('.stk_sup_cancel')) sf.classList.add('dsp_n');
			if (ed) { var tr = ed.closest('.wb_tr'); sfOpen(tr.getAttribute('data-id'), tr.getAttribute('data-name'), tr.getAttribute('data-phone'), tr.getAttribute('data-note')); window.scrollTo({ top: 0, behavior: 'smooth' }); }
			if (ar) api('supplier_arch', { id: ar.closest('.wb_tr').getAttribute('data-id'), v: ar.getAttribute('data-v') }).then(function (r) { if (r.ok) location.reload(); else say(r.msg); });
		});
		sf.querySelector('.stk_sup_save').addEventListener('click', function () {
			var b = this; wait(b, true);
			api('supplier_save', { id: sf.getAttribute('data-id'), name: sn.value, phone: sp.value, note: so.value }).then(function (r) {
				wait(b, false); if (r.ok) location.reload(); else say(r.msg);
			});
		});
	}
})();
