<?php
// =============================================================
// OrtoFin — Imóveis e bens
// Variáveis: $assets (filtrados), $hasAny, $types, $aedById (id => AED),
// $totalAed, $showInactive, $inactiveCount.
// =============================================================
$pageCss = ['assets'];
require ROOT_PATH . '/views/layouts/header.php';

$urlToggle = APP_URL . '/assets.php' . ($showInactive ? '' : '?inactive=1');
?>

<header class="ph">
  <div>
    <h1><?= e(__t('bens.title')) ?></h1>
    <p class="lead"><?= __t('bens.lead', ['amount' => '<strong class="num">' . e(money($totalAed, 'AED')) . '</strong>']) ?></p>
  </div>
  <div class="acts">
    <?= theme_toggle() ?>
    <a class="bp" href="<?= APP_URL ?>/assets.php?action=form"><?= e(__t('bens.new')) ?></a>
  </div>
</header>

<section class="card list" aria-label="<?= e(__t('bens.list_label')) ?>">
  <?php if (!$hasAny): ?>
    <p class="empty"><?= e(__t('bens.empty')) ?>
      <a href="<?= APP_URL ?>/assets.php?action=form"><?= e(__t('bens.empty_cta')) ?></a></p>
  <?php else: ?>
    <?php if ($inactiveCount > 0): ?>
      <div class="row" style="justify-content:flex-end;margin-bottom:8px">
        <a class="chk" href="<?= $urlToggle ?>" role="switch" aria-checked="<?= $showInactive ? 'true' : 'false' ?>" style="color:var(--ink);text-decoration:none">
          <span class="sw" aria-hidden="true"><input type="checkbox" tabindex="-1" <?= $showInactive ? 'checked' : '' ?> onclick="return false"><span></span></span>
          <?= e(__t('bens.show_inactive', ['n' => $inactiveCount])) ?>
        </a>
      </div>
    <?php endif; ?>

    <?php if (empty($assets)): ?>
      <p class="empty"><?= e(__t('bens.empty_active')) ?></p>
    <?php else: ?>
      <div class="scroll">
        <table class="tbl num">
          <thead>
            <tr>
              <th scope="col"><?= e(__t('lbl.type')) ?></th>
              <th scope="col"><?= e(__t('lbl.description')) ?></th>
              <th scope="col" class="r"><?= e(__t('lbl.amount')) ?></th>
              <th scope="col" class="r"><?= e(__t('lbl.in_aed')) ?></th>
              <th scope="col"><?= e(__t('bens.col_situation')) ?></th>
              <th scope="col"><span class="sr-only"><?= e(__t('lbl.actions')) ?></span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($assets as $ast):
                $aid    = (int)$ast['id'];
                $active = (bool)$ast['active'];
                $viaOrto = ($ast['source'] ?? 'manual') === 'consultant';
            ?>
              <tr<?= $active ? '' : ' class="muted"' ?>>
                <td class="c-meta"><?= e(__t($types[$ast['asset_type']] ?? 'asset.type.outro')) ?></td>
                <td class="c-main"><?= e($ast['name']) ?>
                  <?php if (!empty($ast['description']) || $viaOrto): ?>
                    <span class="sub"><?= e(trim(($ast['description'] ?? '') . ($viaOrto ? (!empty($ast['description']) ? ' · ' : '') . __t('bens.via_orto') : ''))) ?></span>
                  <?php endif; ?></td>
                <td class="r c-meta"><?= e(money((float)$ast['value'], $ast['currency'])) ?></td>
                <td class="r c-amt"><?= e(money($aedById[$aid] ?? 0.0, 'AED')) ?></td>
                <td class="c-meta"><?= e($active ? __t('status.active') : __t('status.inactive')) ?></td>
                <td class="acts">
                  <a class="ib sq" href="<?= APP_URL ?>/assets.php?action=form&id=<?= $aid ?>" aria-label="<?= e(__t('btn.edit') . ': ' . $ast['name']) ?>" title="<?= e(__t('btn.edit')) ?>"><?= icon('edit', 16) ?></a>
                  <?php if ($active): ?>
                    <form method="post" action="<?= APP_URL ?>/assets.php" data-confirm="<?= e(__t('confirm.deactivate', ['name' => $ast['name']])) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="deactivate">
                      <input type="hidden" name="id" value="<?= $aid ?>">
                      <button type="submit" class="bs bsm"><?= e(__t('btn.deactivate')) ?></button>
                    </form>
                  <?php else: ?>
                    <form method="post" action="<?= APP_URL ?>/assets.php">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="reactivate">
                      <input type="hidden" name="id" value="<?= $aid ?>">
                      <button type="submit" class="bs bsm"><?= e(__t('btn.reactivate')) ?></button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="<?= APP_URL ?>/assets.php" data-confirm="<?= e(__t('confirm.delete_asset', ['name' => $ast['name']])) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $aid ?>">
                    <button type="submit" class="ib sq bdanger" aria-label="<?= e(__t('btn.delete') . ': ' . $ast['name']) ?>" title="<?= e(__t('btn.delete')) ?>"><?= icon('trash', 16) ?></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr class="bens-total">
              <td class="c-main" colspan="3"><?= e(__t('bens.total')) ?></td>
              <td class="r c-amt"><?= e(money($totalAed, 'AED')) ?></td>
              <td class="c-hide" colspan="2"></td>
            </tr>
          </tfoot>
        </table>
      </div>
    <?php endif; ?>
    <p class="muted small mt8"><?= e(__t('bens.note')) ?></p>
  <?php endif; ?>
</section>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
