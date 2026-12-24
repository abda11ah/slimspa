<?php include __DIR__ . '/_header.php'; ?>
<main class="container">
  <h2><?= $e($t('latest_articles')) ?></h2>
  <?php if (!$articles): ?>
    <p><?= $e($t('no_articles')) ?></p>
  <?php else: ?>
    <ul class="article-list">
      <?php foreach ($articles as $a): ?>
        <li>
          <a href="/article/<?= $e($a['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($a['title']) ?></a>
          <?php if (!empty($a['category_name'])): ?>
            <span class="text-light">— <?= $e($a['category_name']) ?></span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</main>
