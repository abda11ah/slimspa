<?php
/** Shared navigation items rendered into both the desktop top menu and the mobile sidebar. */
$renderMenuNodes = function (array $nodes) use (&$renderMenuNodes, $e, $locale): string {
    $out = '';
    foreach ($nodes as $node) {
        $url = '/category/' . $e($node['slug']) . '?lang=' . $e($locale);
        $children = $node['children'] ?? [];
        if ($children) {
            $out .= '<li><details><summary>' . $e($node['name']) . '</summary><menu class="submenu-list">';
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
<li><a href="/?lang=<?= $e($locale) ?>"><?= $e($t('home')) ?></a></li>
<?= $renderMenuNodes($tree ?? []) ?>
<?php foreach (($pages ?? []) as $page): ?>
  <li><a href="/page/<?= $e($page['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($page['title']) ?></a></li>
<?php endforeach; ?>
<?php foreach (($menuArticles ?? []) as $menuArticle): ?>
  <li><a href="/article/<?= $e($menuArticle['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($menuArticle['title']) ?></a></li>
<?php endforeach; ?>
<?php if (!empty($sitemap_in_menu)): ?>
  <li><a href="/sitemap?lang=<?= $e($locale) ?>"><?= $e($t('sitemap')) ?></a></li>
<?php endif; ?>
<?php if (!empty($downloads_in_menu)): ?>
  <li><a href="/downloads?lang=<?= $e($locale) ?>"><?= $e($t('downloads')) ?></a></li>
<?php endif; ?>
