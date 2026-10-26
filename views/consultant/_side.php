<?php
// =============================================================
// OrtoFin — Orto: lateral (sobra do mês + registrado hoje)
// Usada na página e devolvida como HTML depois de confirmar.
// Variável: $side (ConsultantController::sideData()).
// =============================================================
?>
<h2 class="h2" style="margin:0"><?= e(__t('orto.surplus_title', ['month' => $side['month']])) ?></h2>
<p class="orto-big num<?= $side['sobra_neg'] ? ' neg' : '' ?>" data-orto-sobra><?= e($side['sobra']) ?></p>
<p class="muted num small" style="margin-top:2px">
  <?php if ($side['approx'] !== null): ?>≈ <?= e($side['approx']) ?> · <?php endif; ?>
  <?= e(__t('orto.surplus_detail', ['in' => $side['income'], 'out' => $side['expense']])) ?>
</p>

<h2 class="h2 orto-side-h"><?= e(__t('orto.today_title', ['date' => $side['todayDate']])) ?></h2>
<?php if (empty($side['today'])): ?>
  <p class="muted"><?= e(__t('orto.today_empty')) ?></p>
<?php else: ?>
  <ul class="orto-today">
    <?php foreach ($side['today'] as $t): ?>
      <li>
        <span><?= e($t['desc']) ?><span class="sub"><?= e($t['meta']) ?></span></span>
        <span class="num r"><?= e($t['val']) ?><?php if ($t['aed'] !== ''): ?><span class="sub"><?= e($t['aed']) ?></span><?php endif; ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<h2 class="h2 orto-side-h"><?= e(__t('orto.understands')) ?></h2>
<p style="color:var(--ink2)"><?= e(__t('orto.understands_txt')) ?></p>
<?php if ($side['rateList'] !== ''): ?>
  <p class="muted small num" style="margin-top:12px"><?= e(__t('orto.rates_line', ['date' => $side['rateDate'], 'list' => $side['rateList']])) ?></p>
<?php endif; ?>
