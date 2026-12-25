<header class="container site-header">
  <h1><a href="/?lang=<?= $e($locale) ?>"><?= $e($t('site_title')) ?></a></h1>
  <nav class="hstack" aria-label="Main navigation">
    <?php $switchPath = $currentPath ?? '/'; ?>
    <?php foreach (($locales ?? []) as $code): ?>
      <a href="<?= $e($switchPath . '?lang=' . rawurlencode($code)) ?>"<?= $code === $locale ? ' aria-current="true"' : '' ?>><?= $e(($localeLabel ?? static fn (string $c): string => strtoupper($c))($code)) ?></a>
    <?php endforeach; ?>
    <?php foreach (($tree ?? []) as $root): ?>
      <a href="/category/<?= $e($root['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($root['name']) ?></a>
    <?php endforeach; ?>
  </nav>
</header>
