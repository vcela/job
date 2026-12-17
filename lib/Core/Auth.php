<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = Session::get('uid');
            if (is_int($id)) {
                self::$user = Db::one('SELECT id, email, name, role, locale, verified_at, created_at FROM users WHERE id = ? AND deleted_at IS NULL', [$id]);
                if (self::$user === null) {
                    Session::forget('uid');
                }
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('uid', (int) $user['id']);
        self::$loaded = false;
        Db::run('UPDATE users SET last_login_at = UTC_TIMESTAMP() WHERE id = ?', [$user['id']]);
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user = null;
    }

    public static function hash(string $password): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($password, $algo);
    }

    public static function attempt(string $email, string $password): ?array
    {
        $u = Db::one('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL', [mb_strtolower($email)]);
        // Constant-ish timing when the account does not exist.
        $hash = $u['password_hash'] ?? '$argon2id$v=19$m=65536,t=4,p=1$c29tZXNhbHRzb21lc2FsdA$J0dW2w3Yp0d4yG9c8vY6m0Yf4l2p8bqk4tYwq8lW1nQ';
        $ok = password_verify($password, $hash);
        if (!$u || !$ok) {
            return null;
        }
        if (password_needs_rehash($u['password_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) {
            Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [self::hash($password), $u['id']]);
        }
        return $u;
    }
}
