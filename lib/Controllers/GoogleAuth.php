<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Account\Google;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Events;
use App\Core\HttpException;
use App\Core\Lang;
use App\Core\Session;

final class GoogleAuth extends Controller
{
    private const TERMS_VERSION = '2027-01';

    public function start(): void
    {
        if (!Google::enabled()) {
            throw new HttpException(404);
        }
        $flow = Google::start();
        Session::set('google', ['state' => $flow['state'], 'verifier' => $flow['verifier'], 'link' => Auth::check(), 'lang' => Lang::current(), 'at' => time()]);
        redirect($flow['url']);
    }

    public function callback(): void
    {
        $flow = Session::get('google');
        Session::forget('google');
        $lang = is_array($flow) ? (string) ($flow['lang'] ?? 'cs') : 'cs';
        $fail = static function (string $key) use ($lang): never {
            Session::flash('error', t($key));
            redirect(Auth::check() ? url('/app/ucet', $lang) : url('/prihlaseni', $lang));
        };
        $state = $this->request->input('state');
        if (!is_array($flow) || $state === '' || !hash_equals((string) $flow['state'], $state) || time() - (int) $flow['at'] > 600) {
            $fail('account.google_failed');
        }
        if ($this->request->input('error') !== '' || $this->request->input('code') === '') {
            $fail('account.google_cancelled');
        }
        try {
            $g = Google::finish($this->request->input('code'), (string) $flow['verifier']);
        } catch (\Throwable $e) {
            error_log('[google] ' . $e->getMessage());
            $fail('account.google_failed');
        }

        // Linking from the account settings page.
        if (!empty($flow['link']) && Auth::check()) {
            $owner = Db::value('SELECT id FROM users WHERE google_sub = ?', [$g['sub']]);
            if ($owner && (int) $owner !== Auth::id()) {
                $fail('account.google_taken');
            }
            Db::run('UPDATE users SET google_sub = ? WHERE id = ?', [$g['sub'], Auth::id()]);
            Session::flash('success', t('account.google_linked'));
            redirect(url('/app/ucet', $lang));
        }

        $user = Db::one('SELECT * FROM users WHERE google_sub = ? AND deleted_at IS NULL', [$g['sub']]);
        if (!$user && $g['email_verified']) {
            $user = Db::one('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL', [$g['email']]);
            if ($user) {
                Db::run('UPDATE users SET google_sub = ?, verified_at = COALESCE(verified_at, UTC_TIMESTAMP()) WHERE id = ?', [$g['sub'], $user['id']]);
            }
        }
        if (!$user) {
            if (!$g['email_verified']) {
                $fail('account.google_unverified');
            }
            $id = Db::insert('users', [
                'email' => $g['email'],
                'password_hash' => Auth::hash(bin2hex(random_bytes(32))),
                'password_set' => 0,
                'google_sub' => $g['sub'],
                'name' => $g['name'],
                'locale' => $lang,
                'verified_at' => gmdate('Y-m-d H:i:s'),
            ]);
            Db::insert('consents', ['user_id' => $id, 'type' => 'terms', 'version' => self::TERMS_VERSION]);
            Events::track('signup', ['via' => 'google'], $id);
            $user = Db::one('SELECT * FROM users WHERE id = ?', [$id]);
        }
        if ($user['role'] === 'admin') {
            // Admins sign in with password (and 2FA) on the admin login page only.
            $fail('account.google_admin');
        }
        Account::completeLogin($user, false, url('/app', $lang), 'login');
    }
}
