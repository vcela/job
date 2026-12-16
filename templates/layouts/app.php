<?php use App\Core\Lang; use App\Core\Session; ?>
<!doctype html>
<html lang="<?= e(Lang::current()) ?>" class="no-js">
<head>
<?php require ROOT . '/templates/partials/head.php'; ?>
</head>
<body class="app-body">
<a class="skip-link" href="#main"><?= e(t('nav.skip')) ?></a>
<?= component('site-header', ['app' => true]) ?>
<main id="main" class="site-main site-main--app" tabindex="-1">
<?= component('flash', ['items' => Session::takeFlash()]) ?>
<?= $content ?>
</main>
<script src="<?= e(asset('js/navstevy.min.js')) ?>" defer<?= ($status ?? 200) === 404 ? ' data-status="404"' : '' ?>></script>
</body>
</html>
