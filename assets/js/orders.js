// Админ: тапсырыстар беті (дүкен). Статус тек «Сатылды» мен «Бас тарту».
var tw = function (k, d) { return (window.bw && window.bw[k]) || d }
$(document).ready(function() {

	// Тапсырысты өшіру
	$(document).on('click', '.on_delete', function () {
		var btn = $(this)
		$.ajax({
			url: "/orders/get.php?delete",
			type: "POST",
			dataType: "html",
			data: ({ id: btn.data('id') }),
			success: function(data){ if (data == 'yes') ajxReload(btn) }
		})
	})

	// Статусты өзгерту (admin). Бас тартуда себебін жазу міндетті
	$(document).on('change', '.on_status', function () {
		var btn = $(this), opt = btn.children('option:selected'), card = btn.closest('.or_card')
		var cancel = function(){ ajxReload(btn) }
		function go(reason) {
			var c = opt.attr('data-clr'); if (c && card.length) card[0].style.setProperty('--st', c)
			card.addClass('or_busy')
			$.ajax({
				url: "/orders/get.php?change_status",
				type: "POST",
				dataType: "html",
				data: ({ id: opt.attr('data-id'), order_id: btn.attr('data-order-id'), reason: reason }),
				success: function(data){
					if (data == 'yes') ajxReload(btn)
					else { mess(data == 'need_reason' ? tw('Write the refusal reason', 'Бас тарту себебін жазыңыз') : tw('Could not change', 'Өзгерту мүмкін болмады')); setTimeout(cancel, 900) }
				},
				error: function(){ mess(tw('Connection error', 'Байланыс қатесі')); setTimeout(cancel, 900) }
			})
		}
		if (opt.attr('data-refuse') != '1') return go('')
		or_ask({ kind: 'reason', title: tw('Cancellation reason', 'Бас тарту себебі'), text: tw('Order №%s will be refused. Write the reason.', '№%s тапсырыс бас тартылады. Себебін жазыңыз.').replace('%s', $.trim(card.find('.uc_uil2_nmb').first().text()) || ''), quick: [tw('Client refused', 'Клиент бас тартты'), tw('Wrong receipt', 'Қате чек'), tw('Out of stock', 'Тауар жоқ')], ok: tw('Refuse', 'Бас тарту') }, function(r){ go(r) }, cancel)
	})

	// Статус сүзгісі
	$(document).on('change', '.on_sort_status', function () {
		var val = $(this).children('option:selected').attr('data-id');
		const url = new URL(window.location);
		if (val) url.searchParams.set('status', val); else url.searchParams.delete('status');
		ajxUrl(this, url);
	})

	// Тапсырыс мәліметі (тауарлар және қорытынды)
	$(document).on('click', '.on_info', function(){
		$('.on_info_block').addClass('pop_bl_act');
		$('#html').addClass('ovr_h');
		$.ajax({
			url: "/orders/info.php",
			type: "POST",
			dataType: "html",
			data: ({ id: $(this).attr('data-id') }),
			success: function(data){ $('.osigoi').html(data) }
		})
	})
	$(document).on('click', '.on_info_back', function(){
		$('.on_info_block').removeClass('pop_bl_act');
		$('#html').removeClass('ovr_h');
	})

	// Чекті басып шығару
	$(document).on('click', '.on_print', function () {
		window.open("/orders/order_print.php?orderID=" + $(this).attr('data-id'), "mywin", "width=570,height=570")
	})

})
