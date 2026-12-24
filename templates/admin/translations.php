<h2><?= $e($t('manage_translations')) ?></h2>
<p>
  <a href="/admin/translations?lang=fr">Français</a> ·
  <a href="/admin/translations?lang=en">English</a>
  (<?= $e($t('editing_locale')) ?>: <?= $e($editLocale) ?>)
</p>
<form method="post" action="/admin/translations?lang=<?= $e($editLocale) ?>">
  <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
  <input type="hidden" name="locale" value="<?= $e($editLocale) ?>">
  <?php foreach ($keys as $key): ?>
    <div data-field>
      <label for="tr_<?= $e($key) ?>"><?= $e($key) ?></label>
      <input id="tr_<?= $e($key) ?>" name="strings[<?= $e($key) ?>]" value="<?= $e($values[$key] ?? '') ?>">
    </div>
  <?php endforeach; ?>
  <button type="submit"><?= $e($t('save')) ?></button>
</form>
