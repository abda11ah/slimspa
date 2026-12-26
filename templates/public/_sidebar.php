<aside data-sidebar>
  <nav aria-label="Mobile navigation">
    <ul>
      <?php include __DIR__ . '/_menu_items.php'; ?>
    </ul>
  </nav>
  <footer>
    <form class="hstack" method="get" action="/search" role="search">
      <input type="hidden" name="lang" value="<?= $e($locale) ?>">
      <input type="search" name="q" value="<?= $e($q ?? '') ?>" placeholder="<?= $e($t('search_placeholder')) ?>" aria-label="<?= $e($t('search')) ?>">
      <button type="submit" class="outline small"><?= $e($t('search')) ?></button>
    </form>
  </footer>
</aside>
