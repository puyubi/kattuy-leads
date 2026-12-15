/* Kattuy Leads — vista previa en vivo con el chat funcionando */
jQuery(function ($) {
  var $pv = $('[data-ktl-pv]'), $w = $pv.find('.ktl');
  if (!$w.length || !window.KattuyLeads) return;
  var w = $w[0], opt = 'kattuy_leads_options';
  var base = JSON.parse($w.attr('data-ktl-preview') || '{}');
  base.preview = true;
  var chat = window.KattuyLeads.mount(w, base);

  function v(k) {
    var $i = $('[name="' + opt + '[' + k + ']"]');
    if ($i.is(':radio')) return $i.filter(':checked').val();
    if ($i.is(':checkbox')) return $i.is(':checked');
    return $i.val();
  }
  function cfg() {
    return $.extend({}, base, {
      brand: v('brand'), bot: v('bot_name'), greeting: v('greeting'),
      interests: String(v('interests') || '').split(/\n/).map(function (s) { return s.trim(); }).filter(Boolean),
      wa: v('show_whatsapp') ? (v('whatsapp') || base.wa || '0') : '',
      form: !!v('show_form'), askEmail: !!v('ask_email'), askMessage: !!v('ask_message'),
      waMsg: v('wa_message'), privacy: v('privacy_url'), sound: !!v('sound')
    });
  }
  function look() {
    w.style.setProperty('--ktl-accent', v('accent'));
    window.KattuyLeads.tone(w, v('accent'));
    w.style.setProperty('--ktl-head', v('header'));
    $('[name="' + opt + '[accent]"]').next('code').text(v('accent'));
    $('[name="' + opt + '[header]"]').next('code').text(v('header'));
    $w.find('[data-pv-brand]').text(v('brand'));
    $w.find('[data-pv-subtitle]').text(v('subtitle'));
    $w.find('[data-pv-bubble]').text(v('bubble'));
    $w.removeClass('ktl--left ktl--right').addClass('ktl--' + (v('position') || 'right'));
    var $img = $('.ktl-logo__img img'), logo = $img.attr('src'), has = !!logo && !$img.prop('hidden');
    $w.find('[data-ktl-logo]').attr('src', logo || '').prop('hidden', !has);
    $w.find('[data-ktl-botav]').prop('hidden', has);
    $w.find('.ktl-mav').html(has ? $('<img alt="">').attr('src', logo) : $w.find('[data-ktl-botav]').html());
    var $fab = $w.find('.ktl-fab__bot');
    if (v('fab_icon') === 'logo' && has) { if (!$fab.data('bot')) $fab.data('bot', $fab.html()); $fab.html($('<img alt="">').attr('src', logo)); }
    else if ($fab.data('bot')) { $fab.html($fab.data('bot')); $fab.removeData('bot'); }
  }
  var t;
  var CONV = ['brand', 'bot_name', 'greeting', 'interests', 'show_whatsapp', 'show_form', 'ask_email', 'ask_message', 'whatsapp', 'wa_message', 'privacy_url', 'sound'];
  $(document).on('input change', '.ktl-admin__form :input', function () {
    look();
    var m = (this.name || '').match(/\[(\w+)\]$/);
    if (m && CONV.indexOf(m[1]) > -1) { clearTimeout(t); t = setTimeout(function () { chat.setConfig(cfg()); }, 700); }
  });

  // Web / Móvil, Abierto / Cerrado
  $('[data-ktl-dev]').on('click', function () {
    $('[data-ktl-dev]').removeClass('is-on'); $(this).addClass('is-on');
    var mob = $(this).data('ktl-dev') === 'mobile';
    $pv.toggleClass('ktl-pv--mobile', mob).toggleClass('ktl-pv--web', !mob);
  });
  $('[data-ktl-state]').on('click', function () {
    $('[data-ktl-state]').removeClass('is-on'); $(this).addClass('is-on');
    var open = $(this).data('ktl-state') === 'open';
    $w.toggleClass('is-open', open);
    $w.find('[data-ktl-bubble]').prop('hidden', open || !v('bubble'));
  });
  // En la vista previa, el botón flotante y la X solo cambian entre abierto y cerrado.
  w.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ktl-toggle],[data-ktl-close]');
    if (!b) return;
    e.preventDefault(); e.stopPropagation();
    $('[data-ktl-state="' + ($w.hasClass('is-open') ? 'closed' : 'open') + '"]').trigger('click');
  }, true);

  // Logo desde la biblioteca de medios
  var frame;
  $('[data-ktl-logo-pick]').on('click', function (e) {
    e.preventDefault();
    if (!frame) {
      frame = wp.media({ title: 'Logo de la empresa', button: { text: 'Usar este logo' }, library: { type: 'image' }, multiple: false });
      frame.on('select', function () {
        var a = frame.state().get('selection').first().toJSON();
        var url = (a.sizes && (a.sizes.thumbnail || a.sizes.medium) || a).url;
        $('[data-ktl-logo-id]').val(a.id);
        $('.ktl-logo__img img').attr('src', url).prop('hidden', false);
        $('[data-ktl-logo-clear]').prop('hidden', false);
        look();
      });
    }
    frame.open();
  });
  $('[data-ktl-logo-clear]').on('click', function (e) {
    e.preventDefault();
    $('[data-ktl-logo-id]').val(0);
    $('.ktl-logo__img img').attr('src', '').prop('hidden', true);
    $(this).prop('hidden', true);
    look();
  });
  // Los textos largos se ven completos: la caja crece al escribir.
  function grow(el) { el.style.height = '0px'; el.style.height = (el.scrollHeight + el.offsetHeight - el.clientHeight) + 'px'; }
  $(document).on('input', 'textarea.ktl-grow', function () { grow(this); });
  $('textarea.ktl-grow').each(function () { grow(this); });
  $('details.ktl-box').on('toggle', function () { $(this).find('textarea.ktl-grow').each(function () { grow(this); }); });
  look();
});
