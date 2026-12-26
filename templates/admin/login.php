<section class="card login-card">
  <h2><?= $e($t('login_title')) ?></h2>
  <?php if (!empty($error)): ?>
    <p role="alert" data-variant="danger"><?= $e($error) ?></p>
  <?php endif; ?>
  <form method="post" action="/admin/login?lang=<?= $e($locale) ?>">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <div data-field>
      <label for="username"><?= $e($t('username')) ?></label>
      <input id="username" name="username" required autocomplete="username" value="<?= $e($username ?? '') ?>">
    </div>
    <div data-field>
      <label for="password"><?= $e($t('password')) ?></label>
      <input id="password" name="password" type="password" required autocomplete="current-password">
    </div>
    <?php if (\Fulguleaf\Settings::bool((string) ($settings['login_captcha_enabled'] ?? '0'))): ?>
      <?php if (($settings['captcha_provider'] ?? '') === 'hcaptcha' && !empty($settings['captcha_site_key'])): ?>
        <div class="h-captcha" data-sitekey="<?= $e($settings['captcha_site_key']) ?>"></div>
        <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
      <?php elseif (($settings['captcha_provider'] ?? '') === 'test'): ?>
        <div data-field>
          <label for="h-captcha-response">CAPTCHA test token</label>
          <input id="h-captcha-response" name="h-captcha-response" autocomplete="off">
        </div>
      <?php endif; ?>
    <?php endif; ?>
    <button type="submit"><?= $e($t('login')) ?></button>
  </form>
</section>
