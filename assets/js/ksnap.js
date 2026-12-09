var tw = function (k, d) { return (typeof window.w == 'function' && window.w(k, d)) || (window.bw && window.bw[k]) || d };
// Касса: сақталған күндік есепті қайта сақтау
$(document).ready(function () {
    $('html').on('click', '.ks_resave', function () {
        var b = $(this)
        if (b.hasClass('cd_wait')) return
        ask(tw("k:Осы күннің касса есебін тапсырыстардан қайта есептеп, сақтайсыз ба?", 'Осы күннің касса есебін тапсырыстардан қайта есептеп, сақтайсыз ба?'), function () {
            b.addClass('cd_wait')
            $.ajax({
                url: '/kassa/ksnap_get.php?save',
                type: 'POST',
                dataType: 'json',
                data: { day: b.attr('data-day') },
                success: function (r) {
                    if (r && r.ok) { mess(tw("k:Сақталды", 'Сақталды'), 'ok'); ajxReload(b) }
                    else { b.removeClass('cd_wait'); mess((r && r.msg) || tw("k:Қате", 'Қате'), 'err') }
                },
                error: function () { b.removeClass('cd_wait'); mess(tw("k:Байланыс қатесі", 'Байланыс қатесі'), 'err') }
            })
        }, { ok: tw("k:Қайта сақтау", 'Қайта сақтау'), no: tw("k:Болдырмау", 'Болдырмау') })
    })
})
