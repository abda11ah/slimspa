<?php
$footerHtml = $footer_html ?? '';
?>
<footer class="site-footer">
  <div class="container">
    <?php if ($footerHtml !== ''): ?>
      <div class="site-footer-extra"><?= \BlogCms\RichText::sanitize($footerHtml) ?></div>
    <?php endif; ?>
    <div class="hstack justify-between footer-inner">
      <p class="text-light">&copy; <?= date('Y') ?> <?= $e($t('site_title')) ?></p>
      <nav class="hstack" aria-label="Footer navigation">
        <a href="/search?lang=<?= $e($locale) ?>"><?= $e($t('search')) ?></a>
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
