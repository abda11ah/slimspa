<?php include __DIR__ . '/_header.php'; ?>
<main class="container">
  <h2>Error <?= $e($status ?? 500) ?></h2>
  <p role="alert" data-variant="error"><?= $e($message ?? 'An error occurred.') ?></p>
  <p><a href="/?lang=<?= $e($locale) ?>"><?= $e($t('breadcrumb_home')) ?></a></p>
</main>
