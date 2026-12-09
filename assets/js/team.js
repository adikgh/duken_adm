// жұмысшылар беті: қосу, өзгерту, тізімнен шығару
$(document).ready(function() {
	var tw = function (k, d) { return (window.bw && window.bw[k]) || d }

	function tmChip(box, val) {
		$(box).find('.tm_chip').removeClass('tm_chip_act');
		$(box).find('.tm_chip[data-val="' + val + '"]').addClass('tm_chip_act');
	}
	function tmOpen(id, d) {
		d = d || {};
		$('.tm_title').text(id ? tw('Edit employee', 'Жұмысшыны өзгерту') : tw('Add employee', 'Жұмысшы қосу'));
		$('.tm_save').attr('data-id', id || '');
		$('.tm_in_name').val(d.name || '');
		$('.tm_in_surname').val(d.surname || '');
		var ph = $('.tm_in_phone');
		ph.val(d.phone ? ph.masked(d.phone) : '').attr('data-val', '');
		tmAuto = false; tmLast = '';
		$('.tm_in_code, .tm_in_pass').val('');
		$('.tm_hint').text('').removeClass('tm_hint_warn');
		tmLock(0);
		tmRo(d.lock == 1, !!id);
		tmChip('.tm_in_pos', d.pos || 6);
		tmPin();
		tmChip('.tm_in_branch', d.branch || 0);
		$('.tm_block').addClass('pop_bl_act');
		$('#html').addClass('ovr_h');
		if (!id) setTimeout(function(){ ph.focus() }, 200);
	}
	// PIN кассаға кіретіндерге керек: Менеджер (4) мен Кассир (5)
	function tmPin() {
		var op = ['4', '5'].indexOf($('.tm_in_pos .tm_chip_act').attr('data-val')) != -1;
		$('.tm_code_box').toggle(op);
		if (!op) $('.tm_in_code').val('');
	}
	// басқа компанияда жұмыс істесе, мұнда тек сол лауазым таңдалады, құпиясөзі өзгертілмейді
	// аты-жөні бекітулі: тек көрсетіледі, өзгертілмейді (phone — өзгерту формасында нөмір де)
	function tmRo(on, phone) {
		var f = $('.tm_in_name, .tm_in_surname').add(phone ? $('.tm_in_phone') : $());
		f.prop('readonly', on).closest('.form_im').toggleClass('tm_ro', on);
		if (!on) $('.tm_in_phone').prop('readonly', false).closest('.form_im').removeClass('tm_ro');
		$('.tm_pass_box').toggle(!on);
	}
	function tmLock(pos) {
		$('.tm_in_pos').toggleClass('tm_chips_lock', !!pos);
		tmRo(!!pos, false);
		if (pos) { tmChip('.tm_in_pos', pos); tmPin(); }
	}
	function tmClose() { $('.tm_block').removeClass('pop_bl_act'); $('#html').removeClass('ovr_h'); }

	$('.tm_add_pop').on('click', function(){ tmOpen() });
	$('.tm_back').on('click', tmClose);
	$('html').on('click', '.tm_chip', function(){ tmChip($(this).parent(), $(this).attr('data-val')); tmPin() });
	$('html').on('click', '.tm_edit', function(){
		var b = $(this);
		tmOpen(b.closest('.tm_i').attr('data-id'), { name: b.attr('data-name'), surname: b.attr('data-surname'), phone: b.attr('data-phone'), pos: b.attr('data-pos'), branch: b.attr('data-branch'), lock: b.attr('data-lock') });
	});

	// жаңа жұмысшы: нөмір базада бар болса, сол адамды көрсетеміз (екінші рет жасалмайды)
	var tmLast = '', tmAuto = false;
	// базадан толтырылған аты-жөні нөмір өзгерсе тазаланады
	function tmClearAuto() {
		if (!tmAuto) return;
		$('.tm_in_name, .tm_in_surname').val('');
		tmAuto = false;
	}
	$('.tm_in_phone').on('input change', function(){
		if ($('.tm_save').attr('data-id')) return;
		// маска толық болғанда ғана (8 + 10 сан) іздейміз
		var dg = $(this).val().replace(/\D/g, ''), ph = dg.length >= 11 ? dg.slice(-10) : '', hint = $('.tm_hint');
		if (ph.length < 10) { if (tmLast) { tmClearAuto(); tmLock(0); } tmLast = ''; hint.text('').removeClass('tm_hint_warn'); return; }
		if (ph == tmLast) return;
		tmLast = ph;
		$.post('/team/get.php?find', { phone: ph }, function(d){
			if (ph != tmLast) return;
			hint.text('').removeClass('tm_hint_warn');
			tmClearAuto();
			tmLock(0);
			if (!d || !d.name) { $('.tm_in_name').focus(); return; }
			var who = (d.name + ' ' + d.surname).trim();
			if (d.staff == 'here') {
				var pos = $('.tm_in_pos .tm_chip[data-val="' + d.pos + '"]').text().trim();
				hint.addClass('tm_hint_warn').text(tw('%s is already in the list', '%s тізімде бар').replace('%s', who + (pos ? ' (' + pos + ')' : '')) + '. ' + tw('To change the position, edit that person in the list.', 'Лауазымын ауыстыру үшін тізімнен сол адамды өзгертіңіз.'));
			} else if (d.staff == 'lead') {
				var lp = $('.tm_in_pos .tm_chip[data-val="' + d.pos + '"]').text().trim();
				hint.text(tw('tm:lead hint', '{name} басқа компанияда {pos}. Мұнда да тек {pos} болып қосылады. Басқа лауазым керек болса, алдымен ол компания бұл кісіні өз тізімінен шығаруы керек.').replace('{name}', who).split('{pos}').join(lp));
				$('.tm_in_name').val(d.name);
				$('.tm_in_surname').val(d.surname);
				tmAuto = true;
				tmLock(d.pos);
			} else if (d.staff == 'other') {
				hint.addClass('tm_hint_warn').text(tw('This number is registered as an employee at another company.', 'Бұл нөмір басқа компанияда жұмысшы болып тіркелген.'));
			} else {
				hint.text(tw('Existing person: %s. No new one is created, this person will be added.', 'Базада бар адам: %s. Жаңасы жасалмайды, осы адам қосылады.').replace('%s', who));
				if (!$('.tm_in_name').val() && !$('.tm_in_surname').val()) {
					$('.tm_in_name').val(d.name);
					$('.tm_in_surname').val(d.surname);
					tmAuto = true;
				}
			}
		}, 'json');
	});

	// қолмен өзгертсе, енді автоматты деп санамаймыз
	$('.tm_in_name, .tm_in_surname').on('input', function(){ if (!this.readOnly) tmAuto = false });

	var errs = { name: tw('Enter the first name', 'Атын жазыңыз'), phone: tw('Enter a valid phone', 'Телефонды дұрыс жазыңыз'), pos: tw('Choose a position', 'Лауазымын таңдаңыз'), code: tw('PIN must be 4 digits', 'PIN 4 сан болуы керек'),
		phone_busy: tw('This number belongs to another person', 'Бұл нөмір басқа адамда тұр'), already: tw('This person is already in the list', 'Бұл адам тізімде бар'), other_company: tw('This number is registered at another company', 'Бұл нөмір басқа компанияда тіркелген'),
		pos_lock: tw('tm:pos lock', 'Бұл адамның лауазымы басқа компаниядағыдай болуы керек. Өзгерту үшін алдымен ол компания оны шығарсын') };

	$('.tm_save').on('click', function(){
		var btn = $(this);
		$.ajax({
			url: '/team/get.php?save', type: 'POST', dataType: 'html',
			data: {
				id: btn.attr('data-id'), name: $('.tm_in_name').val(), surname: $('.tm_in_surname').val(), phone: $('.tm_in_phone').val(),
				pos: $('.tm_in_pos .tm_chip_act').attr('data-val'), branch: $('.tm_in_branch .tm_chip_act').attr('data-val') || 0,
				code: $('.tm_in_code').val(), pass: $('.tm_in_pass').val(),
			},
			beforeSend: function(){ mess(tw('Saving...', 'Сақталуда..')) },
			success: function(data){
				if (data == 'yes') { mess(tw('Saved', 'Сақталды')); tmClose(); ajx('.tm_c') }
				else { mess(errs[data] || tw('Error', 'Қате')); console.log(data) }
			},
		});
	});

	$('html').on('click', '.tm_del', function(){
		var row = $(this).closest('.tm_i');
		ask(tw('tm:remove ask', 'Жұмысшыны тізімнен шығарайық па?<br>Оның аккаунты өшпейді, кейін қайта қосуға болады.'), function(){ $.ajax({
			url: '/team/get.php?remove', type: 'POST', dataType: 'html',
			data: { id: row.attr('data-id') },
			success: function(data){
				if (data == 'yes') { mess(tw('Removed from the list', 'Тізімнен шығарылды'), 'ok'); ajx('.tm_c') }
				else if (data == 'self') mess(tw('You cannot remove yourself', 'Өзіңізді шығара алмайсыз'))
				else { mess(tw('Error', 'Қате')); console.log(data) }
			},
		}) }, { ok: tw('Remove', 'Шығару'), danger: true });
	});

});

// PIN: тек 4 сан
$(document).on('input', '.tm_in_code', function () { var v = this.value.replace(/\D/g, '').slice(0, 4); if (v !== this.value) this.value = v })
