<div class="hstack justify-between">
  <h2><?= $e($t('manage_articles')) ?></h2>
  <a class="button" href="/admin/articles/new?lang=<?= $e($locale) ?>"><?= $e($t('new_article')) ?></a>
</div>
<?php if (!$articles): ?>
  <p><?= $e($t('no_articles')) ?></p>
<?php else: ?>
<table>
  <thead><tr><th><?= $e($t('title')) ?></th><th><?= $e($t('slug')) ?></th><th><?= $e($t('category')) ?></th><th><?= $e($t('actions')) ?></th></tr></thead>
  <tbody>
  <?php foreach ($articles as $article): ?>
    <tr>
      <td><?= $e($article['title']) ?></td>
      <td><?= $e($article['slug']) ?></td>
      <td><?= $e($article['category_name'] ?? '') ?></td>
      <td class="hstack">
        <a href="/admin/articles/<?= (int) $article['id'] ?>/edit?lang=<?= $e($locale) ?>"><?= $e($t('edit')) ?></a>
        <form method="post" action="/admin/articles/<?= (int) $article['id'] ?>/delete?lang=<?= $e($locale) ?>" style="display:inline">
          <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
          <button type="submit" class="small outline" data-variant="danger"><?= $e($t('delete')) ?></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
