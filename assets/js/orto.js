/* =============================================================
   OrtoFin — Orto (assistente): conversa, cartão de confirmação,
   desfazer em 10 s e fila offline das confirmações.

   Fila offline: se a rede cair ao clicar Confirmar, o pedido vai
   para o IndexedDB e é reenviado quando a conexão volta (evento
   `online`, mensagem {type:'orto-flush'} do service worker via
   Background Sync 'orto-queue', ou ao abrir a página). Cada
   confirmação leva um `cid` único: o servidor ignora repetidos.
   Todo dado do servidor entra por textContent; o Markdown passa
   pelo renderMarkdownLite, que escapa antes de formatar.
   ============================================================= */
document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  var cfgEl = document.getElementById('ortoCfg');
  if (!cfgEl) return;
  var CFG = JSON.parse(cfgEl.textContent);
  var T = CFG.t;

  var log = document.getElementById('ortoLog');
  var scroller = document.getElementById('ortoScroll');
  var typing = document.getElementById('ortoTyping');
  var form = document.getElementById('ortoForm');
  var input = document.getElementById('ortoMsg');
  var sendBtn = document.getElementById('ortoSend');
  var side = document.getElementById('ortoSide');
  var busy = false;

  // ── CSRF (meta do layout; app.js expõe OrtoFin.csrf/setCsrf) ──
  function csrf() {
    if (window.OrtoFin) return window.OrtoFin.csrf();
    var m = document.querySelector('meta[name=csrf-token]');
    return m ? m.content : '';
  }
  function setCsrf(t) {
    if (!t) return;
    if (window.OrtoFin) window.OrtoFin.setCsrf(t);
    document.querySelectorAll('input[name=csrf_token]').forEach(function (i) { i.value = t; });
  }
  function freshToken() {
    return fetch(CFG.urls.token, { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(function (d) { setCsrf(d.csrf); return d.csrf; });
  }

  // ── DOM helpers ──────────────────────────────────────────────
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined && text !== null) n.textContent = text;
    return n;
  }
  function md(text) {
    return typeof window.renderMarkdownLite === 'function'
      ? window.renderMarkdownLite(text)
      : String(text).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; });
  }
  function toBottom() { scroller.scrollTop = scroller.scrollHeight; }
  function add(node) { log.insertBefore(node, typing); toBottom(); return node; }
  function clearOptions() { log.querySelectorAll('.orto-opts').forEach(function (o) { o.remove(); }); }

  function addUser(text) { add(el('div', 'msg me', text)); }
  function addOrto(text, extraCls) {
    var m = el('div', 'msg orto' + (extraCls ? ' ' + extraCls : ''));
    var body = el('div', 'md');
    body.innerHTML = md(text);
    m.appendChild(body);
    return add(m);
  }

  function setBusy(on) {
    busy = on;
    typing.classList.toggle('hidden', !on);
    sendBtn.disabled = on;
    if (on) toBottom();
  }

  // ── Opções clicáveis (o que falta: moeda, categoria…) ────────
  function addOptions(msgEl, options) {
    if (!options || !options.length || !msgEl) return;
    var wrap = el('div', 'orto-opts');
    wrap.setAttribute('role', 'group');
    wrap.setAttribute('aria-label', T.options);
    options.forEach(function (o) {
      var b = el('button', 'chip', o);
      b.type = 'button';
      b.setAttribute('data-say', o);
      wrap.appendChild(b);
    });
    msgEl.appendChild(wrap);
    toBottom();
  }

  // ── Cartão de confirmação ────────────────────────────────────
  function closeOpenCards(status) {
    log.querySelectorAll('.ocard[data-open]').forEach(function (c) { setCardStatus(c, status); });
  }
  function setCardStatus(card, text) {
    card.removeAttribute('data-open');
    var acts = card.querySelector('.acts');
    if (acts) acts.remove();
    card.querySelectorAll('input').forEach(function (i) { i.disabled = true; });
    var st = card.querySelector('.st') || card.appendChild(el('p', 'st'));
    st.textContent = text || '';
    if (!text) st.remove();
  }

  function addProposal(msgEl, p) {
    closeOpenCards('');
    var card = el('div', 'ocard');
    card.setAttribute('data-open', '');
    card.setAttribute('data-token', p.token);
    card.appendChild(el('p', 'ttl', p.title));

    (p.rows || []).forEach(function (r) {
      var row = el('div', 'kv');
      row.appendChild(el('span', '', r[0]));
      row.appendChild(el('span', 'num', r[1]));
      card.appendChild(row);
    });

    if (p.kind === 'choose') {
      var pick = el('div', 'pick');
      (p.candidates || []).forEach(function (c, i) {
        var lab = el('label', 'chk');
        var radio = el('input');
        radio.type = 'radio';
        radio.name = 'choice_' + p.token;
        radio.value = c.id;
        if (i === 0) radio.required = true;
        lab.appendChild(radio);
        lab.appendChild(el('span', '', c.label));
        pick.appendChild(lab);
      });
      card.appendChild(pick);
    }

    if (p.warning) card.appendChild(el('p', 'notice', p.warning));

    var acts = el('div', 'acts');
    var ok = el('button', 'bp', p.confirm_label || T.confirm);
    var no = el('button', 'bs', T.cancel);
    ok.type = no.type = 'button';
    ok.addEventListener('click', function () {
      var fields = { token: p.token };
      if (p.kind === 'choose') {
        var picked = card.querySelector('input[type=radio]:checked');
        if (!picked) { card.querySelector('input[type=radio]').focus(); return; }
        fields.choice = picked.value;
      }
      confirmCard(card, fields);
    });
    no.addEventListener('click', function () {
      if (busy) return;
      setCardStatus(card, T.cancelled);
      post(CFG.urls.cancel, {}).then(handle).catch(netError);
    });
    acts.appendChild(ok);
    acts.appendChild(no);
    card.appendChild(acts);

    (msgEl || addOrto('')).appendChild(card);
    toBottom();
    return card;
  }

  // ── Desfazer (janela de 10 s do /undo.php) ───────────────────
  function addUndo(msgEl, auditId) {
    var f = el('form');
    f.method = 'post';
    f.action = CFG.urls.undo;
    var tok = el('input'); tok.type = 'hidden'; tok.name = 'csrf_token';
    var aid = el('input'); aid.type = 'hidden'; aid.name = 'audit_id'; aid.value = auditId;
    var left = 10;
    var btn = el('button', 'bs', T.undoUntil.replace(':s', left));
    btn.type = 'submit';
    f.append(tok, aid, btn);
    f.addEventListener('submit', function () { tok.value = csrf(); });
    msgEl.appendChild(f);
    toBottom();
    var timer = setInterval(function () {
      left -= 1;
      btn.textContent = T.undoUntil.replace(':s', left);
      if (left <= 0) { clearInterval(timer); f.remove(); }
    }, 1000);
  }

  // ── Resposta do servidor ─────────────────────────────────────
  function updateSide(html) {
    if (!html || !side) return;
    side.innerHTML = html; // HTML montado no servidor com e() em todo dado
    var big = side.querySelector('[data-orto-sobra]');
    var mini = document.querySelector('.orto-mini [data-orto-sobra]');
    if (big && mini) {
      mini.textContent = big.textContent;
      mini.classList.toggle('neg', big.classList.contains('neg'));
    }
  }

  function handle(data) {
    if (!data) return;
    if (data.csrf) setCsrf(data.csrf);
    var m = null;
    if (data.reply) m = addOrto(data.reply);
    if (data.proposal) addProposal(m, data.proposal);
    if (data.options && data.options.length) addOptions(m, data.options);
    if (data.audit_id && m) addUndo(m, data.audit_id);
    if (data.side_html) updateSide(data.side_html);
  }

  // ── Rede ─────────────────────────────────────────────────────
  function NetError() { this.offline = true; }

  function rawPost(url, fields) {
    var body = new FormData();
    Object.keys(fields).forEach(function (k) { body.append(k, fields[k]); });
    body.append('csrf_token', csrf());
    return fetch(url, { method: 'POST', body: body, credentials: 'same-origin' })
      .catch(function () { throw new NetError(); });
  }

  // Um 403 quase sempre é token CSRF velho (rotaciona a cada POST): busca outro e tenta uma vez.
  function post(url, fields) {
    setBusy(true);
    return rawPost(url, fields)
      .then(function (res) {
        if (res.status === 403) return freshToken().then(function () { return rawPost(url, fields); });
        return res;
      })
      .then(function (res) {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
      })
      .finally(function () { setBusy(false); });
  }

  function netError(err) { addOrto(err instanceof NetError ? T.error : T.apiError, 'err'); }

  function say(text) {
    text = (text || '').trim();
    if (!text || busy) return;
    clearOptions();
    addUser(text);
    input.value = '';
    if (window.gtag) window.gtag('event', 'run_consultant_started');
    post(CFG.urls.send, { message: text })
      .then(function (d) {
        handle(d);
        if (window.gtag) window.gtag('event', 'run_consultant_completed');
      })
      .catch(netError)
      .finally(function () { input.focus(); });
  }

  // ── Confirmar (com fila offline) ─────────────────────────────
  function newCid() {
    if (window.crypto && crypto.randomUUID) return crypto.randomUUID().replace(/-/g, '');
    var a = new Uint8Array(16);
    (window.crypto || window.msCrypto).getRandomValues(a);
    return Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
  }

  function confirmCard(card, fields) {
    if (busy) return;
    fields.cid = card.getAttribute('data-cid') || newCid();
    card.setAttribute('data-cid', fields.cid);

    if (navigator.onLine === false) { queueCard(card, fields); return; }

    post(CFG.urls.confirm, fields)
      .then(function (d) {
        setCardStatus(card, d.saved ? T.confirmed : '');
        handle(d);
      })
      .catch(function (err) {
        if (err instanceof NetError) queueCard(card, fields);
        else netError(err);
      });
  }

  function queueCard(card, fields) {
    queue.put({ cid: fields.cid, token: fields.token, choice: fields.choice || '', at: Date.now() })
      .then(function () {
        setCardStatus(card, T.queuedSt);
        card.setAttribute('data-queued', '');
        addOrto(T.queued);
        if ('serviceWorker' in navigator && window.SyncManager) {
          navigator.serviceWorker.ready
            .then(function (reg) { return reg.sync && reg.sync.register('orto-queue'); })
            .catch(function () {});
        }
      })
      .catch(netError);
  }

  // Fila no IndexedDB (uma store, chave = cid).
  var queue = (function () {
    var dbp = null;
    function open() {
      if (dbp) return dbp;
      dbp = new Promise(function (resolve, reject) {
        if (!window.indexedDB) { reject(new Error('no idb')); return; }
        var req = indexedDB.open('ortofin', 1);
        req.onupgradeneeded = function () { req.result.createObjectStore('orto-queue', { keyPath: 'cid' }); };
        req.onsuccess = function () { resolve(req.result); };
        req.onerror = function () { reject(req.error); };
      });
      return dbp;
    }
    function tx(mode, fn) {
      return open().then(function (db) {
        return new Promise(function (resolve, reject) {
          var t = db.transaction('orto-queue', mode);
          var r = fn(t.objectStore('orto-queue'));
          t.oncomplete = function () { resolve(r && r.result); };
          t.onerror = function () { reject(t.error); };
        });
      });
    }
    return {
      put: function (item) { return tx('readwrite', function (s) { return s.put(item); }); },
      del: function (cid) { return tx('readwrite', function (s) { return s.delete(cid); }); },
      all: function () { return tx('readonly', function (s) { return s.getAll(); }); }
    };
  })();

  var flushing = false;
  function flush() {
    if (flushing || navigator.onLine === false) return;
    flushing = true;
    var sent = 0;
    queue.all()
      .then(function (items) {
        items = (items || []).sort(function (a, b) { return a.at - b.at; });
        // Em série: cada POST gasta o token CSRF, então busca um novo antes de cada um.
        return items.reduce(function (chain, item) {
          return chain.then(function () {
            return freshToken()
              .then(function () {
                var f = { token: item.token, cid: item.cid };
                if (item.choice) f.choice = item.choice;
                return rawPost(CFG.urls.confirm, f);
              })
              .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
              })
              .then(function (d) {
                return queue.del(item.cid).then(function () {
                  if (!sent) addOrto(T.queueSent);
                  sent++;
                  var card = log.querySelector('.ocard[data-cid="' + item.cid + '"]') ||
                             log.querySelector('.ocard[data-token="' + item.token + '"]');
                  if (card) { card.removeAttribute('data-queued'); setCardStatus(card, d.saved ? T.confirmed : ''); }
                  handle(d);
                });
              });
          });
        }, Promise.resolve());
      })
      .catch(function () { /* continua guardado; tenta de novo no próximo gatilho */ })
      .finally(function () { flushing = false; });
  }

  window.addEventListener('online', flush);
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('message', function (ev) {
      if (ev.data && ev.data.type === 'orto-flush') flush();
    });
  }

  // ── Eventos ──────────────────────────────────────────────────
  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    say(input.value);
  });
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-say]');
    if (b && (log.contains(b) || b.closest('.orto-chips'))) say(b.getAttribute('data-say'));
  });

  // ── Estado inicial ───────────────────────────────────────────
  log.querySelectorAll('[data-md]').forEach(function (n) { n.innerHTML = md(n.textContent); });
  var last = log.querySelector('.msg.orto[data-last]');
  if (CFG.pending) {
    var card = addProposal(last, CFG.pending);
    // Já guardado na fila antes de recarregar: mostra como pendente de envio.
    queue.all().then(function (items) {
      (items || []).forEach(function (it) {
        if (it.token === CFG.pending.token) {
          card.setAttribute('data-cid', it.cid);
          card.setAttribute('data-queued', '');
          setCardStatus(card, T.queuedSt);
        }
      });
    }).catch(function () {});
  } else if (CFG.options && CFG.options.length) {
    addOptions(last, CFG.options);
  }
  toBottom();
  flush();
});
