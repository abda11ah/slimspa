<section class="card">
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
    <button type="submit"><?= $e($t('login')) ?></button>
  </form>
</section>
