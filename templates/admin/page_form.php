<h2><?= $e($t($page ? 'edit_page' : 'new_page')) ?></h2>
<?php if (!empty($error)): ?>
  <p role="alert" data-variant="danger"><?= $e($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= $page ? '/admin/pages/' . (int) $page['id'] : '/admin/pages' ?>?lang=<?= $e($locale) ?>"<?= $page ? '' : ' data-slug-autocomplete="' . $e('/admin/slug?type=page&lang=' . $locale) . '"' ?>>
  <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
  <div data-field>
    <label for="title"><?= $e($t('title')) ?></label>
    <input id="title" name="title" required value="<?= $e($old['title'] ?? '') ?>">
  </div>
  <div data-field>
    <label for="slug"><?= $e($t('slug')) ?></label>
    <input id="slug" name="slug" value="<?= $e($old['slug'] ?? '') ?>">
  </div>
  <input type="hidden" name="in_menu" value="0">
  <div data-field>
    <label><input type="checkbox" name="in_menu" value="1" <?= !empty($old['in_menu']) ? 'checked' : '' ?>> <?= $e($t('in_menu')) ?></label>
  </div>
  <div data-field>
    <span class="field-label"><?= $e($t('body')) ?></span>
    <input id="body" type="hidden" name="body" value="<?= $e($old['body_html'] ?? '') ?>">
    <trix-editor input="body" aria-label="<?= $e($t('body')) ?>"></trix-editor>
  </div>
  <div class="hstack">
    <button type="submit"><?= $e($t('save')) ?></button>
    <a class="button outline" href="/admin/pages?lang=<?= $e($locale) ?>"><?= $e($t('cancel')) ?></a>
  </div>
</form>
