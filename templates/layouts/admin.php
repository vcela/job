<?php use App\Core\Session; $meta = ($meta ?? []) + ['robots' => 'noindex, nofollow']; ?>
<!doctype html>
<html lang="cs" class="no-js">
<head>
<?php $ctrReport = false; $cssBundles = ['app', 'admin']; require ROOT . '/templates/partials/head.php'; ?>
</head>
<body class="admin-body">
<a class="skip-link" href="#main">Přeskočit na obsah</a>
<div class="admin">
<?= component('admin-nav', ['active' => $nav ?? '']) ?>
<main id="main" class="admin__main" tabindex="-1">
<?= component('flash', ['items' => Session::takeFlash()]) ?>
<?= $content ?>
</main>
</div>
</body>
</html>
