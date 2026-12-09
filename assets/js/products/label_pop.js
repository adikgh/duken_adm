// «Жапсырма басу» терезесі (2026-12-09): тауар карточкасынан, тауар жолынан не белгіленген тауарлардан ашылады.
// Сол жақта өлшем, сан, өрістер; оң жақта алдын ала көрініс (iframe: /products/labels.php?bare=1). Басу — iframe.contentWindow.print().
// Қолдану: lbPop([id, ...]) не кез келген элементке data-lbpop="12" (не "12,15").
(function () {
	'use strict';
	var tw = function (k, d) { return (window.bw && window.bw[k]) || d };
	var SIZES = ['58x40', '58x30', '43x25', '40x30', '30x20'];
	var FLD = [['shop', tw('lb:Shop name', 'Дүкен атауы')], ['art', tw('lb:Article', 'Артикул')], ['date', tw('lb:Date', 'Күні')], ['bc', tw('lb:Barcode', 'Штрихкод')], ['old', tw('lb:Old price', 'Ескі баға')], ['opt', tw('lb:Opt price', 'Көтерме бағасы')]];
	var dlg, st, tm;

	function css() {
		if (document.getElementById('lbp_css')) return;
		var s = document.createElement('style'); s.id = 'lbp_css';
		s.textContent = '.lbp{position:fixed;inset:0;margin:auto;height:fit-content;width:min(860px,calc(100vw - 24px));max-height:calc(100vh - 24px);padding:0;border:0;border-radius:18px;background:#fff;color:#1c1f1d;box-shadow:0 24px 60px rgba(0,0,0,.22);overflow:hidden}'
			+ '.lbp[open]{display:flex;flex-direction:column}.lbp::backdrop{background:rgba(20,24,22,.45)}'
			+ '.lbp_h{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px;border-bottom:1px solid #e6e8e4}'
			+ '.lbp_h b{font-size:18px;font-weight:700}'
			+ '.lbp_x{width:40px;height:40px;border:0;border-radius:10px;background:#f1f3f0;color:#545a56;font-size:18px;cursor:pointer}'
			+ '.lbp_b{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:20px;padding:18px 20px;overflow:auto}'
			+ '.lbp_pi{margin-bottom:14px}.lbp_pi b{display:block;font-size:16px;font-weight:700;line-height:1.3}.lbp_pi span{font-size:13px;color:#6b716d;font-variant-numeric:tabular-nums}'
			+ '.lbp_t{font-size:13px;color:#6b716d;margin:0 0 6px}'
			+ '.lbp_seg{display:inline-flex;flex-wrap:wrap;border:1px solid #e6e8e4;border-radius:10px;overflow:hidden;margin-bottom:14px}'
			+ '.lbp_seg button{min-height:44px;padding:0 13px;border:0;background:#fff;color:#545a56;font:inherit;font-weight:600;cursor:pointer}'
			+ '.lbp_seg button+button{border-left:1px solid #e6e8e4}.lbp_seg button.on{background:#e7f5ee;color:#08794b}'
			+ '.lbp_q{display:inline-flex;align-items:center;border:1px solid #d6dbd8;border-radius:10px;overflow:hidden;margin-bottom:14px}'
			+ '.lbp_q button{width:44px;height:44px;border:0;background:#f6f7f5;font-size:20px;color:#1c1f1d;cursor:pointer}'
			+ '.lbp_q input{width:72px;height:44px;border:0;text-align:center;font:inherit;font-weight:700;font-size:17px;background:#fff;-moz-appearance:textfield}'
			+ '.lbp_q input::-webkit-outer-spin-button,.lbp_q input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}'
			+ '.lbp_ch{display:flex;flex-wrap:wrap;gap:8px}'
			+ '.lbp_c{display:inline-flex;align-items:center;gap:6px;min-height:40px;padding:0 13px;border:1px solid #e6e8e4;border-radius:999px;background:#fff;color:#545a56;font:inherit;font-size:14px;font-weight:600;cursor:pointer}'
			+ '.lbp_c[aria-pressed=true]{background:#e7f5ee;border-color:#bfe5d2;color:#08794b}.lbp_c[aria-pressed=true]::before{content:"✓";font-weight:800}'
			+ '.lbp_n{font-size:13px;color:#8a5a00;margin-top:12px;line-height:1.4}'
			+ '.lbp_r{display:flex;flex-direction:column;min-width:0}'
			+ '.lbp_f{width:100%;height:300px;border:0;border-radius:12px;background:#f1f3f0}'
			+ '.lbp_tot{font-size:13px;color:#6b716d;margin-top:8px;text-align:center}'
			+ '.lbp_ft{display:flex;align-items:center;gap:10px;padding:14px 20px;border-top:1px solid #e6e8e4}'
			+ '.lbp_full{margin-right:auto;color:#0c8f59;font-size:14px;font-weight:600;text-decoration:none}'
			+ '.lbp_btn{display:inline-flex;align-items:center;gap:8px;min-height:46px;padding:0 18px;border:1px solid #d6dbd8;border-radius:12px;background:#fff;color:#1c1f1d;font:inherit;font-weight:600;cursor:pointer}'
			+ '.lbp_go{background:#0c8f59;border-color:#0c8f59;color:#fff}.lbp_go:hover{background:#0a7c4d}.lbp_go:disabled{opacity:.45;pointer-events:none}'
			+ '.lbp button:focus-visible,.lbp input:focus-visible,.lbp a:focus-visible{outline:2px solid #0ea768;outline-offset:1px}'
			+ '@media (max-width:760px){.lbp_b{grid-template-columns:minmax(0,1fr)}.lbp_r{order:-1}.lbp_f{height:220px}.lbp_ft{flex-wrap:wrap}.lbp_full{width:100%}.lbp_btn{flex:1;justify-content:center}}';
		document.head.appendChild(s);
	}

	function build() {
		css();
		dlg = document.createElement('dialog'); dlg.className = 'lbp'; dlg.setAttribute('aria-labelledby', 'lbp_ttl');
		dlg.innerHTML = '<div class="lbp_h"><b id="lbp_ttl">' + tw('Print labels', 'Жапсырма басу') + '</b><button type="button" class="lbp_x" aria-label="' + tw('Close', 'Жабу') + '">✕</button></div>'
			+ '<div class="lbp_b"><div class="lbp_l">'
			+ '<div class="lbp_pi"><b></b><span></span></div>'
			+ '<div class="lbp_t">' + tw('Size, mm', 'Өлшемі, мм') + '</div><div class="lbp_seg" role="group" aria-label="' + tw('Label size', 'Жапсырма өлшемі') + '">'
			+ SIZES.map(function (k) { return '<button type="button" data-t="' + k + '">' + k.replace('x', '×') + '</button>'; }).join('') + '</div>'
			+ '<div class="lbp_t lbp_qt">' + tw('Quantity', 'Саны') + '</div><div class="lbp_q"><button type="button" data-d="-1" aria-label="' + tw('lb:Less', 'Азайту') + '">−</button><input type="number" min="1" max="500" value="1" inputmode="numeric" aria-label="' + tw('Quantity', 'Саны') + '"><button type="button" data-d="1" aria-label="' + tw('lb:More', 'Көбейту') + '">+</button></div>'
			+ '<div class="lbp_t">' + tw('lb:Shown', 'Жапсырмада көрінеді') + '</div><div class="lbp_ch">'
			+ FLD.map(function (f) { return '<button type="button" class="lbp_c" data-f="' + f[0] + '" aria-pressed="false">' + f[1] + '</button>'; }).join('') + '</div>'
			+ '<div class="lbp_n" hidden></div>'
			+ '</div><div class="lbp_r"><iframe class="lbp_f" title="' + tw('Preview', 'Алдын ала көрініс') + '"></iframe><div class="lbp_tot"></div></div></div>'
			+ '<div class="lbp_ft"><a class="lbp_full" href="#">' + tw('Open full page', 'Толық бетте ашу') + '</a><button type="button" class="lbp_btn lbp_no">' + tw('Close', 'Жабу') + '</button><button type="button" class="lbp_btn lbp_go" disabled>' + tw('lb:Print', 'Басып шығару') + '</button></div>';
		document.body.appendChild(dlg);
		var q = dlg.querySelector('.lbp_q input'), fr = dlg.querySelector('.lbp_f');
		dlg.addEventListener('click', function (e) {
			var b = e.target.closest('button'); if (e.target === dlg) { dlg.close(); return; } if (!b) return;
			if (b.classList.contains('lbp_x') || b.classList.contains('lbp_no')) dlg.close();
			else if (b.dataset.t) { st.t = b.dataset.t; load(); }
			else if (b.dataset.d) { q.value = Math.max(1, Math.min(500, (parseInt(q.value, 10) || 1) + +b.dataset.d)); st.n = +q.value; load(); }
			else if (b.dataset.f && st.f) { st.f[b.dataset.f] = st.f[b.dataset.f] ? 0 : 1; load(); }
			else if (b.classList.contains('lbp_go')) { try { fr.contentWindow.focus(); fr.contentWindow.print(); } catch (x) { window.open(url(false), '_blank'); } }
		});
		q.addEventListener('input', function () { var v = parseInt(q.value, 10); if (v >= 1) { st.n = Math.min(500, v); clearTimeout(tm); tm = setTimeout(load, 350); } });
		q.addEventListener('change', function () { q.value = st.n; });
		fr.addEventListener('load', function () {
			var L; try { L = fr.contentWindow.LB; } catch (x) {} if (!L) return;
			if (L.o.t === 'a4') { st.t = '58x40'; load(); return; } // толық беттен қалған A4 таңдауы: терезеде тек термо өлшемдер
			st.t = L.o.t;
			st.f = {}; FLD.forEach(function (f) { st.f[f[0]] = L.o[f[0]] ? 1 : 0; });
			dlg.querySelectorAll('.lbp_seg button').forEach(function (b) { b.classList.toggle('on', b.dataset.t === st.t); });
			dlg.querySelectorAll('.lbp_c').forEach(function (b) { b.setAttribute('aria-pressed', st.f[b.dataset.f] ? 'true' : 'false'); if (b.dataset.f === 'opt') b.hidden = !L.opt; });
			var pi = dlg.querySelector('.lbp_pi');
			if (L.items === 1 && L.first) { pi.firstChild.textContent = L.first.name; pi.lastChild.textContent = L.first.price + (L.first.code ? ' · ' + L.first.code : ' · ' + tw('lb:no barcode', 'штрихкод жоқ')); }
			else { pi.firstChild.textContent = tw('%d products selected', '%d тауар таңдалды').replace('%d', L.items); pi.lastChild.textContent = tw('Each product gets this number of labels', 'Әр тауарға осы сан бойынша жапсырма шығады'); }
			var n = dlg.querySelector('.lbp_n');
			n.hidden = !(L.no_code && st.f.bc);
			n.textContent = L.items === 1 ? tw('This product has no barcode: the label is printed without bars. You can create a barcode in the product card.', 'Бұл тауарда штрихкод жоқ: жапсырмада сызықсыз шығады. Штрихкодты тауар карточкасында жасауға болады.') : tw('%d products have no barcode: the label is printed without bars.', '%d тауарда штрихкод жоқ: жапсырмада сызықсыз шығады.').replace('%d', L.no_code);
			dlg.querySelector('.lbp_tot').textContent = L.total + ' ' + tw('lb:labels', 'жапсырма') + ' · ' + L.w + '×' + L.h + ' ' + tw('mm', 'мм');
			dlg.querySelector('.lbp_go').disabled = !L.ok;
		});
	}

	// bare = iframe-ге (тек жапсырмалар), әйтпесе толық бет
	function url(bare) {
		var p = new URLSearchParams(); if (bare) p.set('bare', '1');
		p.set('ids', st.ids.join(','));
		st.ids.forEach(function (id) { p.set('n[' + id + ']', st.n); });
		if (st.t) p.set('t', st.t);
		if (st.f) { p.set('set', '1'); FLD.forEach(function (f) { if (st.f[f[0]]) p.set('f_' + f[0], '1'); }); }
		return '/products/labels.php?' + p.toString();
	}
	function load() {
		dlg.querySelector('.lbp_go').disabled = true;
		dlg.querySelector('.lbp_f').src = url(true);
		dlg.querySelector('.lbp_full').href = url(false);
		dlg.querySelectorAll('.lbp_seg button').forEach(function (b) { b.classList.toggle('on', b.dataset.t === st.t); });
		dlg.querySelectorAll('.lbp_c').forEach(function (b) { if (st.f) b.setAttribute('aria-pressed', st.f[b.dataset.f] ? 'true' : 'false'); });
	}

	window.lbPop = function (ids) {
		ids = (ids || []).map(function (x) { return parseInt(x, 10); }).filter(function (x) { return x > 0; }).slice(0, 500);
		if (!ids.length) return;
		if (!dlg) build();
		if (typeof dlg.showModal !== 'function') { location.href = '/products/labels.php?ids=' + ids.join(','); return; }
		st = { ids: ids, n: 1, t: '', f: null };
		dlg.querySelector('.lbp_q input').value = 1;
		dlg.querySelector('.lbp_qt').textContent = ids.length > 1 ? tw('Quantity of each product', 'Әр тауардан саны') : tw('Quantity', 'Саны');
		load();
		if (!dlg.open) dlg.showModal();
	};
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-lbpop]'); if (!b) return;
		e.preventDefault(); window.lbPop(String(b.dataset.lbpop).split(','));
	});
})();
