<h2><?= $e($t('settings')) ?></h2>
<?php if (!empty($error)): ?>
  <p role="alert" data-variant="danger"><?= $e($error) ?></p>
<?php endif; ?>
<form method="post" action="/admin/settings?lang=<?= $e($locale) ?>">
  <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
  <fieldset>
    <legend><?= $e($t('appearance')) ?></legend>
    <div data-field>
      <label for="theme"><?= $e($t('theme')) ?></label>
      <select id="theme" name="theme">
        <?php foreach ($themes as $theme): ?>
          <option value="<?= $e($theme) ?>" <?= ($settings['theme'] ?? 'default') === $theme ? 'selected' : '' ?>><?= $e($theme) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </fieldset>

  <fieldset>
    <legend><?= $e($t('captcha')) ?></legend>
    <div data-field>
      <label for="captcha_provider"><?= $e($t('captcha_provider')) ?></label>
      <select id="captcha_provider" name="captcha_provider">
        <?php foreach (['' => 'none', 'hcaptcha' => 'hCaptcha', 'test' => 'test (test mode only)'] as $val => $label): ?>
          <option value="<?= $e($val) ?>" <?= ($settings['captcha_provider'] ?? '') === $val ? 'selected' : '' ?>><?= $e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div data-field>
      <label for="captcha_site_key"><?= $e($t('captcha_site_key')) ?></label>
      <input id="captcha_site_key" name="captcha_site_key" value="<?= $e($settings['captcha_site_key'] ?? '') ?>">
    </div>
    <div data-field>
      <label for="captcha_secret"><?= $e($t('captcha_secret')) ?> (<?= $captcha_secret_set ? $e($t('secret_set')) : $e($t('secret_unset')) ?>)</label>
      <input id="captcha_secret" name="captcha_secret" type="password" autocomplete="new-password" value="">
      <span data-hint><?= $e($t('secret_write_only_hint')) ?></span>
    </div>
  </fieldset>

  <fieldset>
    <legend><?= $e($t('database')) ?></legend>
    <div data-field>
      <label for="db_driver"><?= $e($t('database_driver')) ?></label>
      <select id="db_driver" name="db_driver">
        <option value="sqlite" <?= ($db['driver'] ?? 'sqlite') === 'sqlite' ? 'selected' : '' ?>>SQLite</option>
        <option value="mariadb" <?= ($db['driver'] ?? '') === 'mariadb' ? 'selected' : '' ?>>MariaDB</option>
      </select>
    </div>
    <div data-field>
      <label for="db_host">Host</label>
      <input id="db_host" name="db_host" value="<?= $e($db['host'] ?? '') ?>">
    </div>
    <div data-field>
      <label for="db_port">Port</label>
      <input id="db_port" name="db_port" value="<?= $e($db['port'] ?? '3306') ?>">
    </div>
    <div data-field>
      <label for="db_database">Database</label>
      <input id="db_database" name="db_database" value="<?= $e($db['database'] ?? '') ?>">
    </div>
    <div data-field>
      <label for="db_user">User</label>
      <input id="db_user" name="db_user" value="<?= $e($db['user'] ?? '') ?>">
    </div>
    <div data-field>
      <label for="db_password">Password (<?= $db_password_set ? $e($t('secret_set')) : $e($t('secret_unset')) ?>)</label>
      <input id="db_password" name="db_password" type="password" autocomplete="new-password" value="">
      <span data-hint><?= $e($t('secret_write_only_hint')) ?></span>
    </div>
  </fieldset>

  <button type="submit"><?= $e($t('save')) ?></button>
</form>
