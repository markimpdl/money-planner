<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header text-center mb-4">
  <h4 class="mb-1 fw-bold">
    <i class="bi bi-stars me-2 text-warning"></i><?= __t('plans.title') ?>
  </h4>
  <p class="text-muted mb-0"><?= __t('plans.subtitle') ?></p>
</div>

<div class="row g-4 justify-content-center">

  <?php foreach ($plans as $plan):
    $planId     = (int)$plan['id'];
    $isCurrent  = $planId === $currentPlanId;
    $isFree     = $plan['price'] == 0;
    $isPremium  = !$isFree;
    $features   = $planFeatures[$planId] ?? [];

    // Visual config per plan
    $cardBorder  = $isPremium ? 'border-warning border-2' : 'border-0';
    $headerBg    = $isPremium ? 'bg-warning text-dark' : 'bg-light text-muted';
    $badgeColor  = $isPremium ? 'warning' : 'secondary';
  ?>

  <div class="col-md-5">
    <div class="card shadow-sm h-100 <?= $cardBorder ?> <?= $isCurrent ? 'shadow' : '' ?>">

      <!-- Plan header -->
      <div class="card-header text-center py-3 <?= $headerBg ?>">
        <?php if ($isCurrent): ?>
          <span class="badge bg-<?= $badgeColor ?> mb-1 px-3 py-1"><?= __t('plans.your_plan') ?></span><br>
        <?php endif; ?>
        <h5 class="fw-bold mb-0"><?= e($plan['name']) ?></h5>
      </div>

      <!-- Price -->
      <div class="card-body text-center pt-4 pb-2">
        <?php if ($isFree): ?>
          <div class="display-6 fw-bold mb-0">R$ 0</div>
          <div class="text-muted small mb-4"><?= __t('plans.free_forever') ?></div>
        <?php else: ?>
          <div class="display-6 fw-bold mb-0">
            R$ <?= number_format((float)$plan['price'], 2, ',', '.') ?>
          </div>
          <div class="text-muted small mb-4">/ <?= __t('plans.per_month') ?></div>
        <?php endif; ?>

        <!-- Features list -->
        <ul class="list-unstyled text-start mb-4">
          <?php foreach ($allFeatures as $feat):
            $slug     = $feat['name'];
            $included = $isFree
                ? !$feat['is_premium']           // Free gets non-premium features only
                : isset($features[$slug]);        // Premium checks plan_features
            $label    = __t('feature.' . $slug);
          ?>
          <li class="d-flex align-items-center gap-2 py-1 border-bottom">
            <?php if ($included): ?>
              <i class="bi bi-check-circle-fill text-success flex-shrink-0"></i>
              <span><?= e($label) ?></span>
            <?php else: ?>
              <i class="bi bi-x-circle text-muted flex-shrink-0"></i>
              <span class="text-muted"><?= e($label) ?></span>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>

          <!-- Core features always included -->
          <?php foreach (['plans.feature_dashboard', 'plans.feature_incomes', 'plans.feature_expenses',
                          'plans.feature_reserves', 'plans.feature_budgets', 'plans.feature_assets'] as $core): ?>
          <li class="d-flex align-items-center gap-2 py-1 border-bottom">
            <i class="bi bi-check-circle-fill text-success flex-shrink-0"></i>
            <span><?= __t($core) ?></span>
          </li>
          <?php endforeach; ?>
        </ul>

        <!-- CTA button -->
        <?php if ($isCurrent): ?>
          <button class="btn btn-outline-<?= $badgeColor ?> w-100" disabled>
            <i class="bi bi-check-lg me-1"></i><?= __t('plans.btn_current') ?>
          </button>
        <?php elseif ($isPremium): ?>
          <button class="btn btn-warning text-dark fw-semibold w-100"
                  data-plan-id="<?= $planId ?>"
                  onclick="alert('<?= addslashes(__t('plans.upgrade_soon')) ?>')">
            <i class="bi bi-stars me-1"></i><?= __t('plans.btn_upgrade') ?>
          </button>
          <div class="text-muted small mt-2"><?= __t('plans.upgrade_note') ?></div>
        <?php else: ?>
          <button class="btn btn-outline-secondary w-100" disabled>
            <?= __t('plans.btn_downgrade') ?>
          </button>
        <?php endif; ?>

      </div>
    </div>
  </div>

  <?php endforeach; ?>

</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
