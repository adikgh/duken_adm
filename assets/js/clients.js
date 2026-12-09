// Клиенттер
var tw = function (k, d) { return (window.bw && window.bw[k]) || d }
$(document).on('click', '.cl_save', function () {
	var f = $(this).closest('.cl_form'), btn = $(this);
	btn.addClass('cl_btn_wait');
	$.post('/clients/get.php?client_save', {
		id: f.data('id'),
		name: f.find('.cl_f_name').val(),
		address: f.find('.cl_f_address').val(),
		note: f.find('.cl_f_note').val()
	}, function (r) {
		btn.removeClass('cl_btn_wait');
		if (r == 'yes') { mess(tw('Saved', 'Сақталды')); ajx('.cl_page'); }
		else mess(tw('Error, try again', 'Қате, қайта көріңіз'));
	});
});

$(document).on('click', '.cl_archive', function () {
	var f = $(this).closest('.cl_form'), v = $(this).data('v');
	function go() {
		$.post('/clients/get.php?client_archive', { id: f.data('id'), v: v }, function (r) {
			if (r == 'yes') { mess(v == 1 ? tw('Sent to archive', 'Архивке жіберілді') : tw('Restored from archive', 'Архивтен шығарылды'), 'ok'); ajx('.cl_page'); }
			else mess(tw('Error, try again', 'Қате, қайта көріңіз'));
		});
	}
	if (v == 1) ask(tw('Archive this client?<br>The data will not be deleted.', 'Клиентті архивке жіберу керек пе?<br>Деректері өшпейді.'), go, { ok: tw('To archive', 'Архивке') }); else go();
});
