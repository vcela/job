<?php use App\Core\Lang; $meta = ($meta ?? []) + ['robots' => 'noindex, nofollow']; ?>
<!doctype html>
<html lang="<?= e(Lang::current()) ?>" class="no-js">
<head>
<?php $ctrReport = false; $cssBundles = ['app']; require ROOT . '/templates/partials/head.php'; ?>
<meta name="referrer" content="origin">
</head>
<body class="print-body">
<a class="skip-link" href="#main"><?= e(t('nav.skip')) ?></a>
<?= $content ?>
</body>
</html>
