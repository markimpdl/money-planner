<?php require ROOT_PATH . '/views/layouts/header.php'; ?>

<div class="page-header">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-1">
      <li class="breadcrumb-item">
        <a href="<?= APP_URL ?>/expenses.php" class="text-decoration-none"><?= __t('expense.title') ?></a>
      </li>
      <li class="breadcrumb-item active"><?= $expense ? __t('expense.edit') : __t('expense.new') ?></li>
    </ol>
  </nav>
  <h4 class="mb-0 fw-bold"><?= $expense ? __t('expense.edit') : __t('expense.new') ?></h4>
</div>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-body p-4">

        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
              <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="POST"
              action="<?= APP_URL ?>/expenses.php?action=form<?= $expense ? '&id=' . $expense['id'] : '' ?>">
          <?= csrf_field() ?>

          <!-- Pessoa (opcional) -->
          <?php if (!empty($people)): ?>
          <div class="mb-3">
            <label for="person_id" class="form-label fw-semibold"><?= __t('income.person_label') ?></label>
            <select id="person_id" name="person_id" class="form-select">
              <option value=""><?= __t('lbl.none_f') ?></option>
              <?php foreach ($people as $p): ?>
                <option value="<?= $p['id'] ?>"
                  <?= (int)($expense['person_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>>
                  <?= e($p['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>

          <!-- Descrição -->
          <div class="mb-3">
            <label for="description" class="form-label fw-semibold">
              <?= __t('lbl.description') ?> <span class="text-danger">*</span>
            </label>
            <input type="text" id="description" name="description" class="form-control"
                   value="<?= e($expense['description'] ?? '') ?>"
                   placeholder="<?= __t('expense.desc_placeholder') ?>"
                   maxlength="255" required autofocus>
          </div>

          <!-- Categoria -->
          <div class="mb-3">
            <label for="category" class="form-label fw-semibold">
              <?= __t('expense.category_label') ?> <span class="text-danger">*</span>
            </label>
            <select id="category" name="category" class="form-select" required>
              <?php foreach ($categories as $key => $i18nKey): ?>
                <option value="<?= $key ?>"
                  <?= ($expense['category'] ?? 'other') === $key ? 'selected' : '' ?>>
                  <?= __t($i18nKey) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Tipo de lançamento -->
          <div class="mb-3">
            <label class="form-label fw-semibold">
              <?= __t('expense.entry_type') ?> <span class="text-danger">*</span>
            </label>
            <div class="d-flex gap-4">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="entry_type"
                       id="typeUnique" value="unique"
                       <?= ($expense['entry_type'] ?? 'unique') === 'unique' ? 'checked' : '' ?>>
                <label class="form-check-label" for="typeUnique">
                  <i class="bi bi-1-circle text-secondary me-1"></i> <?= __t('expense.type_unique') ?>
                </label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="entry_type"
                       id="typeRecurring" value="recurring"
                       <?= ($expense['entry_type'] ?? '') === 'recurring' ? 'checked' : '' ?>>
                <label class="form-check-label" for="typeRecurring">
                  <i class="bi bi-arrow-repeat text-warning me-1"></i> <?= __t('expense.type_recurring') ?>
                </label>
              </div>
            </div>
          </div>

          <!-- Valor e Moeda -->
          <div class="row g-3 mb-3">
            <div class="col-sm-7">
              <label for="amount" class="form-label fw-semibold">
                <?= __t('lbl.amount') ?> <span class="text-danger">*</span>
              </label>
              <input type="number" id="amount" name="amount" class="form-control"
                     value="<?= e($expense['amount'] ?? '') ?>"
                     placeholder="0.00" min="0.01" step="0.01" required>
            </div>
            <div class="col-sm-5">
              <label for="currency" class="form-label fw-semibold">
                <?= __t('lbl.currency') ?> <span class="text-danger">*</span>
              </label>
              <select id="currency" name="currency" class="form-select" required>
                <?php foreach (['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'] as $cur): ?>
                  <option value="<?= $cur ?>"
                    <?= ($expense['currency'] ?? 'AED') === $cur ? 'selected' : '' ?>>
                    <?= $cur ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Datas -->
          <div class="row g-3 mb-4">
            <div class="col-sm-6">
              <label for="start_date" class="form-label fw-semibold">
                <?= __t('lbl.start_date') ?> <span class="text-danger">*</span>
              </label>
              <input type="date" id="start_date" name="start_date" class="form-control"
                     value="<?= e($expense['start_date'] ?? '') ?>" required>
            </div>
            <div class="col-sm-6" id="endDateWrapper">
              <label for="end_date" class="form-label fw-semibold">
                <?= __t('lbl.end_date') ?> <span class="text-danger">*</span>
              </label>
              <input type="date" id="end_date" name="end_date" class="form-control"
                     value="<?= e($expense['end_date'] ?? '') ?>">
              <div class="form-text"><?= __t('expense.end_hint') ?></div>
            </div>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-check-lg me-1"></i>
              <?= $expense ? __t('btn.save') : __t('btn.create') ?>
            </button>
            <a href="<?= APP_URL ?>/expenses.php" class="btn btn-outline-secondary">
              <i class="bi bi-x-lg me-1"></i> <?= __t('btn.cancel') ?>
            </a>
          </div>

        </form>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
    const radios   = document.querySelectorAll('input[name="entry_type"]');
    const wrapper  = document.getElementById('endDateWrapper');
    const endInput = document.getElementById('end_date');

    function toggle() {
        const rec = document.getElementById('typeRecurring').checked;
        wrapper.style.display = rec ? '' : 'none';
        endInput.required     = rec;
        if (!rec) endInput.value = '';
    }
    radios.forEach(r => r.addEventListener('change', toggle));
    toggle();
})();
</script>

<?php require ROOT_PATH . '/views/layouts/footer.php'; ?>
