<div class="hstack justify-between">
  <h2><?= $e($t('manage_categories')) ?></h2>
  <a class="button" href="/admin/categories/new?lang=<?= $e($locale) ?>"><?= $e($t('new_category')) ?></a>
</div>
<form method="get" action="/admin/categories" class="hstack list-search" role="search">
  <input type="hidden" name="lang" value="<?= $e($locale) ?>">
  <input type="search" name="q" value="<?= $e($q ?? '') ?>" placeholder="<?= $e($t('search_placeholder')) ?>" aria-label="<?= $e($t('search')) ?>">
  <button type="submit" class="small"><?= $e($t('search')) ?></button>
</form>
<?php if (!$items): ?>
  <p class="text-light"><?= $e($t('no_categories')) ?></p>
<?php else: ?>
<div class="table">
<table>
  <thead><tr><th><?= $e($t('name')) ?></th><th><?= $e($t('slug')) ?></th><th><?= $e($t('parent')) ?></th><th><?= $e($t('actions')) ?></th></tr></thead>
  <tbody>
  <?php foreach ($items as $cat): ?>
    <tr>
      <td><?= $e($cat['name']) ?></td>
      <td><?= $e($cat['slug']) ?></td>
      <td><?= $e(($cat['parent_name'] ?? '') !== '' ? $cat['parent_name'] : $t('none_root')) ?></td>
      <td class="hstack">
        <a href="/admin/categories/<?= (int) $cat['id'] ?>/edit?lang=<?= $e($locale) ?>"><?= $e($t('edit')) ?></a>
        <form method="post" action="/admin/categories/<?= (int) $cat['id'] ?>/delete?lang=<?= $e($locale) ?>" style="display:inline">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <button type="submit" class="small outline" data-variant="danger"><?= $e($t('delete')) ?></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?= \Fulguleaf\renderPagination((int) $page, (int) $totalPages, $pageUrl, (string) $t('manage_categories')) ?>
<?php endif; ?>
