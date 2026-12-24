<div class="hstack justify-between">
  <h2><?= $e($t('manage_categories')) ?></h2>
  <a class="button" href="/admin/categories/new?lang=<?= $e($locale) ?>"><?= $e($t('new_category')) ?></a>
</div>
<?php if (!$all): ?>
  <p><?= $e($t('no_categories')) ?></p>
<?php else: ?>
<table>
  <thead><tr><th><?= $e($t('name')) ?></th><th><?= $e($t('slug')) ?></th><th><?= $e($t('parent')) ?></th><th><?= $e($t('actions')) ?></th></tr></thead>
  <tbody>
  <?php foreach ($all as $cat): ?>
    <tr>
      <td><?= $e($cat['name']) ?></td>
      <td><?= $e($cat['slug']) ?></td>
      <td><?= $cat['parent_id'] ? (int) $cat['parent_id'] : $e($t('none_root')) ?></td>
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
<?php endif; ?>
