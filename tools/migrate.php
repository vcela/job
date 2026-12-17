<?php
// CLI: php tools/migrate.php  – applies pending SQL migrations (local development).
// On Webglobe (no SSH) use Admin → Databáze instead.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__ . '/../lib/bootstrap.php';
$ran = App\Core\Migrator::run();
echo $ran ? "Applied:\n - " . implode("\n - ", $ran) . "\n" : "Nothing to migrate.\n";
