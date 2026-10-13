<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<style>
  /* Respostas do consultor: Markdown leve renderizado por assets/js/consultant-md.js */
  .md-body p            { margin: 0 0 .5rem; }
  .md-body ul,
  .md-body ol           { margin: 0 0 .5rem; padding-left: 1.25rem; }
  .md-body li           { margin-bottom: .15rem; }
  .md-body .md-h        { font-weight: 600; margin: .5rem 0 .25rem; }
  .md-body hr           { margin: .5rem 0; }
  .md-body code         { font-size: .85em; }
  .md-body > :last-child{ margin-bottom: 0; }
  .action-card          { max-width: 82%; margin-left: 42px; }
  .action-card th       { font-weight: 500; color: var(--bs-secondary-color); width: 40%; }
</style>

<div class="page-header d-flex justify-content-between align-items-center">
  <div>
    <h4 class="mb-0 fw-bold">
      <i class="bi bi-robot me-2 text-primary"></i><?= __t('consultant.title') ?>
    </h4>
    <p class="text-muted mb-0 small"><?= __t('consultant.subtitle') ?></p>
  </div>
  <form method="POST" action="<?= APP_URL ?>/consultant.php?action=clear">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-sm btn-outline-secondary"
            title="<?= __t('consultant.clear') ?>">
      <i class="bi bi-arrow-counterclockwise me-1"></i><?= __t('consultant.clear') ?>
    </button>
  </form>
</div>

<div class="row justify-content-center">
  <div class="col-lg-8 col-xl-7">

    <!-- ── Área de mensagens ─────────────────────────────────── -->
    <div class="card border-0 shadow-sm mb-3">
      <div id="chatMessages"
           class="card-body p-3 d-flex flex-column gap-3"
           style="min-height:420px; max-height:540px; overflow-y:auto;">

        <?php if (empty($history)): ?>
          <!-- Mensagem de boas-vindas (só aparece antes da 1ª mensagem) -->
          <div class="d-flex align-items-start gap-2">
            <?php echo consultantAvatar(); ?>
            <div class="bg-light rounded-3 px-3 py-2 small" style="max-width:82%">
              <?= __t('consultant.welcome') ?>
            </div>
          </div>
        <?php else: ?>
          <?php foreach ($history as $msg): ?>
            <?php if ($msg['role'] === 'user'): ?>
              <div class="d-flex justify-content-end">
                <div class="bg-primary text-white rounded-3 px-3 py-2 small"
                     style="max-width:82%; white-space:pre-wrap; word-break:break-word">
                  <?= e($msg['content']) ?>
                </div>
              </div>
            <?php else: ?>
              <div class="d-flex align-items-start gap-2">
                <?php echo consultantAvatar(); ?>
                <div class="bg-light rounded-3 px-3 py-2 small md-body"
                     style="max-width:82%; word-break:break-word"><?= e($msg['content']) ?></div>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php endif; ?>

        <!-- Indicador de carregamento (oculto por padrão) -->
        <div id="loadingIndicator" class="d-flex align-items-start gap-2" style="display:none!important">
          <?php echo consultantAvatar(); ?>
          <div class="bg-light rounded-3 px-3 py-2 small d-flex gap-1 align-items-center">
            <span class="spinner-grow spinner-grow-sm text-primary" role="status" style="animation-delay:0s"></span>
            <span class="spinner-grow spinner-grow-sm text-primary" role="status" style="animation-delay:.18s"></span>
            <span class="spinner-grow spinner-grow-sm text-primary" role="status" style="animation-delay:.36s"></span>
          </div>
        </div>

      </div>
    </div>

    <!-- ── Formulário de input ──────────────────────────────── -->
    <div class="card border-0 shadow-sm">
      <div class="card-body p-3">
        <form id="chatForm">
          <input type="hidden" id="csrfToken" value="<?= csrf_token() ?>">
          <div class="d-flex gap-2">
            <input type="text"
                   id="messageInput"
                   class="form-control"
                   placeholder="<?= __t('consultant.placeholder') ?>"
                   maxlength="1000"
                   autocomplete="off"
                   autofocus>
            <button type="submit" id="sendBtn" class="btn btn-primary px-3"
                    title="<?= __t('consultant.send') ?>">
              <i class="bi bi-send-fill"></i>
            </button>
          </div>
        </form>
        <p class="text-muted small mb-0 mt-2">
          <i class="bi bi-info-circle me-1"></i><?= __t('consultant.scope_hint') ?>
        </p>
      </div>
    </div>

  </div>
</div>

<?php
function consultantAvatar(): string {
    return '<div class="flex-shrink-0 bg-primary bg-opacity-10 rounded-circle '
         . 'd-flex align-items-center justify-content-center" style="width:34px;height:34px;min-width:34px">'
         . '<i class="bi bi-robot text-primary" style="font-size:.9rem"></i></div>';
}
?>

<script src="<?= APP_URL ?>/assets/js/consultant-md.js?v=<?= filemtime(ROOT_PATH . '/assets/js/consultant-md.js') ?>"></script>
<script>
(function () {
    const SEND_URL    = '<?= APP_URL ?>/consultant.php?action=send';
    const CONFIRM_URL = '<?= APP_URL ?>/consultant.php?action=confirm';
    const CANCEL_URL  = '<?= APP_URL ?>/consultant.php?action=cancel';
    const UNDO_URL    = '<?= APP_URL ?>/undo.php';
    const ERR_MSG     = <?= json_encode(__t('consultant.network_error'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    const T = <?= json_encode([
        'confirm' => __t('consultant.action.confirm'),
        'cancel'  => __t('consultant.action.cancel'),
        'undo'    => __t('undo.button'),
        'undoMsg' => __t('undo.message'),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    const PENDING = <?= json_encode($pendingProposal, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    const form      = document.getElementById('chatForm');
    const input     = document.getElementById('messageInput');
    const sendBtn   = document.getElementById('sendBtn');
    const messages  = document.getElementById('chatMessages');
    const loader    = document.getElementById('loadingIndicator');
    const csrfEl    = document.getElementById('csrfToken');

    // ── helpers ────────────────────────────────────────────────

    function esc(str) {
        return str
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function avatarHtml() {
        return '<div class="flex-shrink-0 bg-primary bg-opacity-10 rounded-circle '
             + 'd-flex align-items-center justify-content-center" style="width:34px;height:34px;min-width:34px">'
             + '<i class="bi bi-robot text-primary" style="font-size:.9rem"></i></div>';
    }

    function appendUser(text) {
        const el = document.createElement('div');
        el.className = 'd-flex justify-content-end';
        el.innerHTML = '<div class="bg-primary text-white rounded-3 px-3 py-2 small" '
                     + 'style="max-width:82%;white-space:pre-wrap;word-break:break-word">'
                     + esc(text) + '</div>';
        messages.insertBefore(el, loader);
        scrollBottom();
    }

    // Markdown leve → HTML seguro (o renderizador escapa tudo antes de formatar).
    function renderMd(text) {
        return (typeof window.renderMarkdownLite === 'function')
            ? window.renderMarkdownLite(text)
            : esc(text).replace(/\n/g, '<br>');
    }

    function appendAssistant(text) {
        const el = document.createElement('div');
        el.className = 'd-flex align-items-start gap-2';
        el.innerHTML = avatarHtml()
                     + '<div class="bg-light rounded-3 px-3 py-2 small md-body" '
                     + 'style="max-width:82%;word-break:break-word">'
                     + renderMd(text) + '</div>';
        messages.insertBefore(el, loader);
        scrollBottom();
    }

    function scrollBottom() {
        messages.scrollTop = messages.scrollHeight;
    }

    function setLoading(on) {
        loader.style.setProperty('display', on ? 'flex' : 'none', 'important');
        sendBtn.disabled = on;
        input.disabled   = on;
        if (on) scrollBottom();
    }

    // ── ações: card de preview, confirmação e desfazer ─────────
    // Todo dado vindo do servidor entra via textContent (nunca innerHTML).

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function disableOpenCards() {
        document.querySelectorAll('.action-card button, .action-card input').forEach(function (b) {
            b.disabled = true;
        });
    }

    function appendProposal(p) {
        disableOpenCards();

        const card = el('div', 'card border-primary border-opacity-50 shadow-sm action-card');
        const body = el('div', 'card-body p-3 small');
        body.appendChild(el('div', 'fw-semibold mb-2', p.title));

        if (p.rows && p.rows.length) {
            const table = el('table', 'table table-sm mb-2');
            const tbody = el('tbody');
            p.rows.forEach(function (r) {
                const tr = el('tr');
                tr.appendChild(el('th', '', r[0]));
                tr.appendChild(el('td', '', r[1]));
                tbody.appendChild(tr);
            });
            table.appendChild(tbody);
            body.appendChild(table);
        }

        if (p.kind === 'choose') {
            const name = 'choice_' + p.token;
            p.candidates.forEach(function (c, i) {
                const wrap  = el('div', 'form-check');
                const radio = el('input', 'form-check-input');
                radio.type = 'radio';
                radio.name = name;
                radio.value = c.id;
                radio.id = name + '_' + i;
                const label = el('label', 'form-check-label', c.label);
                label.htmlFor = radio.id;
                wrap.appendChild(radio);
                wrap.appendChild(label);
                body.appendChild(wrap);
            });
        }

        if (p.warning) body.appendChild(el('div', 'alert alert-warning py-1 px-2 my-2', p.warning));

        const actions = el('div', 'd-flex gap-2 mt-2');
        const isDelete = p.kind !== 'create';
        const ok  = el('button', 'btn btn-sm ' + (isDelete ? 'btn-danger' : 'btn-primary'), T.confirm);
        const no  = el('button', 'btn btn-sm btn-outline-secondary', T.cancel);
        ok.type = no.type = 'button';

        ok.addEventListener('click', function () {
            const extra = { token: p.token };
            if (p.kind === 'choose') {
                const picked = card.querySelector('input[type=radio]:checked');
                if (!picked) return;
                extra.choice = picked.value;
            }
            post(CONFIRM_URL, extra);
        });
        no.addEventListener('click', function () { post(CANCEL_URL, {}); });

        actions.appendChild(ok);
        actions.appendChild(no);
        body.appendChild(actions);
        card.appendChild(body);
        messages.insertBefore(card, loader);
        scrollBottom();
    }

    // Botão de desfazer (janela de 10s do /undo.php), mesmo padrão do toast global.
    function appendUndo(auditId) {
        const f = el('form', 'action-card d-flex align-items-center gap-2 small text-muted');
        f.method = 'POST';
        f.action = UNDO_URL;
        const csrf = el('input'); csrf.type = 'hidden'; csrf.name = 'csrf_token';
        const aid  = el('input'); aid.type  = 'hidden'; aid.name  = 'audit_id'; aid.value = auditId;
        let left = 10;
        const msg = el('span', '', T.undoMsg + ' (' + left + 's)');
        const btn = el('button', 'btn btn-sm btn-outline-warning', T.undo);
        btn.type = 'submit';
        f.append(csrf, aid, msg, btn);
        f.addEventListener('submit', function () { csrf.value = csrfEl.value; });
        messages.insertBefore(f, loader);
        scrollBottom();

        const timer = setInterval(function () {
            left--;
            msg.textContent = T.undoMsg + ' (' + left + 's)';
            if (left <= 0) { clearInterval(timer); f.remove(); }
        }, 1000);
    }

    function handleResponse(data) {
        // Atualiza o token CSRF para a próxima requisição
        if (data.csrf) csrfEl.value = data.csrf;
        if (data.reply) appendAssistant(data.reply);
        if (data.proposal) appendProposal(data.proposal);
        if (data.audit_id) appendUndo(data.audit_id);
    }

    async function post(url, fields) {
        disableOpenCards();
        setLoading(true);
        try {
            const body = new FormData();
            Object.keys(fields).forEach(function (k) { body.append(k, fields[k]); });
            body.append('csrf_token', csrfEl.value);

            const res = await fetch(url, { method: 'POST', body });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            handleResponse(await res.json());
            return true;
        } catch (_) {
            appendAssistant(ERR_MSG);
            return false;
        } finally {
            setLoading(false);
            input.focus();
        }
    }

    // ── submit ─────────────────────────────────────────────────

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const text = input.value.trim();
        if (!text) return;

        if (window.gtag) gtag('event', 'run_consultant_started');

        appendUser(text);
        input.value = '';
        const ok = await post(SEND_URL, { message: text });

        if (ok && window.gtag) gtag('event', 'run_consultant_completed');
    });

    // Histórico vindo do servidor chega escapado como texto; renderiza o Markdown.
    document.querySelectorAll('#chatMessages .md-body').forEach(function (el) {
        el.innerHTML = renderMd(el.textContent);
    });

    // Proposta ainda aberta na sessão: redesenha o card após recarregar a página.
    if (PENDING) appendProposal(PENDING);

    // Rola para o fim ao carregar (histórico existente)
    scrollBottom();
})();
</script>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
