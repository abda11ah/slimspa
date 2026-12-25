<h2><?= $e($t($category ? 'edit_category' : 'new_category')) ?></h2>
<?php if (!empty($error)): ?>
  <p role="alert" data-variant="danger"><?= $e($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= $category ? '/admin/categories/' . (int) $category['id'] : '/admin/categories' ?>?lang=<?= $e($locale) ?>"<?= $category ? '' : ' data-slug-autocomplete="' . $e('/admin/slug?type=category&lang=' . $locale) . '"' ?>>
  <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
  <div data-field>
    <label for="name"><?= $e($t('name')) ?></label>
    <input id="name" name="name" required autocomplete="off" value="<?= $e($old['name'] ?? '') ?>">
  </div>
  <div data-field>
    <label for="slug"><?= $e($t('slug')) ?></label>
    <input id="slug" name="slug" autocomplete="off" value="<?= $e($old['slug'] ?? '') ?>">
  </div>
  <div data-field>
    <label for="parent_id"><?= $e($t('parent')) ?></label>
    <select id="parent_id" name="parent_id">
      <option value=""><?= $e($t('none_root')) ?></option>
      <?php foreach ($all as $cat): ?>
        <option value="<?= (int) $cat['id'] ?>" <?= ((string) ($old['parent_id'] ?? '') === (string) $cat['id']) ? 'selected' : '' ?>><?= $e($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="hstack">
    <button type="submit"><?= $e($t('save')) ?></button>
    <a class="button outline" href="/admin/categories?lang=<?= $e($locale) ?>"><?= $e($t('cancel')) ?></a>
  </div>
</form>
