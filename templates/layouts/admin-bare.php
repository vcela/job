<?php use App\Core\Session; $meta = ($meta ?? []) + ['robots' => 'noindex, nofollow']; ?>
<!doctype html>
<html lang="cs" class="no-js">
<head>
<?php $ctrReport = false; $cssBundles = ['app', 'admin']; require ROOT . '/templates/partials/head.php'; ?>
</head>
<body class="admin-body admin-body--bare">
<main id="main" class="auth-shell">
<?= component('flash', ['items' => Session::takeFlash()]) ?>
<?= $content ?>
</main>
</body>
</html>
