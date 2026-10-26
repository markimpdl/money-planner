<?php
// =============================================================
// OrtoFin — Layout: footer das páginas públicas
// =============================================================
?>
  </main>
  <footer class="pub-f">
    <span>© <?= date('Y') ?> OrtoFin</span>
    <span class="row" style="gap:16px">
      <a href="<?= APP_URL ?>/terms.php"><?= e(__t('legal.terms_link')) ?></a>
      <a href="<?= APP_URL ?>/privacy.php"><?= e(__t('legal.privacy_link')) ?></a>
    </span>
  </footer>
</div>
<?php require ROOT_PATH . '/views/partials/confirm_dialog.php'; ?>
<script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
