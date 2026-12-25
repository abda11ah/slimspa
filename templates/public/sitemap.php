<?php
$renderTree = function (array $nodes) use (&$renderTree, $e, $locale): string {
    $html = '<ul>';
    foreach ($nodes as $node) {
        $html .= '<li><a href="/category/' . $e($node['slug']) . '?lang=' . $e($locale) . '">' . $e($node['name']) . '</a>';
        if (!empty($node['children'])) {
            $html .= $renderTree($node['children']);
        }
        $html .= '</li>';
    }
    return $html . '</ul>';
};
?>
<main class="container sitemap-page">
  <h2><?= $e($t('sitemap')) ?></h2>
  <p class="text-light"><a href="/sitemap.xml" mu-disabled>XML sitemap</a></p>
  <div class="row">
    <section class="card col-4">
      <h3><?= $e($t('categories')) ?></h3>
      <?= $renderTree($categories) ?>
    </section>
    <section class="card col-4">
      <h3><?= $e($t('pages')) ?></h3>
      <ul class="unstyled">
        <?php foreach ($allPages as $pg): ?>
          <li><a href="/page/<?= $e($pg['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($pg['title']) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <h3><?= $e($t('downloads')) ?></h3>
      <ul class="unstyled">
        <?php foreach ($downloads as $dl): ?>
          <li><a href="/downloads?lang=<?= $e($locale) ?>"><?= $e($dl['title']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <section class="card col-4">
      <h3><?= $e($t('articles')) ?></h3>
      <ul class="unstyled">
        <?php foreach ($articles as $article): ?>
          <li>
            <a href="/article/<?= $e($article['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($article['title']) ?></a>
            <small class="text-light"><?= $e($formatDate($article['published_at'] ?? $article['created_at'] ?? '', $locale)) ?></small>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</main>
