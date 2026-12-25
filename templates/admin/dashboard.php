<h2><?= $e($t('dashboard')) ?></h2>
<div class="row">
  <article class="card col-3"><h4><?= $e($t('manage_categories')) ?></h4><p><strong><?= (int) $counts['categories'] ?></strong></p></article>
  <article class="card col-3"><h4><?= $e($t('manage_articles')) ?></h4><p><strong><?= (int) $counts['articles'] ?></strong></p></article>
  <article class="card col-3"><h4><?= $e($t('manage_pages')) ?></h4><p><strong><?= (int) $counts['pages'] ?></strong></p></article>
  <article class="card col-3"><h4><?= $e($t('manage_downloads')) ?></h4><p><strong><?= (int) $counts['downloads'] ?></strong></p></article>
  <article class="card col-3"><h4><?= $e($t('comments')) ?></h4><p><strong><?= (int) $counts['comments'] ?></strong></p></article>
</div>
