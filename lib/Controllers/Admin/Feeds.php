<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Config;
use App\Core\Db;
use App\Core\Session;
use App\Core\Settings;
use App\Feeds\Ats;
use App\Feeds\Fetch;
use App\Feeds\Query;
use App\Feeds\Sources;
use App\Notify\Cron;
use App\Notify\WebPush;

/** Admin → Zdroje a upozornění: job sources, careers feeds, cron and web push keys. */
final class Feeds extends Controller
{
    private const SAMPLE = [
        'ba' => ['Projektmanager', 'DE', 'Berlin', false],
        'arbeitnow' => ['developer', 'DE', '', false],
        'remotive' => ['designer', null, '', true],
        'adzuna' => ['project manager', 'DE', '', false],
        'jooble' => ['projektový manažer', 'CZ', '', false],
    ];

    public function index(): void
    {
        $this->view('pages/admin/feeds', [
            'meta' => ['title' => 'Zdroje a upozornění', 'robots' => 'noindex'],
            'nav' => 'feeds',
            'sources' => Sources::all(),
            'enabled' => Sources::enabledKeys(),
            'tests' => Session::get('feed_tests') ?? [],
            'atsTest' => Session::get('ats_test'),
            'lastRun' => Settings::get('cron.last_run'),
            'lastResult' => json_decode(Settings::get('cron.last_result'), true) ?: [],
            'cronKey' => (string) Config::get('cron_key', '') !== '',
            'pushReady' => WebPush::ready(),
            'fake' => Fetch::fake(),
            'counts' => [
                'jobs' => (int) Db::value('SELECT COUNT(*) FROM feed_jobs'),
                'searches' => (int) Db::value('SELECT COUNT(*) FROM saved_searches'),
                'companies' => (int) Db::value('SELECT COUNT(*) FROM companies WHERE ats IS NOT NULL'),
                'subs' => (int) Db::value('SELECT COUNT(*) FROM push_subscriptions'),
                'notifications' => (int) Db::value('SELECT COUNT(*) FROM notifications WHERE created_at >= NOW() - INTERVAL 7 DAY'),
            ],
            'atsErrors' => Db::all('SELECT name, ats, ats_slug, ats_error, ats_checked FROM companies WHERE ats_error IS NOT NULL ORDER BY ats_checked DESC LIMIT 10'),
        ], 'admin');
        Session::forget('feed_tests');
        Session::forget('ats_test');
    }

    public function save(): void
    {
        $keys = array_keys(Sources::all());
        $on = array_values(array_intersect($keys, (array) ($this->request->post['enabled'] ?? [])));
        Settings::set('feeds.enabled', implode(',', $on));
        Session::flash('success', 'Zdroje jsou uložené.');
        redirect(url('/admin/zdroje'));
    }

    /** Runs one sample query per source (or one chosen source) and shows count, time and error. */
    public function test(): void
    {
        $only = $this->request->input('source');
        $requests = [];
        $sources = Sources::all();
        foreach ($sources as $key => $s) {
            if (($only !== '' && $only !== $key) || !$s->configured()) {
                continue;
            }
            [$q, $c, $l, $r] = self::SAMPLE[$key];
            $query = new Query($q, $c, $l, $r);
            $requests[$key] = $s->request($query);
            $queries[$key] = $query;
        }
        $out = [];
        foreach ($requests ? Fetch::run($requests) : [] as $key => $res) {
            $row = ['ms' => $res['ms'], 'status' => $res['status'], 'count' => 0, 'error' => $res['error'], 'sample' => null];
            if ($res['status'] >= 200 && $res['status'] < 300) {
                try {
                    $rows = $sources[$key]->parse($res['body'], $queries[$key]);
                    $row['count'] = count($rows);
                    $row['sample'] = $rows[0]['title'] ?? null;
                } catch (\Throwable $e) {
                    $row['error'] = $e->getMessage();
                }
            } elseif ($row['error'] === '') {
                $row['error'] = 'HTTP ' . $res['status'];
            }
            $out[$key] = $row;
        }
        Session::set('feed_tests', $out);
        redirect(url('/admin/zdroje') . '#zdroje');
    }

    public function atsTest(): void
    {
        $url = $this->request->input('url');
        $d = Ats::detect($url);
        $result = ['url' => $url, 'ats' => $d[0] ?? null, 'slug' => $d[1] ?? null, 'count' => 0, 'error' => null, 'sample' => []];
        if ($d) {
            $res = Fetch::run([$d[0] => Ats::request($d[0], $d[1])], 15)[$d[0]];
            try {
                if ($res['status'] < 200 || $res['status'] >= 300) {
                    throw new \RuntimeException($res['error'] ?: 'HTTP ' . $res['status']);
                }
                $rows = Ats::parse($d[0], $d[1], $res['body']);
                $result['count'] = count($rows);
                $result['sample'] = array_slice(array_column($rows, 'title'), 0, 5);
            } catch (\Throwable $e) {
                $result['error'] = $e->getMessage();
            }
        }
        Session::set('ats_test', $result);
        redirect(url('/admin/zdroje') . '#ats');
    }

    public function cron(): void
    {
        set_time_limit(600);
        Cron::run();
        Session::flash('success', 'Úlohy proběhly.');
        redirect(url('/admin/zdroje') . '#cron');
    }

    public function vapid(): void
    {
        if (WebPush::ready() && $this->request->input('confirm') !== '1') {
            Session::flash('error', 'Klíče už existují. Pro vytvoření nových zaškrtni potvrzení.');
            redirect(url('/admin/zdroje') . '#push');
        }
        WebPush::generateKeys();
        Db::run('DELETE FROM push_subscriptions');
        Session::flash('success', 'Klíče pro web push jsou vytvořené.');
        redirect(url('/admin/zdroje') . '#push');
    }
}
