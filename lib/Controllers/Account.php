<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Db;
use App\Core\Events;
use App\Core\Lang;
use App\Core\Mailer;
use App\Core\RateLimit;
use App\Core\Session;

final class Account extends Controller
{
    private const TERMS_VERSION = '2027-01';

    public function register(): void
    {
        if (Auth::check()) {
            redirect(url('/app'));
        }
        if ($this->request->isPost()) {
            $r = $this->request;
            $email = mb_strtolower($r->input('email'));
            $name = mb_substr($r->input('name'), 0, 120);
            $password = (string) ($r->post['password'] ?? '');
            $here = url('/registrace');

            if ($r->input('website') !== '') {
                redirect(url('/'));
            }
            if (!RateLimit::hit('register', $r->ip(), 5, 3600)) {
                $this->back($here, 'error', t('auth.too_many'));
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->back($here, 'error', t('auth.invalid_email'));
            }
            if (mb_strlen($password) < 10) {
                $this->back($here, 'error', t('auth.password_short'));
            }
            if ($r->input('terms') !== '1') {
                $this->back($here, 'error', t('auth.terms_required'));
            }
            if (Db::value('SELECT id FROM users WHERE email = ?', [$email])) {
                // Same message as success to avoid account enumeration.
                Session::flash('success', t('auth.check_email'));
                redirect(url('/prihlaseni'));
            }
            $id = Db::insert('users', [
                'email' => $email,
                'password_hash' => Auth::hash($password),
                'name' => $name,
                'locale' => Lang::current(),
            ]);
            Db::insert('consents', ['user_id' => $id, 'type' => 'terms', 'version' => self::TERMS_VERSION]);
            $this->sendToken($id, $email, 'verify');
            Events::track('signup', [], $id);
            $user = Db::one('SELECT * FROM users WHERE id = ?', [$id]);
            \App\Play\Test::claim($id);
            Auth::login($user);
            Session::flash('success', t('auth.welcome_verify'));
            redirect(url('/app'));
        }
        $this->view('pages/auth/register', ['meta' => ['title' => t('auth.register_title'), 'robots' => 'noindex']]);
    }

    public function login(bool $admin = false): void
    {
        $target = $admin ? url('/admin') : $this->safeNext();
        if (Auth::check() && (!$admin || Auth::isAdmin())) {
            redirect($target);
        }
        if ($this->request->isPost()) {
            $r = $this->request;
            $email = mb_strtolower($r->input('email'));
            $here = $admin ? url('/admin/prihlaseni') : url('/prihlaseni');
            if (!RateLimit::hit('login', $r->ip() . '|' . $email, 8, 900)) {
                $this->back($here, 'error', t('auth.too_many'));
            }
            $user = Auth::attempt($email, (string) ($r->post['password'] ?? ''));
            if (!$user || ($admin && $user['role'] !== 'admin')) {
                $this->back($here, 'error', t('auth.bad_credentials'));
            }
            RateLimit::clear('login', $r->ip() . '|' . $email);
            self::completeLogin($user, $admin, $target, $admin ? 'admin_login' : 'login');
        }
        $this->view('pages/auth/login', [
            'meta' => ['title' => $admin ? 'Administrace' : t('auth.login_title'), 'robots' => 'noindex'],
            'admin' => $admin,
            'next' => $this->request->input('next'),
        ], $admin ? 'admin-bare' : 'site');
    }

    /** Logs the user in, or asks for the second factor first when 2FA is on. */
    public static function completeLogin(array $user, bool $admin, string $target, string $event): never
    {
        if (!empty($user['totp_enabled_at'])) {
            Session::regenerate();
            Session::set('2fa', ['uid' => (int) $user['id'], 'admin' => $admin, 'target' => $target, 'event' => $event, 'at' => time()]);
            redirect(url('/prihlaseni/overeni'));
        }
        if (!$admin) {
            \App\Play\Test::claim((int) $user['id']);
        }
        Auth::login($user);
        Events::track($event, [], (int) $user['id']);
        redirect($target);
    }

    public function twoFactor(): void
    {
        $pending = Session::get('2fa');
        if (!is_array($pending) || time() - (int) $pending['at'] > 600) {
            Session::forget('2fa');
            Session::flash('error', t('account.2fa_expired'));
            redirect(url('/prihlaseni'));
        }
        if ($this->request->isPost()) {
            $uid = (int) $pending['uid'];
            if (!RateLimit::hit('2fa', (string) $uid, 6, 900)) {
                $this->back(url('/prihlaseni/overeni'), 'error', t('auth.too_many'));
            }
            if (!\App\Account\TwoFactor::check($uid, $this->request->input('code'))) {
                $this->back(url('/prihlaseni/overeni'), 'error', t('account.2fa_bad_code'));
            }
            RateLimit::clear('2fa', (string) $uid);
            Session::forget('2fa');
            $user = Db::one('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL', [$uid]);
            if (!$user) {
                redirect(url('/prihlaseni'));
            }
            if (!$pending['admin']) {
                \App\Play\Test::claim($uid);
            }
            Auth::login($user);
            Events::track((string) $pending['event'], ['2fa' => true], $uid);
            redirect((string) $pending['target']);
        }
        $this->view('pages/auth/two-factor', ['meta' => ['title' => t('account.2fa_login_title'), 'robots' => 'noindex']], $pending['admin'] ? 'admin-bare' : 'site');
    }

    public function adminLogin(): void
    {
        $this->login(true);
    }

    public function logout(): void
    {
        $wasAdmin = Auth::isAdmin();
        Auth::logout();
        redirect($wasAdmin ? url('/admin/prihlaseni') : url('/'));
    }

    public function verify(string $token): void
    {
        $row = $this->useToken($token, 'verify');
        if ($row) {
            Db::run('UPDATE users SET verified_at = COALESCE(verified_at, UTC_TIMESTAMP()) WHERE id = ?', [$row['user_id']]);
            Events::track('email_verified', [], (int) $row['user_id']);
            Session::flash('success', t('auth.verified'));
        } else {
            Session::flash('error', t('auth.token_invalid'));
        }
        redirect(Auth::check() ? url('/app') : url('/prihlaseni'));
    }

    public function forgot(): void
    {
        if ($this->request->isPost()) {
            $email = mb_strtolower($this->request->input('email'));
            if (RateLimit::hit('forgot', $this->request->ip(), 5, 3600)) {
                $u = Db::one('SELECT id, email FROM users WHERE email = ? AND deleted_at IS NULL', [$email]);
                if ($u) {
                    $this->sendToken((int) $u['id'], $u['email'], 'reset');
                }
            }
            Session::flash('success', t('auth.reset_sent'));
            redirect(url('/prihlaseni'));
        }
        $this->view('pages/auth/forgot', ['meta' => ['title' => t('auth.forgot_title'), 'robots' => 'noindex']]);
    }

    public function reset(string $token): void
    {
        $hash = hash('sha256', $token);
        $row = Db::one("SELECT * FROM user_tokens WHERE token_hash = ? AND purpose = 'reset' AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()", [$hash]);
        if (!$row) {
            Session::flash('error', t('auth.token_invalid'));
            redirect(url('/zapomenute-heslo'));
        }
        if ($this->request->isPost()) {
            $password = (string) ($this->request->post['password'] ?? '');
            if (mb_strlen($password) < 10) {
                $this->back(url('/nove-heslo/' . $token), 'error', t('auth.password_short'));
            }
            $this->useToken($token, 'reset');
            Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [Auth::hash($password), $row['user_id']]);
            Session::flash('success', t('auth.password_changed'));
            redirect(url('/prihlaseni'));
        }
        $this->view('pages/auth/reset', ['meta' => ['title' => t('auth.reset_title'), 'robots' => 'noindex'], 'token' => $token]);
    }

    private function sendToken(int $userId, string $email, string $purpose): void
    {
        $token = bin2hex(random_bytes(32));
        Db::insert('user_tokens', [
            'user_id' => $userId,
            'purpose' => $purpose,
            'token_hash' => hash('sha256', $token),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + ($purpose === 'verify' ? 172800 : 3600)),
        ]);
        $link = abs_url(($purpose === 'verify' ? '/overeni/' : '/nove-heslo/') . $token);
        Mailer::send($email, t("mail.{$purpose}_subject"), t("mail.{$purpose}_body", ['link' => $link]));
    }

    private function useToken(string $token, string $purpose): ?array
    {
        $row = Db::one(
            'SELECT * FROM user_tokens WHERE token_hash = ? AND purpose = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()',
            [hash('sha256', $token), $purpose]
        );
        if ($row) {
            Db::run('UPDATE user_tokens SET used_at = UTC_TIMESTAMP() WHERE id = ?', [$row['id']]);
        }
        return $row;
    }

    private function safeNext(): string
    {
        $next = $this->request->input('next');
        $base = base_path() . '/';
        if ($next !== '' && str_starts_with($next, $base) && !str_starts_with($next, '//') && !str_contains($next, '\\')) {
            return $next;
        }
        return url('/app');
    }
}
