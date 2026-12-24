<h2><?= $e($t('change_password')) ?></h2>
<?php if (!empty($error)): ?>
  <p role="alert" data-variant="danger"><?= $e($error) ?></p>
<?php endif; ?>
<form method="post" action="/admin/password?lang=<?= $e($locale) ?>">
  <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
  <div data-field>
    <label for="current_password"><?= $e($t('current_password')) ?></label>
    <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
  </div>
  <div data-field>
    <label for="new_password"><?= $e($t('new_password')) ?></label>
    <input id="new_password" name="new_password" type="password" required minlength="6" autocomplete="new-password">
  </div>
  <div data-field>
    <label for="confirm_password"><?= $e($t('confirm_password')) ?></label>
    <input id="confirm_password" name="confirm_password" type="password" required minlength="6" autocomplete="new-password">
  </div>
  <button type="submit"><?= $e($t('save')) ?></button>
</form>
