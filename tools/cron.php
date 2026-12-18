<?php
// CLI: php tools/cron.php – background jobs (saved searches, company feeds, reminders, push, e-mail digest).
// Webglobe cron: run this file hourly, or call https://czech-this.com/job/cron/{cron_key}.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__ . '/../lib/bootstrap.php';
echo json_encode(App\Notify\Cron::run(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";
