<main class="container article-page">
  <nav class="breadcrumbs" aria-label="Breadcrumb">
    <ol class="unstyled hstack">
      <li><a class="unstyled" href="/?lang=<?= $e($locale) ?>"><?= $e($t('breadcrumb_home')) ?></a></li>
      <?php foreach ($breadcrumbs as $crumb): ?>
        <li aria-hidden="true">/</li>
        <li><a class="unstyled" href="/category/<?= $e($crumb['slug']) ?>?lang=<?= $e($locale) ?>"><?= $e($crumb['name']) ?></a></li>
      <?php endforeach; ?>
    </ol>
  </nav>
  <article class="article-body">
    <p class="post-meta">
      <?php if (!empty($category['name'])): ?>
        <span class="badge outline"><?= $e($category['name']) ?></span>
      <?php endif; ?>
      <time class="text-light" datetime="<?= $e($article['published_at'] ?? $article['created_at'] ?? '') ?>"><?= $e($formatDate($article['published_at'] ?? $article['created_at'] ?? '', $locale)) ?></time>
    </p>
    <h1><?= $e($article['title']) ?></h1>
    <div class="card rich-text"><?= \Fulguleaf\RichText::sanitize((string) $article['body_html']) ?></div>
  </article>

  <section id="comments" class="section-block">
    <h3><?= $e($t('comments')) ?></h3>
    <?php if (!$comments): ?>
      <p class="text-light"><?= $e($t('no_comments')) ?></p>
    <?php else: ?>
      <?php foreach ($comments as $comment): ?>
        <div class="card comment">
          <p><strong><?= $e($comment['author_name']) ?></strong> <small class="text-light"><?= $e($comment['created_at']) ?></small></p>
          <p><?= nl2br($e($comment['body'])) ?></p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <section class="section-block">
    <h3><?= $e($t('add_comment')) ?></h3>
    <?php if ($comment_error): ?>
      <p role="alert" data-variant="danger"><?= $e($comment_error) ?></p>
    <?php endif; ?>
    <form method="post" action="/article/<?= $e($article['slug']) ?>/comment?lang=<?= $e($locale) ?>">
      <div data-field>
        <label for="author_name"><?= $e($t('name')) ?></label>
        <input id="author_name" name="author_name" required maxlength="100" value="<?= $e($comment_old['author_name'] ?? '') ?>">
      </div>
      <div data-field>
        <label for="author_email"><?= $e($t('email_optional')) ?></label>
        <input id="author_email" name="author_email" type="email" maxlength="254" value="<?= $e($comment_old['author_email'] ?? '') ?>">
      </div>
      <div data-field>
        <label for="body"><?= $e($t('comment')) ?></label>
        <textarea id="body" name="body" required maxlength="5000"><?= $e($comment_old['body'] ?? '') ?></textarea>
      </div>
      <?php if (($captcha_provider ?? '') === 'hcaptcha' && !empty($captcha_site_key)): ?>
        <div class="h-captcha" data-sitekey="<?= $e($captcha_site_key) ?>"></div>
        <script src="https://js.hcaptcha.com/1/api.js" async defer mu-disabled></script>
      <?php elseif (($captcha_provider ?? '') === 'test'): ?>
        <div data-field>
          <label for="h-captcha-response">CAPTCHA test token</label>
          <input id="h-captcha-response" name="h-captcha-response" autocomplete="off">
        </div>
      <?php endif; ?>
      <button type="submit"><?= $e($t('submit')) ?></button>
    </form>
  </section>
</main>
