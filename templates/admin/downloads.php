<div class="hstack justify-between">
  <h2><?= $e($t('manage_downloads')) ?></h2>
  <a class="button" href="/admin/downloads/new?lang=<?= $e($locale) ?>"><?= $e($t('new_download')) ?></a>
</div>
<form method="get" action="/admin/downloads" class="hstack list-search" role="search">
  <input type="hidden" name="lang" value="<?= $e($locale) ?>">
  <input type="search" name="q" value="<?= $e($q ?? '') ?>" placeholder="<?= $e($t('search_placeholder')) ?>" aria-label="<?= $e($t('search')) ?>">
  <button type="submit" class="small"><?= $e($t('search')) ?></button>
</form>
<?php if (!$items): ?>
  <p class="text-light"><?= $e($t('no_downloads')) ?></p>
<?php else: ?>
<div class="table">
<table>
  <thead><tr><th><?= $e($t('title')) ?></th><th><?= $e($t('file')) ?></th><th><?= $e($t('size')) ?></th><th><?= $e($t('actions')) ?></th></tr></thead>
  <tbody>
  <?php foreach ($items as $download): ?>
    <tr>
      <td><?= $e($download['title']) ?></td>
      <td><?= $e($download['original_name']) ?></td>
      <td><?= $e(\Fulguleaf\formatBytes((int) $download['size'])) ?></td>
      <td class="hstack">
        <a href="/admin/downloads/<?= (int) $download['id'] ?>/edit?lang=<?= $e($locale) ?>"><?= $e($t('edit')) ?></a>
        <form method="post" action="/admin/downloads/<?= (int) $download['id'] ?>/delete?lang=<?= $e($locale) ?>" style="display:inline">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <button type="submit" class="small outline" data-variant="danger"><?= $e($t('delete')) ?></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?= \Fulguleaf\renderPagination((int) $page, (int) $totalPages, $pageUrl, (string) $t('manage_downloads')) ?>
<?php endif; ?>
