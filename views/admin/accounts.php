<?php
// =============================================================
// OrtoFin — Admin: contas (protótipo AdminContas)
// Variáveis: $list, $q, $plan, $selected, $actions, $counts, $meId.
// Só metadados das contas — nenhum valor financeiro.
// =============================================================
require ROOT_PATH . '/views/layouts/admin_header.php';

$planTabs = ['all' => 'admin.accounts.all', 'free' => 'plan.free_name', 'premium' => 'plan.premium_name', 'inactive' => 'admin.accounts.inactive'];
$qs = fn(array $extra): string => APP_URL . '/admin/accounts.php?' . http_build_query(array_filter(
    array_merge(['q' => $q, 'plan' => $plan === 'all' ? '' : $plan], $extra),
    fn($v) => $v !== '' && $v !== null
));
$isPremium = fn(array $u): bool => (int)$u['plan_id'] === AdminReport::PREMIUM_PLAN_ID;
?>

<header class="ph">
  <div>
    <h1><?= e(__t('admin.accounts.title')) ?></h1>
    <p class="lead"><?= e(__t('admin.accounts.lead', ['n' => num_fmt($counts['all'], 0), 'p' => num_fmt($counts['premium'], 0)])) ?></p>
  </div>
  <div class="acts"><?= theme_toggle() ?></div>
</header>

<section class="card pad">
  <form method="get" action="<?= APP_URL ?>/admin/accounts.php" class="row" style="align-items:flex-end;gap:12px">
    <div class="fld" style="flex:1 1 280px">
      <label for="q"><?= e(__t('admin.accounts.search')) ?></label>
      <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="<?= e(__t('admin.accounts.search_ph')) ?>">
    </div>
    <?php if ($plan !== 'all'): ?><input type="hidden" name="plan" value="<?= e($plan) ?>"><?php endif; ?>
    <button class="bs" type="submit"><?= icon('search', 16) ?><?= e(__t('btn.filter')) ?></button>
    <div class="seg" role="list" aria-label="<?= e(__t('subscription.plan')) ?>">
      <?php foreach ($planTabs as $k => $label): ?>
        <a role="listitem" class="bs<?= $plan === $k ? ' bsel' : '' ?>" href="<?= e($qs(['plan' => $k === 'all' ? '' : $k])) ?>"<?= $plan === $k ? ' aria-current="true"' : '' ?>><?= e(__t($label)) ?></a>
      <?php endforeach; ?>
    </div>
  </form>
</section>

<div class="acc-grid">
  <section class="card list" aria-label="<?= e(__t('admin.accounts.list')) ?>">
    <?php if (empty($list)): ?>
      <p class="empty"><?= e(__t('admin.accounts.empty')) ?></p>
    <?php else: ?>
      <div class="scroll">
        <table class="tbl num">
          <thead><tr>
            <th scope="col"><?= e(__t('admin.accounts.col_account')) ?></th>
            <th scope="col"><?= e(__t('admin.accounts.col_country')) ?></th>
            <th scope="col"><?= e(__t('subscription.plan')) ?></th>
            <th scope="col"><?= e(__t('admin.accounts.col_last')) ?></th>
            <th scope="col" class="r"><?= e(__t('admin.accounts.col_entries')) ?></th>
          </tr></thead>
          <tbody>
            <?php foreach ($list as $u): ?>
              <tr class="<?= $selected && (int)$selected['id'] === (int)$u['id'] ? 'acc-sel' : '' ?>">
                <td class="c-main">
                  <a href="<?= e($qs(['id' => $u['id']])) ?>" style="color:var(--ink);font-weight:600;text-decoration:none"><?= e($u['name']) ?></a>
                  <span class="sub"><?= e($u['email']) ?></span>
                </td>
                <td class="c-meta"><?= e($u['country'] ? __t('admin.country.' . $u['country']) : '—') ?></td>
                <td class="c-meta strong <?= !(int)$u['active'] ? 'neg' : ($isPremium($u) ? 'pos' : '') ?>">
                  <?= e(!(int)$u['active'] ? __t('admin.accounts.inactive_one') : ($isPremium($u) ? __t('plan.premium_name') : __t('plan.free_name'))) ?>
                </td>
                <td class="c-meta muted" data-k="<?= e(__t('admin.accounts.col_last')) ?>"><?= e(date_fmt($u['last_login_at'])) ?></td>
                <td class="r c-amt"><?= (int)$u['entries30'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if (count($list) >= 100): ?><p class="hint"><?= e(__t('admin.accounts.limit')) ?></p><?php endif; ?>
    <?php endif; ?>
  </section>

  <aside class="card pad" aria-label="<?= e(__t('admin.accounts.detail')) ?>">
    <?php if (!$selected): ?>
      <p class="muted"><?= e(__t('admin.accounts.pick')) ?></p>
    <?php else:
        $selPremium = $isPremium($selected);
        $isMe       = (int)$selected['id'] === (int)$meId;
    ?>
      <p style="font-size:18px;font-weight:600"><?= e($selected['name']) ?><?php if ((int)$selected['is_admin']): ?> <span class="tag acc"><?= e(__t('admin.role')) ?></span><?php endif; ?></p>
      <p class="muted" style="margin:2px 0 14px"><?= e($selected['email']) ?></p>
      <div class="kv"><span><?= e(__t('admin.accounts.created')) ?></span><span><?= e(date_fmt($selected['created_at'])) ?></span></div>
      <div class="kv"><span><?= e(__t('admin.accounts.provider')) ?></span><span><?= e(__t('admin.provider.' . $selected['signup_provider'])) ?></span></div>
      <div class="kv"><span><?= e(__t('subscription.plan')) ?></span><span><?= e($selPremium ? __t('plan.premium_name') : __t('plan.free_name')) ?></span></div>
      <div class="kv"><span><?= e(__t('admin.accounts.plan_until')) ?></span><span><?= e($selected['plan_expires_at'] ? date_fmt($selected['plan_expires_at']) : ($selPremium ? __t('admin.accounts.no_expiry') : '—')) ?></span></div>
      <div class="kv"><span><?= e(__t('subscription.status')) ?></span><span class="<?= !(int)$selected['active'] ? 'neg' : '' ?>"><?= e(!(int)$selected['active'] ? __t('admin.accounts.inactive_one') : __t('admin.plan_status.' . $selected['plan_status'])) ?></span></div>
      <div class="kv"><span><?= e(__t('admin.accounts.last_access')) ?></span><span><?= e(date_fmt($selected['last_login_at'], true)) ?></span></div>
      <div class="kv"><span><?= e(__t('admin.accounts.entries')) ?></span><span><?= e(__t('admin.accounts.entries_val', ['n' => (int)$selected['entries_total'], 'm' => (int)$selected['entries30']])) ?></span></div>

      <div class="acc-acts">
        <?php if ($selPremium): ?>
          <form method="post" data-confirm="<?= e(__t('admin.accounts.revoke_confirm', ['name' => $selected['name']])) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="do" value="revoke_premium">
            <button class="bs bwide" type="submit"><?= e(__t('admin.accounts.revoke')) ?></button>
          </form>
        <?php else: ?>
          <form method="post" class="stack" style="gap:8px">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="do" value="grant_premium">
            <div class="fld">
              <label for="until"><?= e(__t('admin.accounts.until_label')) ?></label>
              <input id="until" name="until" type="date" min="<?= date('Y-m-d') ?>">
              <p class="hint"><?= e(__t('admin.accounts.until_hint')) ?></p>
            </div>
            <button class="bp bwide" type="submit"><?= e(__t('admin.accounts.grant')) ?></button>
          </form>
        <?php endif; ?>
        <form method="post" data-confirm="<?= e(__t('admin.accounts.reset_confirm', ['email' => $selected['email']])) ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="do" value="send_reset">
          <button class="bs bwide" type="submit"><?= e(__t('admin.accounts.send_reset')) ?></button>
        </form>
        <?php if (!$isMe): ?>
          <?php if ((int)$selected['active']): ?>
            <form method="post" data-confirm="<?= e(__t('admin.accounts.deactivate_confirm', ['name' => $selected['name']])) ?>">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="do" value="deactivate">
              <button class="bs bdanger bwide" type="submit"><?= e(__t('admin.accounts.deactivate')) ?></button>
            </form>
          <?php else: ?>
            <form method="post">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$selected['id'] ?>"><input type="hidden" name="do" value="activate">
              <button class="bs bwide" type="submit"><?= e(__t('admin.accounts.activate')) ?></button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>
      <p class="hint mt16"><?= e(__t('admin.accounts.logged_hint')) ?></p>

      <?php if ($actions): ?>
        <h2 class="mt24"><?= e(__t('admin.accounts.history')) ?></h2>
        <?php foreach ($actions as $a): ?>
          <div style="padding:8px 0;border-top:1px solid var(--line)">
            <p><?= e($a['entity_label']) ?></p>
            <p class="small muted"><?= e(($a['actor_name'] ?? '—') . ' · ' . date_fmt($a['created_at'], true)) ?></p>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php endif; ?>
  </aside>
</div>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
