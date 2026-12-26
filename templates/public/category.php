<main class="container">
  <nav class="breadcrumbs" aria-label="Breadcrumb">
    <ol class="unstyled hstack">
      <li><a class="unstyled" href="/?lang=<?= $e($locale) ?>"><?= $e($t('breadcrumb_home')) ?></a></li>
      <?php foreach ($breadcrumbs as $crumb): ?>
        <li aria-hidden="true">/</li>
        <li><a class="unstyled" href="/category/<?= $e($crumb['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($crumb['name']) ?></a></li>
      <?php endforeach; ?>
    </ol>
  </nav>
  <h2><?= $e($category['name']) ?></h2>
  <?php if ($children): ?>
    <section class="section-block">
      <h3><?= $e($t('subcategories')) ?></h3>
      <ul class="unstyled hstack">
        <?php foreach ($children as $child): ?>
          <li><a class="badge outline" href="/category/<?= $e($child['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($child['name']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
  <section class="section-block">
    <h3><?= $e($t('articles')) ?></h3>
    <?php if (!$articles): ?>
      <p class="text-light"><?= $e($t('no_articles')) ?></p>
    <?php else: ?>
      <div class="row card-grid">
        <?php foreach ($articles as $article): ?>
          <div class="col-4">
            <?php include __DIR__ . '/_article_card.php'; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?= \Fulguleaf\renderPagination((int) $page, (int) $totalPages, $pageUrl, (string) $category['name']) ?>
  </section>
</main>
