<?php
declare(strict_types=1);

namespace App\Account;

use App\Core\Crypto;
use App\Core\Db;

/** Two-factor authentication state of a user: secret, confirmation, recovery codes. */
final class TwoFactor
{
    private const PURPOSE = 'totp';
    public const RECOVERY_COUNT = 8;

    public static function enabled(int $userId): bool
    {
        return Db::value('SELECT totp_enabled_at FROM users WHERE id = ?', [$userId]) !== null;
    }

    /** Pending secret during setup lives in the session until the first code is confirmed. */
    public static function enable(int $userId, string $secret): array
    {
        Db::run('UPDATE users SET totp_secret = ?, totp_enabled_at = UTC_TIMESTAMP(), totp_last_step = NULL WHERE id = ?', [Crypto::encrypt($secret, self::PURPOSE), $userId]);
        return self::newRecoveryCodes($userId);
    }

    public static function disable(int $userId): void
    {
        Db::run('UPDATE users SET totp_secret = NULL, totp_enabled_at = NULL, totp_last_step = NULL WHERE id = ?', [$userId]);
        Db::run('DELETE FROM user_recovery_codes WHERE user_id = ?', [$userId]);
    }

    /** @return list<string> plain codes, shown once */
    public static function newRecoveryCodes(int $userId): array
    {
        Db::run('DELETE FROM user_recovery_codes WHERE user_id = ?', [$userId]);
        $codes = [];
        for ($i = 0; $i < self::RECOVERY_COUNT; $i++) {
            $raw = strtolower(bin2hex(random_bytes(5)));
            $code = substr($raw, 0, 5) . '-' . substr($raw, 5, 5);
            $codes[] = $code;
            Db::insert('user_recovery_codes', ['user_id' => $userId, 'code_hash' => self::hashCode($code)]);
        }
        return $codes;
    }

    public static function recoveryLeft(int $userId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM user_recovery_codes WHERE user_id = ? AND used_at IS NULL', [$userId]);
    }

    private static function hashCode(string $code): string
    {
        return hash('sha256', strtolower(preg_replace('/[^a-z0-9]/i', '', $code) ?? ''));
    }

    /** Checks an authenticator code or an unused recovery code; marks either as used. */
    public static function check(int $userId, string $input): bool
    {
        $u = Db::one('SELECT totp_secret, totp_last_step FROM users WHERE id = ? AND totp_enabled_at IS NOT NULL', [$userId]);
        if (!$u) {
            return false;
        }
        $secret = Crypto::decrypt((string) $u['totp_secret'], self::PURPOSE);
        if ($secret !== null) {
            $step = Totp::verify($secret, $input, $u['totp_last_step'] !== null ? (int) $u['totp_last_step'] : null);
            if ($step !== null) {
                Db::run('UPDATE users SET totp_last_step = ? WHERE id = ?', [$step, $userId]);
                return true;
            }
        }
        $id = Db::value('SELECT id FROM user_recovery_codes WHERE user_id = ? AND code_hash = ? AND used_at IS NULL', [$userId, self::hashCode($input)]);
        if ($id) {
            Db::run('UPDATE user_recovery_codes SET used_at = UTC_TIMESTAMP() WHERE id = ?', [$id]);
            return true;
        }
        return false;
    }
}
