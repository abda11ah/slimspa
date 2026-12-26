<main class="container search-page">
  <div class="section-heading hstack justify-between">
    <h2><?= $e($t('search')) ?></h2>
    <form class="hstack" method="get" action="/search" role="search">
      <input type="hidden" name="lang" value="<?= $e($locale) ?>">
      <input type="search" name="q" value="<?= $e($q) ?>" placeholder="<?= $e($t('search_placeholder')) ?>" aria-label="<?= $e($t('search')) ?>">
      <button type="submit" class="small"><?= $e($t('search')) ?></button>
    </form>
  </div>
  <?php if ($q === ''): ?>
    <p class="text-light"><?= $e($t('search_placeholder')) ?></p>
  <?php elseif (!$articles && !$pages && !$categories): ?>
    <p role="alert"><?= $e($t('search_no_results')) ?></p>
  <?php else: ?>
    <p class="text-light"><?= $e($t('search')) ?>: <strong><?= $e($q) ?></strong></p>
    <?php if ($categories): ?>
      <section class="section-block">
        <h3><?= $e($t('categories')) ?></h3>
        <ul class="unstyled hstack">
          <?php foreach ($categories as $cat): ?>
            <li><a class="badge outline" href="/category/<?= $e($cat['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($cat['name']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>
    <?php if ($pages): ?>
      <section class="section-block">
        <h3><?= $e($t('pages')) ?></h3>
        <ul class="unstyled hstack">
          <?php foreach ($pages as $pg): ?>
            <li><a href="/page/<?= $e($pg['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($pg['title']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>
    <?php if ($articles): ?>
      <section class="section-block">
        <h3><?= $e($t('articles')) ?></h3>
        <div class="row card-grid">
          <?php foreach ($articles as $article): ?>
            <div class="col-4">
              <?php include __DIR__ . '/_article_card.php'; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
    <?= \Fulguleaf\renderPagination((int) $page, (int) $totalPages, $pageUrl, (string) $t('search')) ?>
  <?php endif; ?>
</main>
