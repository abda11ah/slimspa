<main class="container page-page">
  <nav class="breadcrumbs" aria-label="Breadcrumb">
    <ol class="unstyled hstack">
      <li><a class="unstyled" href="/?lang=<?= $e($locale) ?>"><?= $e($t('breadcrumb_home')) ?></a></li>
      <li aria-hidden="true">/</li>
      <li aria-current="page"><strong><?= $e($page['title']) ?></strong></li>
    </ol>
  </nav>
  <article>
    <h1><?= $e($page['title']) ?></h1>
    <div class="card rich-text"><?= \Fulguleaf\RichText::sanitize((string) $page['body_html']) ?></div>
  </article>
</main>
