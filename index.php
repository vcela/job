<?php
declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
include __DIR__ . '/ctr-bots.php';

$app = new App\Core\App(require __DIR__ . '/lib/routes.php');
$app->run();
