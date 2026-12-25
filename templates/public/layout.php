<!DOCTYPE html>
<html lang="<?= $e($locale) ?>" data-theme="<?= $e($theme) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($title) ?></title>
<link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/oat.min.css">
<link rel="stylesheet" href="/assets/app.css">
<script src="/assets/mu.min.js"></script>
<script src="/assets/mu-setup.js"></script>
</head>
<body>
<div id="app"><?= $content ?></div>
</body>
</html>
