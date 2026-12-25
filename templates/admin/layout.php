<!DOCTYPE html>
<html lang="<?= $e($locale) ?>" data-theme="<?= $e($theme) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($title) ?> — Admin</title>
<link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/oat.min.css">
<link rel="stylesheet" href="/assets/app.css">
<?php if (!empty($trix)): ?><link rel="stylesheet" href="/assets/trix.css"><?php endif; ?>
</head>
<body>
<header class="container site-header">
  <h1><a href="/admin?lang=<?= $e($locale) ?>"><?= $e($t('admin_title')) ?></a></h1>
  <?php if (!empty($admin)): ?>
    <nav class="hstack" aria-label="Admin navigation">
      <a href="/admin?lang=<?= $e($locale) ?>"><?= $e($t('dashboard')) ?></a>
      <a href="/admin/categories?lang=<?= $e($locale) ?>"><?= $e($t('manage_categories')) ?></a>
      <a href="/admin/articles?lang=<?= $e($locale) ?>"><?= $e($t('manage_articles')) ?></a>
      <a href="/admin/translations?lang=<?= $e($locale) ?>"><?= $e($t('manage_translations')) ?></a>
      <a href="/admin/settings?lang=<?= $e($locale) ?>"><?= $e($t('settings')) ?></a>
      <a href="/admin/password?lang=<?= $e($locale) ?>"><?= $e($t('change_password')) ?></a>
      <a href="/?lang=<?= $e($locale) ?>" target="_blank"><?= $e($t('view_site')) ?></a>
      <?php $switchPath = $currentPath ?? '/admin'; ?>
      <?php foreach (($locales ?? []) as $code): ?>
        <a href="<?= $e($switchPath . '?lang=' . rawurlencode($code)) ?>"<?= $code === $locale ? ' aria-current="true"' : '' ?>><?= $e(($localeLabel ?? static fn (string $c): string => strtoupper($c))($code)) ?></a>
      <?php endforeach; ?>
      <form method="post" action="/admin/logout?lang=<?= $e($locale) ?>" style="display:inline">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <button type="submit" class="small outline"><?= $e($t('logout')) ?></button>
      </form>
    </nav>
  <?php endif; ?>
</header>
<main class="container">
  <?php foreach (($flash ?? []) as $type => $message): ?>
    <p role="alert" data-variant="<?= $e($type === 'error' ? 'danger' : 'success') ?>"><?= $e($message) ?></p>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<?php if (!empty($trix)): ?><script src="/assets/trix.js"></script><?php endif; ?>
</body>
</html>
