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
    const SEND_URL  = '<?= APP_URL ?>/consultant.php?action=send';
    const ERR_MSG   = '<?= addslashes(__t('consultant.network_error')) ?>';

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

    // ── submit ─────────────────────────────────────────────────

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const text = input.value.trim();
        if (!text) return;

        if (window.gtag) gtag('event', 'run_consultant_started');

        appendUser(text);
        input.value = '';
        setLoading(true);

        try {
            const body = new FormData();
            body.append('message',    text);
            body.append('csrf_token', csrfEl.value);

            const res  = await fetch(SEND_URL, { method: 'POST', body });

            if (!res.ok) throw new Error('HTTP ' + res.status);

            const data = await res.json();

            // Atualiza o token CSRF para a próxima requisição
            if (data.csrf) csrfEl.value = data.csrf;

            if (data.reply) appendAssistant(data.reply);

            if (window.gtag) gtag('event', 'run_consultant_completed');

        } catch (_) {
            appendAssistant(ERR_MSG);
        } finally {
            setLoading(false);
            input.focus();
        }
    });

    // Histórico vindo do servidor chega escapado como texto; renderiza o Markdown.
    document.querySelectorAll('#chatMessages .md-body').forEach(function (el) {
        el.innerHTML = renderMd(el.textContent);
    });

    // Rola para o fim ao carregar (histórico existente)
    scrollBottom();
})();
</script>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
