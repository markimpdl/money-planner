/* =============================================================
   OrtoFin — comportamento comum das páginas (sem dependências)
   ============================================================= */
(function () {
  'use strict';

  var root = document.documentElement;
  var base = (document.querySelector('link[rel=manifest]') || {}).href;
  base = base ? base.replace(/\/manifest\.webmanifest.*$/, '') : '';

  // ── Tema ─────────────────────────────────────────────────────
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-theme-toggle]');
    if (!btn) return;
    var next = root.classList.contains('t-dark') ? 'light' : 'dark';
    root.classList.remove('t-light', 't-dark');
    root.classList.add('t-' + next);
    root.dataset.themePref = next;
    fetch(base + '/theme.php?mode=' + next, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
      .catch(function () {});
  });

  // Tema "do sistema" acompanha a troca do aparelho com a página aberta.
  if (window.matchMedia) {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function (e) {
      if (root.dataset.themePref !== 'system') return;
      root.classList.remove('t-light', 't-dark');
      root.classList.add(e.matches ? 't-dark' : 't-light');
    });
  }

  // No celular o menu vira faixa horizontal: mostra o item atual.
  var navOn = document.querySelector('.sb a.nv.on');
  if (navOn && window.matchMedia('(max-width: 860px)').matches) {
    navOn.scrollIntoView({ block: 'nearest', inline: 'center' });
  }

  // ── Fechar avisos ───────────────────────────────────────────
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-dismiss]');
    if (!btn) return;
    var el = document.querySelector(btn.getAttribute('data-dismiss'));
    if (el) el.remove();
  });

  // ── Confirmação antes de enviar (form[data-confirm]) ────────
  var dlg = document.getElementById('confirmDialog');
  var pendingForm = null;
  document.addEventListener('submit', function (ev) {
    var form = ev.target;
    if (!form.matches('form[data-confirm]') || form.dataset.confirmed === '1') return;
    ev.preventDefault();
    var text = form.getAttribute('data-confirm');
    if (!dlg || typeof dlg.showModal !== 'function') {
      if (window.confirm(text)) { form.dataset.confirmed = '1'; form.submit(); }
      return;
    }
    pendingForm = form;
    dlg.querySelector('#confirmText').textContent = text;
    dlg.showModal();
  }, true);
  if (dlg) {
    dlg.querySelector('[data-confirm-cancel]').addEventListener('click', function () { pendingForm = null; dlg.close(); });
    dlg.querySelector('[data-confirm-ok]').addEventListener('click', function () {
      dlg.close();
      if (pendingForm) { pendingForm.dataset.confirmed = '1'; pendingForm.requestSubmit ? pendingForm.requestSubmit() : pendingForm.submit(); }
    });
  }

  // ── Selects que enviam o formulário ao mudar ────────────────
  document.addEventListener('change', function (ev) {
    var el = ev.target;
    if (el.matches('[data-autosubmit]') && el.form) el.form.submit();
  });

  // ── Mostrar/ocultar bloco (botão com data-toggle="#id") ─────
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-toggle]');
    if (!btn) return;
    var el = document.querySelector(btn.getAttribute('data-toggle'));
    if (!el) return;
    el.classList.toggle('hidden');
    btn.setAttribute('aria-expanded', el.classList.contains('hidden') ? 'false' : 'true');
    if (!el.classList.contains('hidden')) {
      var first = el.querySelector('input:not([type=hidden]),select,textarea');
      if (first) first.focus();
    }
  });

  // ── Abas no cliente ([data-tabs] > [role=tab][aria-controls]) ─
  document.querySelectorAll('[data-tabs]').forEach(function (list) {
    list.addEventListener('click', function (ev) {
      var tab = ev.target.closest('[role=tab]');
      if (!tab) return;
      list.querySelectorAll('[role=tab]').forEach(function (t) {
        var on = t === tab;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.classList.toggle('on', on);
        var panel = document.getElementById(t.getAttribute('aria-controls'));
        if (panel) panel.classList.toggle('hidden', !on);
      });
    });
  });

  // ── Copiar (botão com data-copy="#input") ───────────────────
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-copy]');
    if (!btn) return;
    var src = document.querySelector(btn.getAttribute('data-copy'));
    if (!src) return;
    var text = src.value || src.textContent;
    var done = function () {
      var old = btn.textContent;
      btn.textContent = btn.getAttribute('data-copied') || '✓';
      setTimeout(function () { btn.textContent = old; }, 2000);
    };
    if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, function () {});
    else { src.select && src.select(); document.execCommand('copy'); done(); }
  });

  // ── Toast de desfazer: contagem de 10 s ─────────────────────
  var toast = document.getElementById('undoToast');
  if (toast) {
    var left = parseInt(toast.getAttribute('data-seconds'), 10) || 10;
    var out = toast.querySelector('[data-undo-seconds]');
    var timer = setInterval(function () {
      left -= 1;
      if (out) out.textContent = String(Math.max(left, 0));
      if (left <= 0) { clearInterval(timer); toast.remove(); }
    }, 1000);
  }

  // ── Service worker ──────────────────────────────────────────
  if ('serviceWorker' in navigator && location.protocol !== 'file:') {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(base + '/sw.js', { scope: base + '/' }).catch(function () {});
    });
  }

  // ── Instalação do app (PWA) ─────────────────────────────────
  var sheet = document.getElementById('pwaSheet');
  var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  var deferred = null;
  var store = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  };
  var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.MSStream;
  var isPhone = window.matchMedia('(max-width: 860px)').matches;
  var installBtns = document.querySelectorAll('[data-pwa-install]');

  function showSheet(ios) {
    if (!sheet) return;
    sheet.querySelector('[data-pwa-android]').classList.toggle('hidden', ios);
    sheet.querySelector('[data-pwa-ios]').classList.toggle('hidden', !ios);
    sheet.classList.remove('hidden');
  }
  function later() {
    if (sheet) sheet.classList.add('hidden');
    store.set('mp_pwa_later', '1');
    installBtns.forEach(function (b) { b.classList.remove('hidden'); });
  }

  if (!standalone) {
    window.addEventListener('beforeinstallprompt', function (e) {
      e.preventDefault();
      deferred = e;
      if (store.get('mp_pwa_later') === '1' || !isPhone) {
        installBtns.forEach(function (b) { b.classList.remove('hidden'); });
      } else {
        showSheet(false);
      }
    });
    if (isIos && isPhone) {
      if (store.get('mp_pwa_later') === '1') installBtns.forEach(function (b) { b.classList.remove('hidden'); });
      else showSheet(true);
    }
    document.addEventListener('click', function (ev) {
      if (ev.target.closest('[data-pwa-later]')) later();
      if (ev.target.closest('[data-pwa-install]')) {
        if (deferred) { deferred.prompt(); } else if (isIos) { showSheet(true); }
      }
      if (ev.target.closest('[data-pwa-accept]') && deferred) {
        deferred.prompt();
        deferred.userChoice.finally(function () { deferred = null; if (sheet) sheet.classList.add('hidden'); });
      }
    });
  }

  // Exposto para scripts de página (Orto, checkout).
  window.OrtoFin = {
    base: base,
    csrf: function () { var m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; },
    setCsrf: function (t) { var m = document.querySelector('meta[name=csrf-token]'); if (m && t) m.content = t; }
  };
})();
