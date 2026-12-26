<h2><?= $e($t('settings')) ?></h2>
<?php if (!empty($error)): ?>
  <p role="alert" data-variant="danger"><?= $e($error) ?></p>
<?php endif; ?>
<form method="post" action="/admin/settings?lang=<?= $e($locale) ?>" enctype="multipart/form-data">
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
      <span data-hint><?= $e($t('theme_preview_hint')) ?></span>
    </div>
  </fieldset>

  <fieldset>
    <legend><?= $e($t('website')) ?></legend>
    <div data-field>
      <label for="header_html"><?= $e($t('header_html')) ?></label>
      <textarea id="header_html" name="header_html"><?= $e($settings['header_html'] ?? '') ?></textarea>
    </div>
    <div data-field>
      <label for="footer_html"><?= $e($t('footer_html')) ?></label>
      <textarea id="footer_html" name="footer_html"><?= $e($settings['footer_html'] ?? '') ?></textarea>
    </div>
    <div data-field>
      <label for="logo_file"><?= $e($t('logo')) ?></label>
      <ot-upload>
        <div data-field class="vstack">
          <input id="logo_file" type="file" name="logo" accept="image/png,image/jpeg,image/gif,image/webp" hidden>
          <button type="button" class="ghost"><?= $e($t('upload')) ?></button>
          <div data-files>
            <?php if (!empty($logo_exists)): ?>
              <img class="admin-logo-preview" src="/site/logo?v=<?= $e(rawurlencode((string) ($settings['logo_filename'] ?? ''))) ?>" alt="<?= $e($t('logo_current')) ?>">
            <?php else: ?>
              <small data-hint><?= $e($t('logo_hint')) ?></small>
            <?php endif; ?>
          </div>
        </div>
      </ot-upload>
    </div>
    <?php if (!empty($logo_exists)): ?>
      <input type="hidden" name="remove_logo" value="0">
      <div data-field>
        <label><input type="checkbox" name="remove_logo" value="1"> <?= $e($t('logo_remove')) ?></label>
      </div>
    <?php endif; ?>
  </fieldset>

  <fieldset>
    <legend><?= $e($t('menus')) ?></legend>
    <input type="hidden" name="sitemap_in_menu" value="0">
    <div data-field>
      <label><input type="checkbox" role="switch" name="sitemap_in_menu" value="1" <?= \Fulguleaf\Settings::bool((string) ($settings['sitemap_in_menu'] ?? '1')) ? 'checked' : '' ?>> <?= $e($t('sitemap_in_menu')) ?></label>
    </div>
    <input type="hidden" name="downloads_in_menu" value="0">
    <div data-field>
      <label><input type="checkbox" role="switch" name="downloads_in_menu" value="1" <?= \Fulguleaf\Settings::bool((string) ($settings['downloads_in_menu'] ?? '1')) ? 'checked' : '' ?>> <?= $e($t('downloads_in_menu')) ?></label>
    </div>
    <div data-field>
      <label for="mobile_menu_position"><?= $e($t('mobile_menu_position')) ?></label>
      <select id="mobile_menu_position" name="mobile_menu_position">
        <option value="left" <?= ($settings['mobile_menu_position'] ?? 'right') === 'left' ? 'selected' : '' ?>><?= $e($t('mobile_menu_left')) ?></option>
        <option value="right" <?= ($settings['mobile_menu_position'] ?? 'right') !== 'left' ? 'selected' : '' ?>><?= $e($t('mobile_menu_right')) ?></option>
      </select>
    </div>
  </fieldset>

  <fieldset>
    <legend><?= $e($t('display')) ?></legend>
    <div data-field>
      <label for="items_per_page"><?= $e($t('items_per_page')) ?></label>
      <input id="items_per_page" name="items_per_page" type="number" min="1" max="100" required value="<?= $e($settings['items_per_page'] ?? '6') ?>">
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
    <input type="hidden" name="login_captcha_enabled" value="0">
    <div data-field>
      <label><input type="checkbox" role="switch" name="login_captcha_enabled" value="1" <?= \Fulguleaf\Settings::bool((string) ($settings['login_captcha_enabled'] ?? '0')) ? 'checked' : '' ?>> <?= $e($t('login_captcha_enabled')) ?></label>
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

<form method="post" action="/admin/password?lang=<?= $e($locale) ?>" class="section-block">
  <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
  <input type="text" name="username" autocomplete="username" value="<?= $e($admin['username'] ?? 'admin') ?>" hidden>
  <fieldset id="password">
    <legend><?= $e($t('change_password')) ?></legend>
    <?php if (!empty($password_error)): ?>
      <p role="alert" data-variant="danger"><?= $e($password_error) ?></p>
    <?php endif; ?>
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
  </fieldset>
</form>
