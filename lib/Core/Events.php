<?php
declare(strict_types=1);

namespace App\Core;

// Pseudonymous product analytics. Never stores e-mails, names or IPs.
final class Events
{
    public const MIN_GROUP = 5;

    public static function track(string $type, array $props = [], ?int $userId = null): void
    {
        try {
            $userId ??= Auth::id();
            Db::insert('events', [
                'user_hash' => $userId ? self::hashUser($userId) : null,
                'type' => substr($type, 0, 64),
                'props' => $props ? json_encode($props, JSON_UNESCAPED_UNICODE) : null,
                'lang' => Lang::current(),
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            error_log('Event tracking failed: ' . $e->getMessage());
        }
    }

    public static function hashUser(int $userId): string
    {
        return substr(hash_hmac('sha256', (string) $userId, (string) Config::get('security.app_key', 'dev')), 0, 32);
    }
}
