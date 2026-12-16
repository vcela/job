<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Stats\Stats;

/** Takes reports from assets/js/navstevy.js. Answers 204 whatever happens. */
final class Visit extends Controller
{
    public function collect(): void
    {
        http_response_code(204);
        header('Cache-Control: no-store');
        Stats::collect($_SERVER, (string) file_get_contents('php://input', false, null, 0, 4096));
    }
}
