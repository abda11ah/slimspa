<?php
$path = $currentPath ?? '/admin';
$tabs = [
    ['/admin', 'dashboard', true],
    ['/admin/categories', 'manage_categories', false],
    ['/admin/articles', 'manage_articles', false],
    ['/admin/pages', 'manage_pages', false],
    ['/admin/downloads', 'manage_downloads', false],
    ['/admin/translations', 'manage_translations', false],
    ['/admin/settings', 'settings', false],
];
$isActive = static function (string $href) use ($path): bool {
    if ($href === '/admin') {
        return $path === '/admin';
    }
    if ($href === '/admin/settings' && $path === '/admin/password') {
        return true;
    }
    return $path === $href || str_starts_with($path, $href . '/');
};
$sidebar = !empty($admin);
$switchPath = $currentPath ?? '/admin';
$languageSelect = static function (string $id = '') use ($e, $t, $locale, $locales, $switchPath, $currentQuery, $localeLabel): string {
    $out = '<label class="unstyled">'
        . '<span class="visually-hidden">' . $e($t('language')) . '</span>'
        . '<select' . ($id !== '' ? ' id="' . $e($id) . '"' : '') . ' name="lang" data-language-switch aria-label="' . $e($t('select_language')) . '">';
    foreach ($locales as $code) {
        $out .= '<option value="' . $e(\Fulguleaf\langSwitchUrl($switchPath, $currentQuery ?? [], $code)) . '" data-locale="' . $e($code) . '"' . ($code === $locale ? ' selected' : '') . '>' . $e($localeLabel($code)) . '</option>';
    }
    return $out . '</select></label>';
};
?>
<!DOCTYPE html>
<html lang="<?= $e($locale) ?>" data-theme="<?= $e($theme) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($title) ?> — Admin</title>
<meta name="csrf-token" content="<?= $e($csrf) ?>">
<link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/oat.min.css">
<link rel="stylesheet" href="/assets/app.css">
<?php if (!empty($trix)): ?><link rel="stylesheet" href="/assets/trix.css"><?php endif; ?>
</head>
<body class="admin-body"<?= $sidebar ? ' data-sidebar-layout data-mobile-menu="' . $e($mobile_menu_position ?? 'right') . '"' : '' ?>>
<header class="admin-header"<?= $sidebar ? ' data-topnav' : '' ?>>
  <div class="container">
    <div class="hstack justify-between admin-topline">
      <?php if ($sidebar): ?>
        <button type="button" data-sidebar-toggle class="outline" aria-label="<?= $e($t('toggle_menu')) ?>">☰</button>
      <?php endif; ?>
      <h1><a class="unstyled" href="<?= !empty($admin) ? '/admin?lang=' . $e($locale) : '/?lang=' . $e($locale) ?>"><?= $e($t('admin_title')) ?></a></h1>
      <div class="hstack admin-tools">
        <form method="get" action="<?= $e($switchPath) ?>" class="hstack">
          <?= $languageSelect('language-select') ?>
        </form>
        <?php if (!empty($admin)): ?>
          <form method="post" action="/admin/logout?lang=<?= $e($locale) ?>" class="hstack">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <button type="submit" class="small outline"><?= $e($t('logout')) ?></button>
          </form>
        <?php else: ?>
          <a class="button small outline" href="/?lang=<?= $e($locale) ?>"><?= $e($t('view_site')) ?></a>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($sidebar): ?>
      <nav class="admin-tabs" aria-label="Admin navigation">
        <div role="tablist">
          <?php foreach ($tabs as [$href, $labelKey, $exact]): ?>
            <a role="tab" aria-selected="<?= $isActive($href) ? 'true' : 'false' ?>" href="<?= $e($href) ?>?lang=<?= $e($locale) ?>"><?= $e($t($labelKey)) ?></a>
          <?php endforeach; ?>
          <a role="tab" aria-selected="false" href="/?lang=<?= $e($locale) ?>" target="_blank"><?= $e($t('view_site')) ?></a>
        </div>
      </nav>
    <?php endif; ?>
  </div>
</header>
<?php if ($sidebar): ?>
  <aside data-sidebar>
    <nav aria-label="Admin menu">
      <ul>
        <?php foreach ($tabs as [$href, $labelKey, $exact]): ?>
          <li><a href="<?= $e($href) ?>?lang=<?= $e($locale) ?>"<?= $isActive($href) ? ' aria-current="page"' : '' ?>><?= $e($t($labelKey)) ?></a></li>
        <?php endforeach; ?>
        <li><a href="/?lang=<?= $e($locale) ?>" target="_blank"><?= $e($t('view_site')) ?></a></li>
      </ul>
    </nav>
    <footer>
      <div class="vstack">
        <form method="get" action="<?= $e($switchPath) ?>" class="hstack">
          <?= $languageSelect() ?>
        </form>
        <form method="post" action="/admin/logout?lang=<?= $e($locale) ?>" class="hstack">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <button type="submit" class="small outline"><?= $e($t('logout')) ?></button>
        </form>
      </div>
    </footer>
  </aside>
<?php endif; ?>
<main class="container admin-main">
  <?php foreach (($flash ?? []) as $type => $message): ?>
    <p role="alert" data-variant="<?= $e($type === 'error' ? 'danger' : 'success') ?>"><?= $e($message) ?></p>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<script src="/assets/oat.min.js"></script>
<script src="/assets/app.js"></script>
<?php if (!empty($trix)): ?>
<script src="/assets/trix-custom.js"></script>
<script src="/assets/trix.js"></script>
<?php endif; ?>
</body>
</html>
