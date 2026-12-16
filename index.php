<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$app = new App\Core\App(require __DIR__ . '/app/routes.php');
$app->run();
