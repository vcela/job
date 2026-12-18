<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Notify\Cron;

/** URL trigger for hosting cron services that can only call a web address. */
final class CronHook extends Controller
{
    public function run(string $key): void
    {
        $secret = (string) Config::get('cron_key', '');
        if ($secret === '' || strlen($secret) < 16 || !hash_equals($secret, $key)) {
            $this->notFound();
        }
        ignore_user_abort(true);
        set_time_limit(600);
        $out = Cron::run();
        header('Content-Type: application/json; charset=utf-8');
        header('X-Robots-Tag: noindex');
        header('Cache-Control: no-store');
        echo json_encode($out, JSON_UNESCAPED_UNICODE);
    }
}
