<?php use App\Core\Lang; use App\Core\Session; $meta = ($meta ?? []) + ['robots' => 'noindex, nofollow']; ?>
<!doctype html>
<html lang="<?= e(Lang::current()) ?>" class="no-js">
<head>
<?php $cssBundles = ['app']; require ROOT . '/templates/partials/head.php'; ?>
</head>
<body class="app-body">
<a class="skip-link" href="#main"><?= e(t('nav.skip')) ?></a>
<div class="app-shell">
<?= component('app-nav', ['active' => $nav ?? 'overview']) ?>
<main id="main" class="app-shell__main" tabindex="-1">
<?= component('breadcrumbs', ['path' => $currentPath ?? '/', 'current' => $crumb ?? ($meta['title'] ?? '')]) ?>
<?= component('flash', ['items' => Session::takeFlash()]) ?>
<?= $content ?>
</main>
</div>
<script src="<?= e(asset('js/navstevy.min.js')) ?>" defer></script>
</body>
</html>
