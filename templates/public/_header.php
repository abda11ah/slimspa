<?php
$logoUrl = $logoUrl ?? '';
$headerHtml = $header_html ?? '';
?>
<header class="site-header" data-topnav>
  <div class="container hstack justify-between header-inner">
    <button type="button" data-sidebar-toggle class="outline" aria-label="<?= $e($t('toggle_menu')) ?>">☰</button>
    <a class="brand hstack unstyled" href="/?lang=<?= $e($locale) ?>">
      <?php if ($logoUrl !== ''): ?>
        <img class="site-logo" src="<?= $e($logoUrl) ?>" alt="<?= $e($t('site_title')) ?>">
      <?php else: ?>
        <span class="brand-mark" aria-hidden="true">B</span>
      <?php endif; ?>
      <span class="brand-name"><?= $e($t('site_title')) ?></span>
    </a>
    <nav class="site-nav" aria-label="Main navigation">
      <ul class="unstyled hstack nav-list">
        <?php include __DIR__ . '/_menu_items.php'; ?>
      </ul>
    </nav>
    <form class="header-search hstack" method="get" action="/search" role="search">
      <input type="hidden" name="lang" value="<?= $e($locale) ?>">
      <input type="search" name="q" value="<?= $e($q ?? '') ?>" placeholder="<?= $e($t('search_placeholder')) ?>" aria-label="<?= $e($t('search')) ?>">
      <button type="submit" class="outline small"><?= $e($t('search')) ?></button>
    </form>
  </div>
  <?php if ($headerHtml !== ''): ?>
    <div class="container site-header-extra"><?= \Fulguleaf\RichText::sanitize($headerHtml) ?></div>
  <?php endif; ?>
</header>
