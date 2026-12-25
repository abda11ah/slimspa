<?php
$tree = $tree ?? [];
$pages = $pages ?? [];
$menuArticles = $menuArticles ?? [];
$logoUrl = $logoUrl ?? '';
$headerHtml = $header_html ?? '';
$currentPath = $currentPath ?? '/';
$switchPath = $currentPath;
$renderMenuNodes = function (array $nodes) use (&$renderMenuNodes, $e, $locale): string {
    $out = '';
    foreach ($nodes as $node) {
        $url = '/category/' . $e($node['slug']) . '?lang=' . $e($locale);
        $children = $node['children'] ?? [];
        if ($children) {
            $out .= '<li><details class="nav-submenu"><summary>' . $e($node['name']) . '</summary><menu class="submenu-list">';
            $out .= '<li><a href="' . $url . '">' . $e($node['name']) . '</a></li>';
            $out .= $renderMenuNodes($children);
            $out .= '</menu></details></li>';
        } else {
            $out .= '<li><a href="' . $url . '">' . $e($node['name']) . '</a></li>';
        }
    }
    return $out;
};
?>
<div class="topbar">
  <div class="container hstack justify-between topbar-inner">
    <div class="hstack topbar-left">
      <label class="unstyled language-picker">
        <span class="visually-hidden"><?= $e($t('language')) ?></span>
        <select id="language-select" data-language-switch aria-label="<?= $e($t('select_language')) ?>">
          <?php foreach (($locales ?? []) as $code): ?>
            <option value="<?= $e($switchPath . '?lang=' . rawurlencode($code)) ?>"<?= $code === ($locale ?? '') ? ' selected' : '' ?>><?= $e(($localeLabel ?? static fn (string $c): string => strtoupper($c))($code)) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <div class="hstack topbar-right">
      <a class="topbar-link" href="/admin/login?lang=<?= $e($locale) ?>" mu-disabled><?= $e($t('login')) ?></a>
      <a class="button small" href="/admin/login?lang=<?= $e($locale) ?>" mu-disabled><?= $e($t('admin')) ?></a>
    </div>
  </div>
</div>
<header class="site-header">
  <div class="container hstack justify-between header-inner">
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
        <li><a href="/?lang=<?= $e($locale) ?>"><?= $e($t('home')) ?></a></li>
        <?= $renderMenuNodes($tree) ?>
        <?php foreach ($pages as $page): ?>
          <li><a href="/page/<?= $e($page['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($page['title']) ?></a></li>
        <?php endforeach; ?>
        <?php foreach ($menuArticles as $menuArticle): ?>
          <li><a href="/article/<?= $e($menuArticle['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($menuArticle['title']) ?></a></li>
        <?php endforeach; ?>
        <?php if (!empty($sitemap_in_menu)): ?>
          <li><a href="/sitemap?lang=<?= $e($locale) ?>"><?= $e($t('sitemap')) ?></a></li>
        <?php endif; ?>
        <?php if (!empty($downloads_in_menu)): ?>
          <li><a href="/downloads?lang=<?= $e($locale) ?>"><?= $e($t('downloads')) ?></a></li>
        <?php endif; ?>
      </ul>
    </nav>
    <form class="header-search hstack" method="get" action="/search" role="search">
      <input type="hidden" name="lang" value="<?= $e($locale) ?>">
      <input type="search" name="q" value="<?= $e($q ?? '') ?>" placeholder="<?= $e($t('search_placeholder')) ?>" aria-label="<?= $e($t('search')) ?>">
      <button type="submit" class="outline small"><?= $e($t('search')) ?></button>
    </form>
  </div>
  <?php if ($headerHtml !== ''): ?>
    <div class="container site-header-extra"><?= \BlogCms\RichText::sanitize($headerHtml) ?></div>
  <?php endif; ?>
</header>
