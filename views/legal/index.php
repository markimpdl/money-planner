<?php
// =============================================================
// OrtoFin — Termos de Uso / Política de Privacidade
// Variáveis: $doc, $tabs, $sections, $docTitle, $docIntro, $tocLabel,
// $updatedAt, $isGuest
// Os corpos das seções são HTML fixo dos arquivos de idioma (sem dado do usuário).
// =============================================================
$publicNav = $isGuest
    ? '<a href="' . APP_URL . '/register.php" style="font-size:15px">' . e(__t('auth.register')) . '</a>'
    : '';
require ROOT_PATH . '/views/layouts/public_header.php';
?>
<div class="lg">
  <nav class="tabs lg-tabs" aria-label="<?= e(__t('legal.doc_tabs')) ?>">
    <?php foreach ($tabs as $key => $t): ?>
      <a href="<?= e($t['url']) ?>"<?= $key === $doc ? ' class="on" aria-current="page"' : '' ?>><?= e($t['label']) ?></a>
    <?php endforeach; ?>
  </nav>

  <div class="lgrid">
    <nav class="toc" aria-label="<?= e($tocLabel) ?>">
      <p class="toc-h"><?= e(__t('legal.toc')) ?></p>
      <?php foreach ($sections as $s): ?>
        <a href="#<?= e($s['id']) ?>"><?= e($s['title']) ?></a>
      <?php endforeach; ?>
    </nav>

    <article class="lg-doc">
      <h1><?= e($docTitle) ?></h1>
      <p class="muted lg-upd"><?= e(__t('legal.updated', ['date' => $updatedAt])) ?></p>
      <p class="lg-intro"><?= e($docIntro) ?></p>

      <?php foreach ($sections as $s): ?>
        <section id="<?= e($s['id']) ?>" aria-labelledby="<?= e($s['id']) ?>-h">
          <h2 id="<?= e($s['id']) ?>-h"><?= e($s['title']) ?></h2>
          <?= $s['body'] ?>
        </section>
      <?php endforeach; ?>

      <p class="lg-foot"><?= e(__t('legal.disclaimer')) ?></p>
    </article>
  </div>
</div>
<?php require ROOT_PATH . '/views/layouts/public_footer.php'; ?>
