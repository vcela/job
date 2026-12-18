<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Events;
use App\Core\RateLimit;
use App\Core\Session;
use App\Notify\Notifications as Repo;
use App\Notify\WebPush;

final class Notifications extends Controller
{
    public function index(): void
    {
        $userId = (int) Auth::id();
        $items = Repo::latest($userId);
        Repo::markAllRead($userId);
        $this->view('pages/app/notifications', [
            'meta' => ['title' => t('notify.title'), 'robots' => 'noindex'],
            'nav' => 'notifications',
            'items' => $items,
            'prefs' => Repo::prefs($userId),
            'devices' => Repo::devices($userId),
            'vapid' => WebPush::ready() ? WebPush::publicKey() : '',
        ], 'app');
    }

    public function prefs(): void
    {
        Repo::savePrefs((int) Auth::id(), $this->request->post);
        Session::flash('success', t('form.saved'));
        redirect(url('/app/upozorneni') . '#nastaveni');
    }

    /** Called by push-toggle.js with the browser's PushSubscription. */
    public function subscribe(): void
    {
        $ok = Repo::subscribe((int) Auth::id(), $this->request->input('endpoint'), $this->request->input('p256dh'), $this->request->input('auth'));
        if ($ok) {
            Events::track('push_on');
        }
        $this->json(['ok' => $ok], $ok ? 200 : 422);
    }

    public function unsubscribe(): void
    {
        Repo::unsubscribe((int) Auth::id(), $this->request->input('endpoint'));
        $this->json(['ok' => true]);
    }

    public function test(): void
    {
        $userId = (int) Auth::id();
        if (!WebPush::ready() || !RateLimit::hit('push_test', (string) $userId, 5, 3600)) {
            $this->json(['ok' => false], 429);
        }
        $subs = \App\Core\Db::all('SELECT * FROM push_subscriptions WHERE user_id = ?', [$userId]);
        $msgs = array_map(static fn($s) => ['sub' => $s, 'payload' => ['title' => t('notify.test_title'), 'body' => t('notify.test_body'), 'url' => url('/app/upozorneni')]], $subs);
        $codes = $msgs ? WebPush::send($msgs) : [];
        $this->json(['ok' => (bool) array_filter($codes, static fn($c) => $c >= 200 && $c < 300)]);
    }

    private function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data);
        exit;
    }
}
