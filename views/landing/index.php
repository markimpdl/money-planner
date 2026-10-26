<?php
// =============================================================
// OrtoFin — Landing pública
// Variáveis: $demo, $demoDefault, $closeRows, $closePct, $closeLeftFmt,
// $eur45, $eur45InAed, $featureGroups, $faq
// =============================================================

$publicNav = '<nav class="ld-nav" aria-label="' . e(__t('pub.nav_label')) . '">'
    . '<span class="ld-navlinks">'
    . '<a href="#orto">' . e(__t('pub.nav_orto')) . '</a>'
    . '<a href="#recursos">' . e(__t('pub.nav_features')) . '</a>'
    . '<a href="#duvidas">' . e(__t('pub.nav_faq')) . '</a>'
    . '</span>'
    . '<a href="' . APP_URL . '/login.php">' . e(__t('auth.login')) . '</a>'
    . '</nav>';

require ROOT_PATH . '/views/layouts/public_header.php';

$firstFeature = $featureGroups[0]['items'][0];
?>
<div class="ld">

  <!-- Hero -->
  <section id="topo" class="ld-hero">
    <h1 class="ld-h1 rise"><?= e(__t('landing.h1_1')) ?><br><?= e(__t('landing.h1_2')) ?></h1>
    <div class="ld-col">
      <p class="ld-intro rise d1"><?= e(__t('landing.intro')) ?></p>
      <div class="ld-ctas rise d2">
        <a class="bp ld-btn" href="<?= APP_URL ?>/register.php"><?= e(__t('auth.register')) ?></a>
        <a href="#orto"><?= e(__t('landing.see_orto')) ?></a>
      </div>
    </div>
  </section>

  <!-- Demonstração do Orto -->
  <section id="orto" class="ld-sec" aria-labelledby="demo-h">
    <div class="ld-col">
      <h2 id="demo-h" class="ld-h2"><?= e(__t('landing.demo_h')) ?></h2>
      <p class="ld-sub"><?= e(__t('landing.demo_sub')) ?> <span class="ld-badge"><?= e(__t('landing.demo_badge')) ?></span></p>
    </div>
    <div class="ld-wide ld-demo-w" data-demo data-cur="<?= e($demoDefault) ?>">
      <div class="ld-demo">
        <div class="ld-chat">
          <div class="row" style="gap:10px">
            <span class="ld-av" aria-hidden="true">
              <img class="lg-l" src="<?= asset('assets/brand/mark-light.png') ?>" alt="">
              <img class="lg-d" src="<?= asset('assets/brand/mark-dark.png') ?>" alt="">
            </span>
            <strong>Orto</strong><span class="muted"><?= e(__t('landing.demo_time')) ?></span>
          </div>
          <div class="ld-me"><?= e(__t('landing.demo_msg1')) ?></div>
          <div class="ld-card">
            <p class="ld-card-h"><?= e(__t('landing.demo_card')) ?></p>
            <div class="ld-kv"><span class="muted">Carrefour</span><span><?= e(__t('landing.demo_cat')) ?></span></div>
            <div class="ld-kv"><span class="muted"><?= e(__t('landing.lbl_value')) ?></span><span class="num"><?= e($demo['AED']['spent']) ?></span></div>
            <?php foreach ($demo as $cur => $d): if ($cur === 'AED') continue; ?>
              <div class="ld-kv" data-for="<?= e($cur) ?>"<?= $cur !== $demoDefault ? ' hidden' : '' ?>>
                <span class="muted"><?= e(__t('landing.demo_in_cur', ['cur' => mb_strtolower($d['name'])])) ?></span>
                <span class="num"><?= e($d['spent']) ?></span>
              </div>
            <?php endforeach; ?>
            <p class="ld-ok"><?= e(__t('landing.demo_ok')) ?></p>
          </div>
          <div class="ld-me"><?= e(__t('landing.demo_msg2')) ?></div>
          <?php foreach ($demo as $cur => $d): ?>
            <p class="ld-ans" data-for="<?= e($cur) ?>"<?= $cur !== $demoDefault ? ' hidden' : '' ?>>
              <?= __t('landing.demo_answer', [
                  'cur'  => e(mb_strtolower($d['name'])),
                  'in'   => '<strong class="num">' . e($d['in']) . '</strong>',
                  'out'  => '<strong class="num">' . e($d['out']) . '</strong>',
                  'left' => '<strong class="num">' . e($d['left']) . '</strong>',
              ]) ?>
            </p>
          <?php endforeach; ?>
        </div>
        <div class="ld-curs" role="radiogroup" aria-label="<?= e(__t('landing.demo_group')) ?>">
          <p class="ld-curs-h"><?= e(__t('landing.demo_pick')) ?></p>
          <?php foreach ($demo as $cur => $d): $on = $cur === $demoDefault; ?>
            <button type="button" role="radio" class="ld-crow<?= $on ? ' on' : '' ?>" aria-checked="<?= $on ? 'true' : 'false' ?>" data-pick="<?= e($cur) ?>">
              <span><?= e($d['name']) ?></span><span class="num"><?= e($d['left']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
      <p class="ld-note"><?= e(__t('landing.demo_rates')) ?></p>
    </div>
  </section>

  <!-- Como funciona -->
  <section class="ld-sec" aria-labelledby="como-h">
    <div class="ld-col">
      <h2 id="como-h" class="ld-h2 ld-h2-gap"><?= e(__t('landing.how_h')) ?></h2>

      <p class="ld-step"><?= e(__t('landing.how1')) ?></p>
      <div class="ld-say"><?= e(__t('landing.how1_msg')) ?></div>
      <div class="ld-indent ld-small">
        <p style="margin:0"><?= e(__t('landing.how1_reply', ['amount' => $eur45])) ?></p>
        <div class="row" style="margin-top:10px">
          <span class="ld-pill"><?= e(__t('landing.cat_transport')) ?></span>
          <span class="ld-pill"><?= e(__t('landing.demo_cat')) ?></span>
          <span class="ld-pill"><?= e(__t('landing.cat_leisure')) ?></span>
        </div>
      </div>

      <p class="ld-step ld-step-gap"><?= e(__t('landing.how2')) ?></p>
      <div class="ld-say"><?= e(__t('landing.how2_msg')) ?></div>
      <div class="ld-indent ld-card ld-small" style="max-width:380px">
        <p class="ld-card-h"><?= e(__t('landing.demo_card')) ?></p>
        <div class="ld-kv"><span class="muted"><?= e(__t('landing.lbl_desc')) ?></span><span><?= e(__t('landing.how2_desc')) ?></span></div>
        <div class="ld-kv"><span class="muted"><?= e(__t('landing.lbl_value')) ?></span><span class="num"><?= e($eur45) ?> · <?= e($eur45InAed) ?></span></div>
        <div class="row" style="margin-top:12px" aria-hidden="true">
          <span class="ld-fake-bp"><?= e(__t('landing.confirm')) ?></span>
          <span class="ld-fake-bs"><?= e(__t('landing.cancel')) ?></span>
        </div>
      </div>

      <p class="ld-step ld-step-gap"><?= e(__t('landing.how3')) ?></p>
      <div class="ld-say"><?= e(__t('landing.how3_msg')) ?></div>
    </div>
    <div class="ld-wide" style="max-width:816px">
      <div class="ld-indent ld-card ld-close ld-small">
        <p class="muted" style="margin:0"><?= e(__t('landing.close_head')) ?></p>
        <p class="ld-close-h"><?= e(__t('landing.close_left', ['amount' => $closeLeftFmt, 'pct' => $closePct])) ?></p>
        <table class="ld-tbl">
          <thead><tr>
            <th scope="col"><?= e(__t('landing.close_by_cur')) ?></th>
            <th scope="col" class="r"><?= e(__t('landing.close_orig')) ?></th>
            <th scope="col" class="r"><?= e(__t('landing.close_aed')) ?></th>
          </tr></thead>
          <tbody>
            <?php foreach ($closeRows as $r): ?>
              <tr><td><?= e($r['label']) ?></td><td class="r num"><?= e($r['orig']) ?></td><td class="r num"><?= e($r['aed']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- Recursos -->
  <section id="recursos" class="ld-sec" aria-labelledby="rec-h">
    <div class="ld-wide">
      <h2 id="rec-h" class="ld-h2 ld-h2-gap"><?= e(__t('landing.feat_h')) ?></h2>
      <div class="ld-feats" data-feats>
        <?php foreach ($featureGroups as $g): ?>
          <div>
            <p class="ld-feat-h"><?= e($g['title']) ?></p>
            <ul class="ld-feat-l">
              <?php foreach ($g['items'] as $it): ?>
                <li><button type="button" class="ld-fname" data-desc="<?= e($it['name'] . ': ' . $it['desc']) ?>"><?= e($it['name']) ?></button>
                  <span class="ld-fmob"><?= e($it['desc']) ?></span></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endforeach; ?>
        <p class="ld-fdesc" aria-live="polite" data-feat-desc><?= e($firstFeature['name'] . ': ' . $firstFeature['desc']) ?></p>
      </div>
    </div>
  </section>

  <!-- Integrações -->
  <section class="ld-sec ld-proof" aria-label="<?= e(__t('landing.integr_label')) ?>">
    <div class="ld-wide ld-proof-row">
      <span class="muted" style="font-size:18px"><?= e(__t('landing.integr_from')) ?></span>
      <span class="ld-proof-n">ExchangeRate-API</span>
      <span class="ld-proof-n">CoinGecko</span>
      <span class="ld-proof-n">Banco Central</span>
    </div>
  </section>

  <!-- Dúvidas -->
  <section id="duvidas" class="ld-sec" aria-labelledby="faq-h">
    <div class="ld-wide ld-faq" data-faq>
      <div class="ld-faq-q">
        <h2 id="faq-h" class="ld-faq-h"><?= e(__t('landing.faq_h')) ?></h2>
        <?php foreach ($faq as $i => $f): ?>
          <button type="button" class="ld-fq<?= $i === 0 ? ' on' : '' ?>" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>" aria-controls="faq-a<?= $i ?>" data-faq-i="<?= $i ?>">
            <span class="ld-dot" aria-hidden="true"></span><?= e($f['q']) ?>
          </button>
        <?php endforeach; ?>
      </div>
      <div class="ld-faq-a">
        <?php foreach ($faq as $i => $f): ?>
          <p id="faq-a<?= $i ?>" class="ld-answer" data-faq-a="<?= $i ?>" aria-live="polite"<?= $i !== 0 ? ' hidden' : '' ?>><?= e($f['a']) ?></p>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Chamada final -->
  <section class="ld-cta" aria-labelledby="cta-h">
    <div class="ld-col">
      <h2 id="cta-h" class="ld-cta-h"><?= e(__t('landing.cta')) ?></h2>
      <div class="ld-ctas">
        <a class="bp ld-btn" href="<?= APP_URL ?>/register.php"><?= e(__t('auth.register')) ?></a>
        <a href="<?= APP_URL ?>/login.php"><?= e(__t('pub.have_account')) ?></a>
      </div>
    </div>
  </section>
</div>

<script>
(function () {
  // Demonstração: troca a moeda da conversa (valores de exemplo já renderizados no servidor).
  var demo = document.querySelector('[data-demo]');
  if (demo) {
    demo.querySelectorAll('[data-pick]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var cur = btn.getAttribute('data-pick');
        demo.querySelectorAll('[data-pick]').forEach(function (b) {
          var on = b === btn;
          b.classList.toggle('on', on);
          b.setAttribute('aria-checked', on ? 'true' : 'false');
        });
        demo.querySelectorAll('[data-for]').forEach(function (el) {
          el.hidden = el.getAttribute('data-for') !== cur;
        });
      });
    });
  }

  // Recursos: passar o mouse (ou foco) mostra a descrição ao lado.
  var desc = document.querySelector('[data-feat-desc]');
  document.querySelectorAll('.ld-fname').forEach(function (b) {
    var show = function () { if (desc) desc.textContent = b.getAttribute('data-desc'); };
    b.addEventListener('mouseenter', show);
    b.addEventListener('focus', show);
    b.addEventListener('click', show);
  });

  // Dúvidas: uma resposta por vez.
  var faq = document.querySelector('[data-faq]');
  if (faq) {
    var pick = function (i) {
      faq.querySelectorAll('[data-faq-i]').forEach(function (b) {
        var on = b.getAttribute('data-faq-i') === i;
        b.classList.toggle('on', on);
        b.setAttribute('aria-expanded', on ? 'true' : 'false');
      });
      faq.querySelectorAll('[data-faq-a]').forEach(function (p) {
        p.hidden = p.getAttribute('data-faq-a') !== i;
      });
    };
    faq.querySelectorAll('[data-faq-i]').forEach(function (b) {
      var i = b.getAttribute('data-faq-i');
      b.addEventListener('click', function () { pick(i); });
      b.addEventListener('mouseenter', function () { pick(i); });
      b.addEventListener('focus', function () { pick(i); });
    });
  }
})();
</script>

<?php require ROOT_PATH . '/views/layouts/public_footer.php'; ?>
