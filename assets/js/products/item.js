// start jquery
var tw = function (k, d) { return (window.bw && window.bw[k]) || d };
$(document).ready(function() {



	// upd product
	$(document).on('click', '.pr_upd_pop', function(){
		$('.pr_upd_block').addClass('pop_bl_act');
		$('#html').addClass('ovr_h');
		btn = $(this)
		$.ajax({
			url: "/products/item/upd_item.php?upd",
			type: "POST",
			dataType: "html",
			data: ({ id: btn.attr('data-id'), }),
			success: function(data){
				$('.pr_upd_block .pop_bl_cl').html(data);
			},
			beforeSend: function(){ },
			error: function(data){ }
		})
	})
	$(document).on('click', '.pr_upd_back', function(){
		$('.pr_upd_block').removeClass('pop_bl_act');
		$('#html').removeClass('ovr_h');
		$('.pr_upd_block .pop_bl_cl').html('');
	})
	$('html').on('click', '.pr_upd', function() {
		if ($('.pr_upd_name').val().length >= $('.pr_upd_name').data('length')) {
			if ($('.pr_upd_name').val().length >= $('.pr_upd_name').data('length')) mess('Введите свой данный')
		} else {
			$.ajax({
				url: "/products/item/get.php?pr_upd",
				type: "POST",
				dataType: "html",
				data: ({
					id: $('.pr_upd').data('id'),
					name: $('.pr_upd_name').attr('data-val'), catalog: $('.pr_upd_catalog').attr('data-val'),
					brand: $('.pr_upd_brand').attr('data-val'), country: $('.pr_upd_country').attr('data-val'),
					collection: $('.pr_upd_collection').attr('data-val'), style: $('.pr_upd_style').attr('data-val'), 
				}),
				success: function(data){
					if (data == 'yes') {
						mess('Успешно')
						$('.pop_bl').removeClass('pop_bl_act'); $('#html').removeClass('ovr_h'); ajxReload('.it_page');
					} else mess('Ошибка!'); console.log(data);
				},
				beforeSend: function(){ mess('Отправка..') },
				error: function(data){ }
			})
		}
	})


	// delete
	$('html').on('click', '.pr_delete', function() {
		btn = $(this)
		ask(tw('Send the product to the archive?<br>It is not deleted completely.', 'Тауарды архивке жіберейік пе?<br>Ол толық өшпейді.'), function(){ $.ajax({
			url: "/products/get.php?product_delete",
			type: "POST",
			dataType: "html",
			data: ({ id: btn.attr('data-id'), }),
			success: function(data){
				if (data == 'yes') {
					mess(tw('Sent to archive', 'Архивке жіберілді'))
					setTimeout(function() { location.href = '/products/'; }, 500);
				} else { mess(tw('Error', 'Қате шықты')); console.log(data); }
			},
			beforeSend: function(){ },
			error: function(data){ }
		}) }, { ok: tw('To archive', 'Архивке') })
	})





	
	// add product
	$(document).on('click', '.pitem_add_pop', function(){
		$('.pitem_add_block').addClass('pop_bl_act');
		$('#html').addClass('ovr_h');
	})
	$(document).on('click', '.pitem_add_back', function(){
		$('.pitem_add_block').removeClass('pop_bl_act');
		$('#html').removeClass('ovr_h');
	})
	$(document).on('click', '.pitem_img_add', function(){ $(this).siblings('.pitem_img').click() })
	// pitem_btn_delete
	$(document).on('click', '.pitem_btn_delete', function() {
		btn = $(this)
		$.ajax({
			url: "/products/item/get.php?pitem_delete",
			type: "POST",
			dataType: "html",
			data: ({ id: btn.attr('data-id'), }),
			success: function(data){
				if (data == 'yes') {
					mess('Успешно')
					$('.pop_bl').removeClass('pop_bl_act'); $('#html').removeClass('ovr_h'); ajxReload('.it_page');
				} else mess('Ошибка!'); console.log(data);
			},
			beforeSend: function(){ mess('Отправка..') },
			error: function(data){ }
		})
	})

	// upd item
	$(document).on('click', '.pitem_upd_pop', function(){
		$('.pitem_upd_block').addClass('pop_bl_act');
		$('#html').addClass('ovr_h');
		btn = $(this)
		$.ajax({
			url: "/products/item/view/upd_view.php?pitem_d",
			type: "POST",
			dataType: "html",
			data: ({ id: btn.attr('data-id'), }),
			success: function(data){ 
				$('.pitem_upd_block .pop_bl_cl').html(data);
				$('.fr_number').mask('# ##0', {reverse: true});
				$('.fr_price').mask('# ##0 ₸', {reverse: true});
			},
			beforeSend: function(){ },
			error: function(data){ }
		})
	})
	$(document).on('click', '.pitem_upd_back', function(){
		$('.pitem_upd_block').removeClass('pop_bl_act');
		$('#html').removeClass('ovr_h');
		$('.pitem_upd_block .pop_bl_cl').html('');
	})

	$('html').on('click', '.pitem_img_upd_btn', function(){ $(this).siblings('.pitem_img_upd').click() })
	$('html').on('click', '.pitem_img_upd_btn2', function(){ $(this).siblings('.pitem_img_upd2').click() })

	$('html').on('click', '.pitem_upd', function() {
		if ($('.pitem_article_upd').val().length >= $('.pitem_article_upd').data('length') || $('.pitem_price_upd').val().length >= $('.pitem_price_upd').data('length')) {
			if ($('.pitem_article_upd').val().length >= $('.pitem_article_upd').data('length')) mess('Введите свой данный')
			if ($('.pitem_price_upd').val().length >= $('.pitem_price_upd').data('length')) mess('Введите свой данный')
		} else {
			$.ajax({
				url: "/products/item/get.php?pitem_upd",
				type: "POST",
				dataType: "html",
				data: ({
					article: $('.pitem_article_upd').attr('data-val'), barcode: $('.pitem_barcode_upd').attr('data-val'),
					quantity: $('.pitem_quantity_upd').attr('data-val'), price: $('.pitem_price_upd').attr('data-val'),
					purchase_price: $('.pitem_purchase_price_upd').attr('data-val'), discount_price: $('.pitem_discount_price_upd').attr('data-val'),
					color: $('.pitem_color_upd').attr('data-val'), size: $('.pitem_size_upd').attr('data-val'),
					img: $('.pitem_img_upd').attr('data-val'), img2: $('.pitem_img_upd2').attr('data-val'),
					id: $('.pitem_upd').data('id'),
				}),
				success: function(data){
					if (data == 'yes') {
						mess('Успешно')
						$('.pop_bl').removeClass('pop_bl_act'); $('#html').removeClass('ovr_h'); ajxReload('.it_page');
					} else mess('Ошибка!'); console.log(data);
				},
				beforeSend: function(){ mess('Отправка..') },
				error: function(data){ }
			})
		}
	})



	// item price update
	$('html').on('input', '.item_upd_pr', function () {
		btn = $(this)
		if (btn.attr('data-sel') != 1) mess('Введите свой данный')
		else {
			$.ajax({
				url: "/products/item/view/get.php?item_price_upd",
				type: "POST",
				dataType: "html",
				data: ({ 
					id: btn.data('id'),
					price: btn.attr('data-val'),
				}),
				success: function(data){
					console.log(data);
					console.log(btn.attr('data-val'));
				},
				beforeSend: function(){ },
				error: function(data){ }
			})
		}
	})







	// view quantity update
	$('html').on('click', '.pitem_updq_pop', function() {
		$('.pitem_updq_block').addClass('pop_bl_act');
		$('#html').addClass('ovr_h');
		btn = $(this)
		$.ajax({
			url: "/products/item/view/upd_qs.php?pitem_d",
			type: "POST",
			dataType: "html",
			data: ({ id: btn.attr('data-id'), }),
			success: function(data){ 
				$('.pitem_updq_block .pop_bl_cl').html(data);
				$('.fr_number').mask('# ##0', {reverse: true});
				$('.fr_number2').mask('#0', {reverse: true});
			},
			beforeSend: function(){ },
			error: function(data){ }
		})
	})
	$('html').on('click', '.pitem_updq_back', function() {
		$('.pitem_updq_block').removeClass('pop_bl_act');
		$('#html').removeClass('ovr_h');
		$('.pitem_updq_block .pop_bl_cl').html('');
		if ($('.pitem_updq_block').attr('data-load') == 1) { $('.pitem_updq_block').attr('data-load', 0); ajxReload('.it_page') }	
	})


	// 
	$('html').on('input', '.view_updq_qn', function () {
		btn = $(this)
		if (btn.attr('data-sel') != 1) mess('Введите свой данный')
		else {
			$.ajax({
				url: "/products/item/get.php?pitem_qn",
				type: "POST",
				dataType: "html",
				data: ({ 
					quantity: btn.attr('data-val'),
					id: btn.data('id'),
				}),
				beforeSend: function(){ },
				error: function(data){ },
				success: function(data){
					$('.pitem_updq_block').attr('data-load', 1)
					console.log(data);
					console.log(btn.attr('data-val'));
				},
			})
		}
	})


	// add quent
	$('html').on('click', '.view_add_pop', function(){
		$('.view_add_block').addClass('pop_bl_act')
		$('#html').addClass('ovr_h')
		$('.view_add_block .view_add').attr('data-item-id', $(this).attr('data-id'))
	})
	$('html').on('click', '.view_add_back', function(){ $('.view_add_block').removeClass('pop_bl_act'); })
	$(document).on('click', '.view_add', function() {
		if ($('.views_quantity').attr('data-sel') != 1) {
			if ($('.views_quantity').attr('data-sel') != 1) mess('Введите свой данный')
		} else {
			$.ajax({
				url: "/products/item/view/get.php?view_add",
				type: "POST",
				dataType: "html",
				data: ({
					product: $('.view_add').attr('data-product-id'),
					item: $('.view_add').attr('data-item-id'),
					warehouses: $('.views_warehouses').attr('data-val'),
					quantity: $('.views_quantity').attr('data-val'),
					comment: $('.views_comment').attr('data-val'),
				}),
				success: function(data){
					if (data == 'yes') {
						mess('Успешно')
						upd_qs($('.view_add').attr('data-item-id'));
					} else mess('Ошибка!'); console.log(data);
				},
				beforeSend: function(){ mess('Отправка..') },
				error: function(data){ mess('Ошибка..') }
			})
		}
	})
	$('html').on('click', '.pitem_btn_delete', function() {
		btn = $(this)
		$.ajax({
			url: "/products/item/view/get.php?pitem_delete",
			type: "POST",
			dataType: "html",
			data: ({ id: btn.attr('data-id'), }),
			success: function(data){
				if (data == 'yes') {
					mess('Успешно')
					upd_qs(btn.attr('data-item-id'));
				} else mess('Ошибка!'); console.log(data);
			},
			beforeSend: function(){ mess('Отправка..') },
			error: function(data){ mess('Ошибка..') }
		})
	})

	function upd_qs(item) {
		$.ajax({
			url: "/products/item/view/upd_qs.php?pitem_d",
			type: "POST",
			dataType: "html",
			data: ({ id: item }),
			success: function(data){ 
				$('.pitem_updq_block .pop_bl_cl').html(data);
				$('.fr_number').mask('# ##0', {reverse: true});
				$('.fr_number2').mask('#0', {reverse: true});
			},
			beforeSend: function(){
				$('.view_add_block').removeClass('pop_bl_act');
				$('.pitem_updq_block').attr('data-load', 1)
			},
			error: function(data){ }
		})
	}












	

	// pitem_minus
	// $('.pitem_minus').on('click', function () {
	// 	btn = $(this)
	// 	if (btn.parent().attr('data-quantity') == 0) mess('0');
	// 	else {
	// 		$.ajax({
	// 			url: "/admin/products/item/get.php?pitem_minus",
	// 			type: "POST",
	// 			dataType: "html",
	// 			data: ({ id: btn.parent().data('id'), }),
	// 			success: function(data){
	// 				if (data == 'yes') {
	// 					quantity = Number(btn.siblings('.uc_uin_calc_q').html()) - 1;
	// 					btn.siblings('.uc_uin_calc_q').html(quantity)
	// 					btn.parent().attr('data-quantity', quantity)
	// 				} else console.log(data);
	// 			},
	// 			beforeSend: function(){ },
	// 			error: function(data){ }
	// 		})
	// 	}
	// })
	// pitem_plus
	// $('.pitem_plus').on('click', function () {
	// 	btn = $(this)
	// 	$.ajax({
	// 		url: "/admin/products/item/get.php?pitem_plus",
	// 		type: "POST",
	// 		dataType: "html",
	// 		data: ({ id: btn.parent().data('id'), }),
	// 		success: function(data){
	// 			if (data == 'yes') {
	// 				quantity = Number(btn.siblings('.uc_uin_calc_q').html()) + 1;
	// 				btn.siblings('.uc_uin_calc_q').html(quantity)
	// 				btn.parent().attr('data-quantity', quantity)
	// 			} else console.log(data);
	// 		},
	// 		beforeSend: function(){ },
	// 		error: function(data){ }
	// 	})
	// })












	// 
	$('html').on('click', '.upl_logo_img_del', function() {
		btn = $(this)
		$.ajax({
			url: "/products/item/get.php?del_imgs",
			type: "POST",
			dataType: "html",
			data: ({ id: btn.attr('data-id'), }),
			beforeSend: function(){ },
			error: function(data){ },
			success: function(data){
				mess('Өшірілді')
				btn.parent('.upl_logo').remove()
			},
		})
	})


	// 
	$('html').on('click', '.imgs_updq_pop', function() {
		$('.imgs_add_block').addClass('pop_bl_act');
		$('#html').addClass('ovr_h');
		$('.item_file2').attr('data-item-id', $(this).attr('data-id'))
		btn = $(this)
		$.ajax({
			url: "/products/item/imgs_item.php?pitem_d",
			type: "POST",
			dataType: "html",
			data: ({ id: btn.attr('data-id'), }),
			beforeSend: function(){ },
			error: function(data){ },
			success: function(data){
				$('.imgs_add_block .upl_lv').html(data);
				// $('.lazy_img').lazy({effect:"fadeIn", effectTime:300, threshold:0})
			},
		})
	})
	$('html').on('click', '.imgs_add_back', function() {
		$('.imgs_add_block').removeClass('pop_bl_act');
		$('#html').removeClass('ovr_h');
		// $('.imgs_add_block .pop_bl_cl').html('');
		if ($('.imgs_add_block').attr('data-load') == 1) { $('.imgs_add_block').attr('data-load', 0); ajxReload('.it_page') }
	})

	$('html').on('input', '.view_updq_qn', function () {
		btn = $(this)
		$.ajax({
			url: "/products/item/view/get.php?pitem_qn",
			type: "POST",
			dataType: "html",
			data: ({ 
				quantity: btn.attr('data-val'),
				id: btn.data('id'),
			}),
			beforeSend: function(){ },
			error: function(data){ },
			success: function(data){
				$('.pitem_updq_block').attr('data-load', 1)
				console.log(data);
				console.log(btn.attr('data-val'));
			},
		})
	})




	$(document).on('click', '.item_ava_clc2', function(){ $(this).siblings('.item_file2').click() })
	$(".item_file2").change(function(){
		tfile = $(this)
		if (window.FormData === undefined) mess('В вашем браузере FormData не поддерживается')
		else {

			$.ajax({
				url: "/products/item/get.php?add_sess",
				type: "POST",
				dataType: "html",
				data: ({ 
					id: tfile.data('id'),
					item_id: tfile.data('item-id'),
				}),
				beforeSend: function(){ },
				error: function(data){ },
				success: function(data){
					console.log(data);
				},
			})

			var formData = new FormData();
			$.each(tfile[0].files, function(key, input){ formData.append('file[]', input); });
			$.ajax({
				type: "POST",
				url: "/products/item/get.php?add_item_photo2",
				// crossDomain: true,
				cache: false,
				contentType: false,
				processData: false,
				dataType: 'json',
				data: formData,
				success: function(msg){
					if (msg.error == '') {
						$.each(msg.file, function(index, value){
							tfile_n = 'url(/assets/uploads/products/'+value+')'
							$('.upl_lv').prepend('<div class="upl_logo " data-val="' + value + '"><div class="upl_logo_img lazy_img upl_logo_img_del" style="background-image:' + tfile_n + '"></div></div>')
						})
					} else mess(msg.error)
				},
				beforeSend: function(){ },
				error: function(msg){ },
			});
		}
	});






}) // end jquery

// Штрихкодтар (тауар картасы): қосу / өшіру / ішкі EAN-13 жасау. Оқиғалар document-те: карточка AJAX-пен жаңарса да жұмыс істейді.
;(function () {
	'use strict';
	if (window.__bc_on) return; window.__bc_on = 1;
	var say = function (t) { if (window.mess) window.mess(String(t).replace(/</g, '&lt;')); else alert(t); };
	function call(box, act, data) {
		var fd = new FormData();
		fd.append('csrf', box.getAttribute('data-csrf'));
		fd.append('id', box.closest('.pcard').getAttribute('data-id'));
		Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
		box.classList.add('bc_busy');
		return fetch('/products/item/get.php?' + act, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.catch(function () { return { ok: false, msg: tw('Error, try again', 'Қате, қайта көріңіз') }; })
			.then(function (r) { box.classList.remove('bc_busy'); return r; });
	}
	function chip(box, r) {
		var s = document.createElement('span'), b = document.createElement('b'), x = document.createElement('button');
		s.className = 'bc_chip'; s.setAttribute('data-bid', r.id);
		b.textContent = r.barcode;
		x.type = 'button'; x.className = 'bc_x'; x.title = tw('Remove', 'Алып тастау'); x.innerHTML = '<i class="fal fa-times"></i>';
		s.appendChild(b); s.appendChild(x);
		box.querySelector('.bc_list').appendChild(s);
	}
	function add(box) {
		var inp = box.querySelector('.bc_in'), v = inp.value.trim();
		if (!v) { inp.focus(); return; }
		if (v.length > 64 || !/^[\p{L}\p{N}._-]+$/u.test(v)) { say(tw('Invalid barcode: letters and digits only, up to 64 characters', 'Штрихкод дұрыс емес: тек әріп пен сан, ең көбі 64 таңба')); return; }
		call(box, 'bc_add', { code: v }).then(function (r) {
			if (!r.ok) { say(r.msg || tw('Error', 'Қате шықты')); return; }
			chip(box, r); inp.value = ''; inp.focus();
		});
	}
	document.addEventListener('click', function (e) {
		var box = e.target.closest('.pc_bc'); if (!box) return;
		if (e.target.closest('.bc_add_b')) { add(box); return; }
		if (e.target.closest('.bc_gen_b')) {
			call(box, 'bc_gen', {}).then(function (r) { if (r.ok) chip(box, r); else say(r.msg || tw('Error', 'Қате шықты')); });
			return;
		}
		var x = e.target.closest('.bc_x');
		if (x) {
			var c = x.closest('.bc_chip');
			call(box, 'bc_del', { bid: c.getAttribute('data-bid') }).then(function (r) { if (r.ok) c.remove(); else say(r.msg || tw('Error', 'Қате шықты')); });
		}
	});
	// сканер Enter жібереді: форма емес, сондықтан өзіміз ұстаймыз
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Enter' || !e.target.classList || !e.target.classList.contains('bc_in')) return;
		e.preventDefault(); add(e.target.closest('.pc_bc'));
	});
})();
