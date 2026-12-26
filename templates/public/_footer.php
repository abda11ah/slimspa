<?php
$footerHtml = $footer_html ?? '';
$switchPath = $currentPath ?? '/';
$currentQuery = $currentQuery ?? [];
?>
<footer class="site-footer">
  <div class="container">
    <?php if ($footerHtml !== ''): ?>
      <div class="site-footer-extra"><?= \Fulguleaf\RichText::sanitize($footerHtml) ?></div>
    <?php endif; ?>
    <div class="hstack justify-between footer-inner">
      <div class="hstack footer-left">
        <p class="text-light">&copy; <?= date('Y') ?> <?= $e($t('site_title')) ?></p>
        <form method="get" action="<?= $e($switchPath) ?>" class="hstack">
          <label class="unstyled language-picker">
            <span class="visually-hidden"><?= $e($t('language')) ?></span>
            <select id="language-select" name="lang" data-language-switch aria-label="<?= $e($t('select_language')) ?>">
              <?php foreach (($locales ?? []) as $code): ?>
                <option value="<?= $e(\Fulguleaf\langSwitchUrl($switchPath, $currentQuery, $code)) ?>" data-locale="<?= $e($code) ?>"<?= $code === ($locale ?? '') ? ' selected' : '' ?>><?= $e(($localeLabel ?? static fn (string $c): string => strtoupper($c))($code)) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </form>
      </div>
      <nav class="hstack" aria-label="Footer navigation">
        <?php if (!empty($sitemap_in_menu)): ?>
          <a href="/sitemap?lang=<?= $e($locale) ?>"><?= $e($t('sitemap')) ?></a>
        <?php endif; ?>
        <?php if (!empty($downloads_in_menu)): ?>
          <a href="/downloads?lang=<?= $e($locale) ?>"><?= $e($t('downloads')) ?></a>
        <?php endif; ?>
        <a href="/admin/login?lang=<?= $e($locale) ?>" mu-disabled><?= $e($t('admin')) ?></a>
      </nav>
    </div>
  </div>
</footer>
