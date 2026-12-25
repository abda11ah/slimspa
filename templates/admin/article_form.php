<h2><?= $e($t($article ? 'edit_article' : 'new_article')) ?></h2>
<?php if (!empty($error)): ?>
  <p role="alert" data-variant="danger"><?= $e($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= $article ? '/admin/articles/' . (int) $article['id'] : '/admin/articles' ?>?lang=<?= $e($locale) ?>"<?= $article ? '' : ' data-slug-autocomplete="' . $e('/admin/slug?type=article&lang=' . $locale) . '"' ?>>
  <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
  <div data-field>
    <label for="title"><?= $e($t('title')) ?></label>
    <input id="title" name="title" required value="<?= $e($old['title'] ?? '') ?>">
  </div>
  <div data-field>
    <label for="slug"><?= $e($t('slug')) ?></label>
    <input id="slug" name="slug" value="<?= $e($old['slug'] ?? '') ?>">
  </div>
  <div data-field>
    <label for="category_id"><?= $e($t('category')) ?></label>
    <select id="category_id" name="category_id" required>
      <option value=""><?= $e($t('choose_category')) ?></option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= (int) $cat['id'] ?>" <?= ((string) ($old['category_id'] ?? '') === (string) $cat['id']) ? 'selected' : '' ?>><?= $e($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div data-field>
    <label for="published_at"><?= $e($t('published_at')) ?></label>
    <input id="published_at" name="published_at" type="datetime-local" step="1" value="<?= $e($old['published_at'] ?? '') ?>">
  </div>
  <input type="hidden" name="in_menu" value="0">
  <div data-field>
    <label><input type="checkbox" name="in_menu" value="1" <?= !empty($old['in_menu']) ? 'checked' : '' ?>> <?= $e($t('in_menu')) ?></label>
  </div>
  <div data-field>
    <span class="field-label"><?= $e($t('body')) ?></span>
    <input id="body" type="hidden" name="body" value="<?= $e($old['body_html'] ?? '') ?>">
    <?php $trixLabels = json_encode([
      'source' => $t('trix_source'),
      'source_hint' => $t('trix_source_hint'),
      'insert_image' => $t('trix_insert_image'),
      'invalid_image' => $t('trix_image_invalid'),
      'upload_failed' => $t('upload_failed'),
      'align_left' => $t('trix_align_left'),
      'align_center' => $t('trix_align_center'),
      'align_right' => $t('trix_align_right'),
      'align_justify' => $t('trix_align_justify'),
    ], JSON_UNESCAPED_UNICODE); ?>
    <trix-editor input="body" aria-label="<?= $e($t('body')) ?>" data-trix-labels="<?= $e($trixLabels) ?>" data-trix-upload-url="<?= $e('/admin/trix-upload?lang=' . $locale) ?>"></trix-editor>
    <input type="file" class="trix-image-upload-input visually-hidden" accept="image/png,image/jpeg,image/gif,image/webp" tabindex="-1" aria-label="<?= $e($t('trix_insert_image')) ?>">
  </div>
  <div class="hstack">
    <button type="submit"><?= $e($t('save')) ?></button>
    <a class="button outline" href="/admin/articles?lang=<?= $e($locale) ?>"><?= $e($t('cancel')) ?></a>
  </div>
</form>
