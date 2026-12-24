<header class="container site-header">
  <h1><a href="/?lang=<?= $e($locale) ?>"><?= $e($t('site_title')) ?></a></h1>
  <nav class="hstack" aria-label="Main navigation">
    <a href="/?lang=fr">Français</a>
    <a href="/?lang=en">English</a>
    <?php foreach (($tree ?? []) as $root): ?>
      <a href="/category/<?= $e($root['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($root['name']) ?></a>
    <?php endforeach; ?>
  </nav>
</header>
