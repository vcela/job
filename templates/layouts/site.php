<?php use App\Core\Lang; use App\Core\Session; ?>
<!doctype html>
<html lang="<?= e(Lang::current()) ?>" class="no-js">
<head>
<?php require ROOT . '/templates/partials/head.php'; ?>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip-link" href="#main"><?= e(t('nav.skip')) ?></a>
<?= component('site-header') ?>
<main id="main" class="site-main" tabindex="-1">
<?= component('flash', ['items' => Session::takeFlash()]) ?>
<?= $content ?>
</main>
<?= component('site-footer') ?>
</body>
</html>
