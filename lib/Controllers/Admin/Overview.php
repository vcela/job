<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Db;

final class Overview extends Controller
{
    public function index(): void
    {
        $users = (int) Db::value('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL');
        $new30 = (int) Db::value('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND created_at >= UTC_TIMESTAMP() - INTERVAL 30 DAY');
        $active7 = (int) Db::value("SELECT COUNT(DISTINCT user_hash) FROM events WHERE user_hash IS NOT NULL AND created_at >= UTC_TIMESTAMP() - INTERVAL 7 DAY");
        $verified = (int) Db::value('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND verified_at IS NOT NULL');
        $published = (int) Db::value("SELECT COUNT(*) FROM articles WHERE status IN ('published','scheduled') AND published_at <= UTC_TIMESTAMP()");
        $drafts = (int) Db::value("SELECT COUNT(*) FROM articles WHERE status = 'draft'");

        $signups = Db::all("SELECT DATE(created_at) AS d, COUNT(*) AS n FROM users WHERE created_at >= UTC_TIMESTAMP() - INTERVAL 30 DAY GROUP BY DATE(created_at)");
        $series = [];
        $byDay = array_column($signups, 'n', 'd');
        for ($i = 29; $i >= 0; $i--) {
            $d = gmdate('Y-m-d', strtotime("-$i days"));
            $series[] = ['d' => $d, 'n' => (int) ($byDay[$d] ?? 0)];
        }
        $recent = Db::all('SELECT email, name, created_at, verified_at, last_login_at FROM users WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 8');

        $this->view('pages/admin/overview', [
            'meta' => ['title' => 'Přehled'],
            'nav' => 'overview',
            'stats' => compact('users', 'new30', 'active7', 'verified', 'published', 'drafts'),
            'series' => $series,
            'recent' => $recent,
        ], 'admin');
    }
}
