<main class="container home-page">
  <?php if (!$featured && !$articles): ?>
    <p role="alert"><?= $e($t('no_articles')) ?></p>
  <?php else: ?>
    <section class="hero-grid row">
      <?php if ($featured): ?>
        <article class="card hero-card col-8">
          <a class="post-cover post-cover-large <?= $e('hue-' . ((int) ($featured['id'] ?? 1) % 5)) ?>" href="/article/<?= $e($featured['slug']) ?>?lang=<?= $e($locale) ?>" aria-hidden="true" tabindex="-1">
            <span class="post-cover-art"><?= $e(mb_substr((string) $featured['title'], 0, 1)) ?></span>
          </a>
          <div class="hero-card-body">
            <p class="post-meta">
              <span class="badge"><?= $e($t('featured_article')) ?></span>
              <?php if (!empty($featured['category_name'])): ?><span class="badge outline"><?= $e($featured['category_name']) ?></span><?php endif; ?>
            </p>
            <h2><a href="/article/<?= $e($featured['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($featured['title']) ?></a></h2>
            <p class="text-light"><?= $e(\Fulguleaf\excerpt((string) $featured['body_html'], 220)) ?></p>
            <p class="post-meta text-light">
              <time datetime="<?= $e($featured['published_at'] ?? $featured['created_at'] ?? '') ?>"><?= $e($formatDate($featured['published_at'] ?? $featured['created_at'] ?? '', $locale)) ?></time>
            </p>
            <a class="button small" href="/article/<?= $e($featured['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($t('read_more')) ?></a>
          </div>
        </article>
      <?php endif; ?>
      <aside class="card featured-posts col-4">
        <h3><?= $e($t('featured_posts')) ?></h3>
        <?php if (!$featuredPosts): ?>
          <p class="text-light"><?= $e($t('no_articles')) ?></p>
        <?php else: ?>
          <ul class="unstyled featured-list">
            <?php foreach ($featuredPosts as $post): ?>
              <li>
                <a href="/article/<?= $e($post['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($post['title']) ?></a>
                <time class="text-light" datetime="<?= $e($post['published_at'] ?? $post['created_at'] ?? '') ?>"><?= $e($formatDate($post['published_at'] ?? $post['created_at'] ?? '', $locale)) ?></time>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </aside>
    </section>

    <?php if ($cards): ?>
      <section class="section-block">
        <div class="section-heading hstack justify-between">
          <h2><?= $e($t('latest_articles')) ?></h2>
          <a href="/search?lang=<?= $e($locale) ?>"><?= $e($t('see_more')) ?></a>
        </div>
        <div class="row card-grid">
          <?php foreach ($cards as $article): ?>
            <div class="col-3">
              <?php include __DIR__ . '/_article_card.php'; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php else: ?>
      <h2 class="section-block"><?= $e($t('latest_articles')) ?></h2>
    <?php endif; ?>

    <?= \Fulguleaf\renderPagination((int) $page, (int) $totalPages, $pageUrl, $t('latest_articles')) ?>
  <?php endif; ?>
</main>
