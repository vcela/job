<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Account\AccountData;
use App\Account\Google;
use App\Account\Totp;
use App\Account\TwoFactor;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Events;
use App\Core\Mailer;
use App\Core\RateLimit;
use App\Core\Session;

final class AccountSettings extends Controller
{
    private function account(): array
    {
        return Db::one('SELECT id, email, name, role, password_hash, password_set, totp_enabled_at, google_sub, created_at FROM users WHERE id = ?', [Auth::id()]) ?? [];
    }

    private function here(string $anchor = ''): string
    {
        return url('/app/ucet') . ($anchor !== '' ? '#' . $anchor : '');
    }

    /** Password check for sensitive actions; accounts created via Google confirm with their e-mail instead. */
    private function confirmIdentity(array $u, string $anchor): void
    {
        if (!RateLimit::hit('account_confirm', (string) $u['id'], 10, 900)) {
            $this->back($this->here($anchor), 'error', t('auth.too_many'));
        }
        if ((int) $u['password_set'] === 1) {
            if (!password_verify((string) ($this->request->post['password'] ?? ''), (string) $u['password_hash'])) {
                $this->back($this->here($anchor), 'error', t('account.wrong_password'));
            }
        } elseif (mb_strtolower($this->request->input('confirm_email')) !== $u['email']) {
            $this->back($this->here($anchor), 'error', t('account.wrong_email'));
        }
    }

    public function index(): void
    {
        $u = $this->account();
        $setup = null;
        if ($u['totp_enabled_at'] === null && $this->request->input('2fa') === 'nastavit') {
            $secret = Session::get('2fa_setup');
            if (!is_string($secret)) {
                $secret = Totp::secret();
                Session::set('2fa_setup', $secret);
            }
            $setup = ['secret' => $secret, 'uri' => Totp::uri($secret, $u['email'])];
        }
        $codes = Session::get('2fa_codes');
        Session::forget('2fa_codes');
        $this->view('pages/app/account', [
            'meta' => ['title' => t('account.title'), 'robots' => 'noindex'],
            'nav' => 'account',
            'acct' => $u,
            'setup' => $setup,
            'codes' => is_array($codes) ? $codes : null,
            'recoveryLeft' => $u['totp_enabled_at'] !== null ? TwoFactor::recoveryLeft((int) $u['id']) : 0,
            'googleEnabled' => Google::enabled(),
            'lastAdmin' => AccountData::isLastAdmin((int) $u['id']),
        ], 'app');
    }

    public function password(): void
    {
        $u = $this->account();
        if ((int) $u['password_set'] === 1) {
            $this->confirmIdentity($u, 's-password');
        }
        $new = (string) ($this->request->post['new_password'] ?? '');
        if (mb_strlen($new) < 10) {
            $this->back($this->here('s-password'), 'error', t('auth.password_short'));
        }
        Db::run('UPDATE users SET password_hash = ?, password_set = 1 WHERE id = ?', [Auth::hash($new), $u['id']]);
        Events::track('password_changed');
        Session::flash('success', t('auth.password_changed'));
        redirect($this->here('s-password'));
    }

    public function enable2fa(): void
    {
        $u = $this->account();
        $secret = Session::get('2fa_setup');
        if (!is_string($secret) || $u['totp_enabled_at'] !== null) {
            redirect($this->here('s-2fa'));
        }
        if (!RateLimit::hit('2fa_setup', (string) $u['id'], 10, 900)) {
            $this->back($this->here('s-2fa'), 'error', t('auth.too_many'));
        }
        if (Totp::verify($secret, $this->request->input('code')) === null) {
            $this->back(url('/app/ucet') . '?2fa=nastavit#s-2fa', 'error', t('account.2fa_bad_code'));
        }
        $codes = TwoFactor::enable((int) $u['id'], $secret);
        Session::forget('2fa_setup');
        Session::set('2fa_codes', $codes);
        Events::track('2fa_enabled');
        Mailer::send($u['email'], t('account.mail_2fa_on_subject'), t('account.mail_2fa_on_body'));
        Session::flash('success', t('account.2fa_on'));
        redirect($this->here('s-2fa'));
    }

    public function disable2fa(): void
    {
        $u = $this->account();
        $this->confirmIdentity($u, 's-2fa');
        if (!TwoFactor::check((int) $u['id'], $this->request->input('code'))) {
            $this->back($this->here('s-2fa'), 'error', t('account.2fa_bad_code'));
        }
        TwoFactor::disable((int) $u['id']);
        Events::track('2fa_disabled');
        Mailer::send($u['email'], t('account.mail_2fa_off_subject'), t('account.mail_2fa_off_body'));
        Session::flash('success', t('account.2fa_off'));
        redirect($this->here('s-2fa'));
    }

    public function newCodes(): void
    {
        $u = $this->account();
        if ($u['totp_enabled_at'] === null) {
            redirect($this->here('s-2fa'));
        }
        $this->confirmIdentity($u, 's-2fa');
        Session::set('2fa_codes', TwoFactor::newRecoveryCodes((int) $u['id']));
        redirect($this->here('s-2fa'));
    }

    public function unlinkGoogle(): void
    {
        $u = $this->account();
        if ((int) $u['password_set'] !== 1) {
            $this->back($this->here('s-google'), 'error', t('account.google_need_password'));
        }
        Db::run('UPDATE users SET google_sub = NULL WHERE id = ?', [$u['id']]);
        Session::flash('success', t('account.google_unlinked'));
        redirect($this->here('s-google'));
    }

    public function export(): void
    {
        $id = (int) Auth::id();
        if (!RateLimit::hit('export', (string) $id, 10, 3600)) {
            $this->back($this->here('s-data'), 'error', t('auth.too_many'));
        }
        Events::track('data_exported');
        $json = json_encode(AccountData::export($id), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="job-ikigai-data-' . gmdate('Y-m-d') . '.json"');
        header('Cache-Control: no-store');
        echo $json;
    }

    public function delete(): void
    {
        $u = $this->account();
        if (AccountData::isLastAdmin((int) $u['id'])) {
            $this->back($this->here('s-delete'), 'error', t('account.delete_last_admin'));
        }
        $this->confirmIdentity($u, 's-delete');
        if ($this->request->input('really') !== '1') {
            $this->back($this->here('s-delete'), 'error', t('account.delete_tick'));
        }
        $email = $u['email'];
        AccountData::delete((int) $u['id']);
        Events::track('account_deleted');
        Auth::logout();
        Mailer::send($email, t('account.mail_deleted_subject'), t('account.mail_deleted_body'));
        Session::flash('success', t('account.deleted'));
        redirect(url('/'));
    }
}
