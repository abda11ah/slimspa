<h2><?= $e($t('manage_translations')) ?></h2>
<p class="text-light"><?= $e($t('editing_locale')) ?>: <strong><?= $e(($localeLabel ?? static fn (string $c): string => strtoupper($c))($editLocale)) ?></strong></p>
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
