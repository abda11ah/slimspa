<div class="hstack justify-between">
  <h2><?= $e($t('manage_pages')) ?></h2>
  <a class="button" href="/admin/pages/new?lang=<?= $e($locale) ?>"><?= $e($t('new_page')) ?></a>
</div>
<form method="get" action="/admin/pages" class="hstack list-search" role="search">
  <input type="hidden" name="lang" value="<?= $e($locale) ?>">
  <input type="search" name="q" value="<?= $e($q ?? '') ?>" placeholder="<?= $e($t('search_placeholder')) ?>" aria-label="<?= $e($t('search')) ?>">
  <button type="submit" class="small"><?= $e($t('search')) ?></button>
</form>
<?php if (!$items): ?>
  <p class="text-light"><?= $e($t('no_pages')) ?></p>
<?php else: ?>
<div class="table">
<table>
  <thead><tr><th><?= $e($t('title')) ?></th><th><?= $e($t('slug')) ?></th><th><?= $e($t('in_menu')) ?></th><th><?= $e($t('actions')) ?></th></tr></thead>
  <tbody>
  <?php foreach ($items as $pageItem): ?>
    <tr>
      <td><?= $e($pageItem['title']) ?></td>
      <td><?= $e($pageItem['slug']) ?></td>
      <td><?= !empty($pageItem['in_menu']) ? $e($t('yes')) : '—' ?></td>
      <td class="hstack">
        <a href="/admin/pages/<?= (int) $pageItem['id'] ?>/edit?lang=<?= $e($locale) ?>"><?= $e($t('edit')) ?></a>
        <form method="post" action="/admin/pages/<?= (int) $pageItem['id'] ?>/delete?lang=<?= $e($locale) ?>" style="display:inline">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <button type="submit" class="small outline" data-variant="danger"><?= $e($t('delete')) ?></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?= \Fulguleaf\renderPagination((int) $page, (int) $totalPages, $pageUrl, (string) $t('manage_pages')) ?>
<?php endif; ?>
