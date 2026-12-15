/* Kattuy Leads 1.3 — chat guiado: Kattuy pregunta paso a paso */
(function () {
  'use strict';

  function mount(root, cfg) {
    var preview = !!cfg.preview;
    var $ = function (s) { return root.querySelector(s); };
    var panel = $('[data-ktl-panel]'), fab = $('[data-ktl-toggle]'), bubble = $('[data-ktl-bubble]');
    var chat = $('[data-ktl-chat]'), quick = $('[data-ktl-quick]'), compose = $('[data-ktl-compose]'), input = $('[data-ktl-input]');
    var sendBtn = compose.querySelector('button');
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var lead, run = 0, waiting = null, startedAt = 0, started = false;
    if (panel) panel.hidden = false;

    // Sonido suave de mensaje (sin archivos: se sintetiza con Web Audio).
    var actx = null;
    function canSound() {
      if (cfg.sound === false || document.hidden) return false;
      var ua = navigator.userActivation;
      return !ua || ua.hasBeenActive;
    }
    function ding(kind) {
      if (!canSound()) return;
      try {
        var AC = window.AudioContext || window.webkitAudioContext; if (!AC) return;
        actx = actx || new AC();
        if (actx.state === 'suspended') actx.resume();
        var t = actx.currentTime + 0.01;
        var notes = kind === 'hello' ? [[660, 0], [990, 0.11]] : [[880, 0], [1320, 0.07]];
        notes.forEach(function (n) {
          var o = actx.createOscillator(), g = actx.createGain();
          o.type = 'sine'; o.frequency.setValueAtTime(n[0], t + n[1]);
          g.gain.setValueAtTime(0.0001, t + n[1]);
          g.gain.exponentialRampToValueAtTime(kind === 'hello' ? 0.09 : 0.06, t + n[1] + 0.015);
          g.gain.exponentialRampToValueAtTime(0.0001, t + n[1] + 0.22);
          o.connect(g); g.connect(actx.destination); o.start(t + n[1]); o.stop(t + n[1] + 0.25);
        });
      } catch (e) {}
    }
    var lastDing = 0;
    function botSound() { var n = Date.now(); if (root.classList.contains('is-open') && n - lastDing > 250) { lastDing = n; ding(); } }

    // El chat no debe mover la página de fondo (temas con scroll suave, como Lumex).
    ['wheel', 'touchmove'].forEach(function (ev) {
      panel.addEventListener(ev, function (e) { e.stopPropagation(); }, { passive: true });
    });

    // La caja de texto crece con lo que se escribe, sin cortar el mensaje.
    function grow() { input.style.height = 'auto'; var h = input.scrollHeight + 2; input.style.height = Math.min(h, 120) + 'px'; input.style.overflowY = h > 120 ? 'auto' : 'hidden'; }
    input.addEventListener('input', grow);
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); if (compose.requestSubmit) compose.requestSubmit(); else compose.dispatchEvent(new Event('submit', { cancelable: true })); }
    });

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function first(n) { return String(n || '').trim().split(/\s+/)[0]; }
    function scroll() { chat.scrollTop = chat.scrollHeight; if (window.requestAnimationFrame) requestAnimationFrame(function () { chat.scrollTop = chat.scrollHeight; }); setTimeout(function () { chat.scrollTop = chat.scrollHeight; }, 360); }
    function avatar() {
      var img = root.querySelector('.ktl-head__av [data-ktl-logo]');
      if (img && !img.hidden && img.getAttribute('src')) return '<img src="' + esc(img.getAttribute('src')) + '" alt="">';
      var bot = root.querySelector('.ktl-head__av .ktl-bot');
      return bot ? bot.outerHTML : '';
    }
    function markLast() {
      var rows = chat.querySelectorAll('.ktl-row');
      rows.forEach(function (r, i) {
        var next = rows[i + 1];
        r.classList.toggle('ktl-row--last', !next || !next.classList.contains('ktl-row--bot') || !r.classList.contains('ktl-row--bot'));
      });
    }
    function row(who, html) {
      var r = document.createElement('div');
      r.className = 'ktl-row ktl-row--' + who;
      r.innerHTML = (who === 'bot' ? '<span class="ktl-mav">' + avatar() + '</span>' : '') + '<div class="ktl-msg">' + html + '</div>';
      chat.appendChild(r); markLast(); scroll();
      return r;
    }
    function wait(ms) { var my = run; return new Promise(function (res, rej) { setTimeout(function () { my === run ? res() : rej('stop'); }, reduced ? 0 : ms); }); }
    function say(text) {
      var my = run;
      var t = row('bot', '<span class="ktl-typing"><i></i><i></i><i></i></span>');
      root.classList.add('is-typing'); t.classList.add('ktl-row--typing');
      t.querySelector('.ktl-msg').style.padding = '0';
      var ms = Math.min(1500, 450 + String(text).length * 14) * (preview ? 0.6 : 1);
      return wait(ms).then(function () {
        if (my !== run) throw 'stop';
        var m = t.querySelector('.ktl-msg'); m.style.padding = ''; m.innerHTML = text;
        root.classList.remove('is-typing'); t.classList.remove('ktl-row--typing'); botSound(); scroll();
      }, function (e) { t.remove(); root.classList.remove('is-typing'); throw e; });
    }
    function me(text) { row('user', esc(text) + '<span class="ktl-tick" aria-hidden="true">✓✓</span>'); }

    // Espera una respuesta: botones rápidos y/o texto.
    function setup(opts) {
      quick.innerHTML = '';
      chat.appendChild(quick); // las opciones van dentro del chat: se desplazan con la conversación
      (opts.chips || []).forEach(function (c) {
        var b = document.createElement('button');
        b.type = 'button'; b.className = 'ktl-chip' + (c.cls ? ' ' + c.cls : ''); b.textContent = c.label;
        b.addEventListener('click', function () { answer(c.value != null ? c.value : c.label, c.label); });
        quick.appendChild(b);
      });
      var typing = opts.text !== false;
      input.disabled = !typing; sendBtn.disabled = !typing;
      input.value = ''; grow();
      input.setAttribute('inputmode', opts.type === 'tel' ? 'tel' : opts.type === 'email' ? 'email' : 'text');
      input.setAttribute('autocomplete', opts.auto || 'off');
      input.placeholder = typing ? (opts.placeholder || 'Escribe aquí…') : 'Elige una opción ↑';
      scroll();
      if (typing && root.classList.contains('is-open') && !preview && window.matchMedia('(min-width: 481px)').matches) input.focus();
    }
    function ask(opts) {
      opts = opts || {};
      setup(opts);
      return new Promise(function (res) { waiting = { res: res, opts: opts }; });
    }
    function answer(value, label) {
      if (!waiting) return;
      var w = waiting, my = run;
      waiting = null; quick.innerHTML = ''; input.disabled = true; sendBtn.disabled = true;
      me(label || value);
      var bad = w.opts.check ? w.opts.check(value) : '';
      if (bad) {
        say(bad).then(function () { if (my === run) { setup(w.opts); waiting = w; } }).catch(function () {});
        return;
      }
      w.res(value);
    }

    compose.addEventListener('submit', function (e) {
      e.preventDefault();
      var v = input.value.trim();
      if (v && waiting && !input.disabled) answer(v);
    });

    function waLink() {
      var msg = (cfg.waMsg || 'Hola, quiero información.')
        .replace(/\{sitio\}/g, cfg.site || '')
        .replace(/\{pagina\}/g, document.title || location.pathname)
        .replace(/\{nombre\}/g, lead.name || '');
      var extra = [];
      if (lead.name && msg.indexOf(lead.name) === -1) msg = 'Hola, soy ' + lead.name + '. ' + msg.replace(/^Hola,?\s*/i, '');
      if (lead.interest) extra.push('Me interesa: ' + lead.interest + '.');
      return 'https://wa.me/' + cfg.wa + '?text=' + encodeURIComponent((msg + ' ' + extra.join(' ')).trim());
    }
    function card(html) {
      var c = document.createElement('div'); c.className = 'ktl-card'; c.innerHTML = html; chat.appendChild(c); scroll(); return c;
    }
    var WA = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12.04 2a9.9 9.9 0 0 0-8.5 14.98L2 22l5.16-1.5A9.93 9.93 0 1 0 12.04 2Zm4.49 11.98c-.25-.12-1.46-.72-1.69-.8-.23-.08-.39-.12-.55.12-.17.25-.64.8-.78.96-.14.17-.29.19-.53.06-.25-.12-1.04-.38-1.98-1.22-.73-.65-1.23-1.46-1.37-1.7-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.15.16-.25.25-.41.08-.17.04-.31-.02-.43-.06-.13-.55-1.33-.76-1.82-.2-.48-.4-.41-.55-.42h-.47a.9.9 0 0 0-.66.31c-.22.25-.86.85-.86 2.06 0 1.22.88 2.39 1 2.56.12.16 1.74 2.65 4.2 3.72 1.56.67 2.17.73 2.96.61.48-.07 1.46-.6 1.67-1.17.2-.58.2-1.07.14-1.17-.06-.1-.22-.17-.47-.29Z"/></svg>';

    function send(channel) {
      if (preview) return wait(500);
      var hp = compose.querySelector('[name="website"]');
      return fetch(cfg.endpoint, {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'omit',
        body: JSON.stringify({
          name: lead.name, phone: lead.phone || '', email: lead.email || '', interest: lead.interest || '', message: lead.message || '',
          consent: lead.consent ? 1 : 0, channel: channel, website: hp ? hp.value : '',
          page: location.href.split('#')[0], t: startedAt ? Date.now() - startedAt : 0
        })
      }).then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
        .then(function (d) { if (!d || !d.ok) { var e = new Error((d && d.error) || ''); e.server = true; throw e; } return d; });
    }
    function track(ev, p) {
      if (preview) return;
      if (window.dataLayer) window.dataLayer.push(Object.assign({ event: ev }, p || {}));
      if (typeof window.gtag === 'function') window.gtag('event', ev === 'kattuy_lead' ? 'generate_lead' : 'contact', { method: (p && p.channel) || 'kattuy_leads' });
    }

    var phoneOk = function (v) { return String(v).replace(/\D/g, '').length >= 7 ? '' : 'Mmm, ese número parece incompleto 🤔 ¿Me lo escribes de nuevo con todos los dígitos?'; };
    var emailOk = function (v) { return v === '__skip' || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? '' : 'Creo que a ese correo le falta algo. ¿Lo revisas?'; };
    var nameOk = function (v) { return String(v).trim().length >= 2 ? '' : '¿Me dices tu nombre, por favor?'; };

    function flow() {
      var hasWa = !!cfg.wa, hasForm = cfg.form !== false;
      return say('¡Hola! 👋 Soy ' + esc(cfg.bot || 'Kattuy') + ', el asistente de ' + esc(cfg.brand || cfg.site || 'la empresa') + '.')
        .then(function () { return say(esc(cfg.greeting || '¿En qué te puedo ayudar hoy?')); })
        .then(function () {
          var chips = (cfg.interests || []).map(function (i) { return { label: i }; });
          return ask({ chips: chips, placeholder: chips.length ? 'O cuéntame con tus palabras…' : 'Cuéntame qué necesitas…' });
        })
        .then(function (v) { lead.interest = v; return say('¡Genial! 🙌 Te ayudo con eso.'); })
        .then(function () { return say('¿Cómo te llamas?'); })
        .then(function () { return ask({ placeholder: 'Tu nombre', auto: 'name', check: nameOk }); })
        .then(function (v) {
          lead.name = v.trim();
          if (hasWa && hasForm) {
            return say('Mucho gusto, ' + esc(first(lead.name)) + ' 😊 ¿Cómo prefieres seguir?')
              .then(function () {
                return ask({ text: false, chips: [
                  { label: 'Seguir por WhatsApp', value: 'wa', cls: 'ktl-chip--wa' },
                  { label: 'Que me contacten', value: 'form' }
                ] });
              });
          }
          return hasWa ? 'wa' : 'form';
        })
        .then(function (mode) { return mode === 'wa' ? viaWhatsApp() : viaForm(); });
    }

    function viaWhatsApp() {
      return say('Perfecto. Te dejo WhatsApp con tu mensaje listo, solo tienes que enviarlo.')
        .then(function () {
          send('whatsapp').catch(function () {});
          track('kattuy_whatsapp_click', { channel: 'whatsapp' });
          card('<a class="ktl-btn ktl-btn--wa" href="' + esc(waLink()) + '" target="_blank" rel="noopener">' + WA + '<span>Abrir WhatsApp</span></a>');
          return say('Te respondemos por ahí. ¡Gracias por escribirnos! 💙');
        })
        .then(done);
    }

    function viaForm() {
      return say('Mucho gusto, ' + esc(first(lead.name)) + '. ¿A qué número de WhatsApp te escribimos?')
        .then(function () { return ask({ type: 'tel', placeholder: 'Ej.: 099 123 4567', auto: 'tel', check: phoneOk }); })
        .then(function (v) {
          lead.phone = v.trim();
          if (!cfg.askEmail) return;
          return say('¿Y tu correo? Es opcional.')
            .then(function () { return ask({ type: 'email', placeholder: 'tucorreo@ejemplo.com', auto: 'email', check: emailOk, chips: [{ label: 'Prefiero no darlo', value: '__skip', cls: 'ktl-chip--ghost' }] }); })
            .then(function (e) { if (e !== '__skip') lead.email = e.trim(); });
        })
        .then(function () {
          if (!cfg.askMessage) return;
          return say('¿Quieres contarnos algo más? Así llegamos mejor preparados.')
            .then(function () { return ask({ placeholder: 'Escribe tu mensaje…', chips: [{ label: 'No, eso es todo', value: '__skip', cls: 'ktl-chip--ghost' }] }); })
            .then(function (m) { if (m !== '__skip') lead.message = m; });
        })
        .then(function () {
          var priv = cfg.privacy ? ' (<a href="' + esc(cfg.privacy) + '" target="_blank" rel="noopener">privacidad</a>)' : '';
          return say('Último paso: ¿aceptas que ' + esc(cfg.brand || 'nuestro equipo') + ' te contacte con estos datos?' + priv);
        })
        .then(function () {
          return ask({ text: false, chips: [{ label: 'Sí, acepto', value: 'yes' }, { label: 'No, gracias', value: 'no', cls: 'ktl-chip--ghost' }] });
        })
        .then(function (c) {
          if (c !== 'yes') {
            return say('Entendido, no guardo nada. Si cambias de idea, aquí estaré 😊').then(function () {
              if (cfg.wa) card('<a class="ktl-btn ktl-btn--wa" href="' + esc(waLink()) + '" target="_blank" rel="noopener">' + WA + '<span>Escribir por WhatsApp</span></a>');
            }).then(done);
          }
          lead.consent = true;
          return say('Un segundo, le paso tus datos al equipo…')
            .then(function () { return send('form'); })
            .then(function () {
              track('kattuy_lead', { lead_interest: lead.interest, channel: 'chat' });
              return say('¡Listo, ' + esc(first(lead.name)) + '! ✅ Ya tenemos tus datos. Te escribimos muy pronto.');
            })
            .then(function () {
              if (cfg.wa) {
                return say('Si quieres adelantar, también puedes escribirnos ahora:').then(function () {
                  card('<a class="ktl-btn ktl-btn--wa" href="' + esc(waLink()) + '" target="_blank" rel="noopener">' + WA + '<span>Seguir por WhatsApp</span></a>');
                });
              }
            })
            .then(done, function (err) {
              if (err === 'stop') throw err;
              return say('Uy, no pude enviar tus datos 😕' + (err && err.server && err.message ? ' ' + esc(err.message) : '') + (cfg.wa ? ' Escríbenos por WhatsApp y te atendemos enseguida:' : ' Intenta de nuevo en un momento.'))
                .then(function () { if (cfg.wa) card('<a class="ktl-btn ktl-btn--wa" href="' + esc(waLink()) + '" target="_blank" rel="noopener">' + WA + '<span>Abrir WhatsApp</span></a>'); })
                .then(done);
            });
        });
    }
    function done() { return ask({ text: false, chips: [{ label: 'Empezar de nuevo', value: 'restart', cls: 'ktl-chip--ghost' }] }).then(function () { restart(); }); }

    function start() {
      started = true; startedAt = Date.now();
      lead = {};
      flow().catch(function () {});
    }
    function restart() {
      run++; waiting = null; chat.innerHTML = ''; quick.innerHTML = '';
      input.disabled = true; sendBtn.disabled = true;
      start();
    }

    function setOpen(v) {
      root.classList.toggle('is-open', v);
      fab.setAttribute('aria-expanded', v ? 'true' : 'false');
      fab.setAttribute('aria-label', v ? 'Cerrar chat' : 'Abrir chat');
      if (v) {
        hideBubble();
        if (!started) start();
        else if (!input.disabled && !preview && window.matchMedia('(min-width: 481px)').matches) setTimeout(function () { input.focus(); }, 250);
      }
    }
    function hideBubble() {
      if (bubble) bubble.hidden = true;
      if (!preview) { try { sessionStorage.setItem('ktl_bubble', '1'); } catch (e) {} }
    }

    fab.addEventListener('click', function () { setOpen(!root.classList.contains('is-open')); });
    root.addEventListener('click', function (e) {
      if (e.target.closest('[data-ktl-close]')) setOpen(false);
      if (e.target.closest('[data-ktl-restart]')) restart();
      if (e.target.closest('[data-ktl-bubble-close]')) { e.stopPropagation(); hideBubble(); return; }
      if (e.target.closest('[data-ktl-bubble]')) setOpen(true);
      if (preview && e.target.closest('a[href^="https://wa.me"]')) e.preventDefault();
    });

    if (!preview) {
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('is-open')) { setOpen(false); fab.focus(); } });
      document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[href$="#kattuy-leads"]');
        if (a) { e.preventDefault(); e.stopPropagation(); setOpen(true); return; }
        if (root.classList.contains('is-open') && !root.contains(e.target)) setOpen(false);
      }, true);
      var seen = false;
      try { seen = sessionStorage.getItem('ktl_bubble') === '1'; } catch (e) {}
      if (bubble && cfg.delay > 0 && !seen) {
        setTimeout(function () {
          if (root.classList.contains('is-open')) return;
          bubble.hidden = false; ding('hello');
          root.classList.add('is-waving'); setTimeout(function () { root.classList.remove('is-waving'); }, 1600);
        }, cfg.delay * 1000);
      }
    } else {
      start();
    }

    return {
      restart: restart,
      setConfig: function (c) { cfg = Object.assign({}, c, { preview: preview }); restart(); },
      open: setOpen
    };
  }

  // Igual que ktl_tone() en PHP: texto legible sobre el color principal.
  function tone(el, hex) {
    var m = String(hex || '').replace('#', '');
    if (m.length === 3) m = m.replace(/./g, '$&$&');
    if (!/^[0-9a-f]{6}$/i.test(m)) return;
    var c = [0, 2, 4].map(function (i) { return parseInt(m.substr(i, 2), 16); });
    var l = c.map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
    var lum = 0.2126 * l[0] + 0.7152 * l[1] + 0.0722 * l[2], d = [12, 27, 42], k = lum > 0.6 ? 0.4 : 0.6;
    var ink = lum <= 0.35 ? '#' + m : '#' + c.map(function (v, i) { return ('0' + Math.round(v * k + d[i] * (1 - k)).toString(16)).slice(-2); }).join('');
    el.style.setProperty('--ktl-on', lum <= 0.35 ? '#ffffff' : '#0c1b2a');
    el.style.setProperty('--ktl-acc-ink', ink);
  }

  window.KattuyLeads = { mount: mount, tone: tone };

  var root = document.querySelector('[data-ktl]:not(.ktl--preview)');
  if (root && window.KTL) mount(root, window.KTL);
})();
