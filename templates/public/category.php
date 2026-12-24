<?php include __DIR__ . '/_header.php'; ?>
<main class="container">
  <nav class="breadcrumbs" aria-label="Breadcrumb">
    <a href="/?lang=<?= $e($locale) ?>"><?= $e($t('breadcrumb_home')) ?></a>
    <?php foreach ($breadcrumbs as $crumb): ?>
      / <a href="/category/<?= $e($crumb['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($crumb['name']) ?></a>
    <?php endforeach; ?>
  </nav>
  <h2><?= $e($category['name']) ?></h2>
  <?php if ($children): ?>
    <section>
      <h3><?= $e($t('subcategories')) ?></h3>
      <ul>
        <?php foreach ($children as $child): ?>
          <li><a href="/category/<?= $e($child['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($child['name']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
  <section>
    <h3><?= $e($t('articles')) ?></h3>
    <?php if (!$articles): ?>
      <p><?= $e($t('no_articles')) ?></p>
    <?php else: ?>
      <ul class="article-list">
        <?php foreach ($articles as $a): ?>
          <li><a href="/article/<?= $e($a['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($a['title']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</main>
