<h2><?= $e($t($download ? 'edit_download' : 'new_download')) ?></h2>
<?php if (!empty($error)): ?>
  <p role="alert" data-variant="danger"><?= $e($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= $download ? '/admin/downloads/' . (int) $download['id'] : '/admin/downloads' ?>?lang=<?= $e($locale) ?>" enctype="multipart/form-data">
  <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
  <div data-field>
    <label for="title"><?= $e($t('title')) ?></label>
    <input id="title" name="title" required value="<?= $e($old['title'] ?? '') ?>">
  </div>
  <div data-field>
    <label for="description"><?= $e($t('description')) ?></label>
    <textarea id="description" name="description"><?= $e($old['description'] ?? '') ?></textarea>
  </div>
  <div data-field>
    <label for="download_file"><?= $e($t('file')) ?><?= $download ? ' (' . $e($download['original_name']) . ')' : '' ?></label>
    <ot-upload>
      <div data-field class="vstack">
        <input id="download_file" type="file" name="file" <?= $download ? '' : 'required' ?> hidden>
        <button type="button" class="ghost"><?= $e($t('upload')) ?></button>
        <div data-files>
          <small data-hint><?= $e($t('download_hint')) ?></small>
        </div>
      </div>
    </ot-upload>
  </div>
  <div class="hstack">
    <button type="submit"><?= $e($t('save')) ?></button>
    <a class="button outline" href="/admin/downloads?lang=<?= $e($locale) ?>"><?= $e($t('cancel')) ?></a>
  </div>
</form>
