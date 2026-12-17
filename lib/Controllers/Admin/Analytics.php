<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Db;
use App\Core\Events;

// Aggregated, pseudonymous product analytics. Groups smaller than Events::MIN_GROUP are hidden.
final class Analytics extends Controller
{
    public function index(): void
    {
        $days = in_array($this->request->int('dny', 30), [7, 30, 90, 365], true) ? $this->request->int('dny', 30) : 30;
        $min = Events::MIN_GROUP;

        $byType = Db::all(
            "SELECT type, COUNT(*) AS n, COUNT(DISTINCT user_hash) AS people FROM events
             WHERE created_at >= UTC_TIMESTAMP() - INTERVAL ? DAY GROUP BY type ORDER BY n DESC",
            [$days]
        );
        $topArticles = Db::all(
            "SELECT a.title, COUNT(*) AS n FROM events e
             JOIN articles a ON a.id = CAST(JSON_UNQUOTE(JSON_EXTRACT(e.props, '$.article')) AS UNSIGNED)
             WHERE e.type = 'article_view' AND e.created_at >= UTC_TIMESTAMP() - INTERVAL ? DAY
             GROUP BY a.id, a.title HAVING n >= ? ORDER BY n DESC LIMIT 10",
            [$days, $min]
        );
        $signups = (int) Db::value("SELECT COUNT(*) FROM events WHERE type = 'signup' AND created_at >= UTC_TIMESTAMP() - INTERVAL ? DAY", [$days]);
        $verified = (int) Db::value("SELECT COUNT(*) FROM events WHERE type = 'email_verified' AND created_at >= UTC_TIMESTAMP() - INTERVAL ? DAY", [$days]);
        $returning = (int) Db::value(
            "SELECT COUNT(*) FROM (SELECT user_hash FROM events WHERE type = 'login' AND created_at >= UTC_TIMESTAMP() - INTERVAL ? DAY GROUP BY user_hash) t",
            [$days]
        );

        $this->view('pages/admin/analytics', [
            'meta' => ['title' => 'Analytika'],
            'nav' => 'analytics',
            'days' => $days,
            'min' => $min,
            'byType' => $byType,
            'topArticles' => $topArticles,
            'funnel' => [
                ['label' => 'Registrace', 'n' => $signups],
                ['label' => 'Ověřený e-mail', 'n' => $verified],
                ['label' => 'Vrátili se a přihlásili', 'n' => $returning],
            ],
        ], 'admin');
    }
}
