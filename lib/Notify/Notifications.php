<?php
declare(strict_types=1);

namespace App\Notify;

use App\Core\Db;

final class Notifications
{
    public const DIGESTS = ['off', 'daily', 'weekly'];

    public static function add(int $userId, string $type, string $title, ?string $body, ?string $url): int
    {
        return Db::insert('notifications', [
            'user_id' => $userId,
            'type' => $type,
            'title' => mb_substr($title, 0, 200),
            'body' => $body !== null ? mb_substr($body, 0, 500) : null,
            'url' => $url !== null ? mb_substr($url, 0, 300) : null,
        ]);
    }

    public static function unread(int $userId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    public static function latest(int $userId, int $limit = 50): array
    {
        return Db::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $limit), [$userId]);
    }

    public static function markAllRead(int $userId): void
    {
        Db::run('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    public static function prefs(int $userId): array
    {
        return Db::one('SELECT * FROM notification_prefs WHERE user_id = ?', [$userId])
            ?? ['user_id' => $userId, 'push' => 1, 'digest' => 'weekly', 'quiet_from' => 21, 'quiet_to' => 8, 'last_digest' => null];
    }

    public static function savePrefs(int $userId, array $in): void
    {
        $hour = static fn($v, int $d): int => is_numeric($v) && (int) $v >= 0 && (int) $v <= 23 ? (int) $v : $d;
        Db::run(
            'INSERT INTO notification_prefs (user_id, push, digest, quiet_from, quiet_to) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE push = VALUES(push), digest = VALUES(digest), quiet_from = VALUES(quiet_from), quiet_to = VALUES(quiet_to)',
            [
                $userId,
                ($in['push'] ?? '') === '1' ? 1 : 0,
                in_array($in['digest'] ?? '', self::DIGESTS, true) ? $in['digest'] : 'weekly',
                $hour($in['quiet_from'] ?? null, 21),
                $hour($in['quiet_to'] ?? null, 8),
            ]
        );
    }

    public static function quiet(array $prefs, int $hour): bool
    {
        $from = (int) $prefs['quiet_from'];
        $to = (int) $prefs['quiet_to'];
        if ($from === $to) {
            return false;
        }
        return $from < $to ? ($hour >= $from && $hour < $to) : ($hour >= $from || $hour < $to);
    }

    public static function subscribe(int $userId, string $endpoint, string $p256dh, string $auth): bool
    {
        $okUrl = str_starts_with($endpoint, 'https://') && strlen($endpoint) <= 700 && filter_var($endpoint, FILTER_VALIDATE_URL);
        if (!$okUrl || strlen(WebPush::unb64($p256dh)) !== 65 || strlen(WebPush::unb64($auth)) !== 16) {
            return false;
        }
        Db::run('DELETE FROM push_subscriptions WHERE endpoint = ?', [$endpoint]);
        Db::insert('push_subscriptions', ['user_id' => $userId, 'endpoint' => $endpoint, 'p256dh' => $p256dh, 'auth' => $auth]);
        return true;
    }

    public static function unsubscribe(int $userId, string $endpoint): void
    {
        Db::run('DELETE FROM push_subscriptions WHERE user_id = ? AND endpoint = ?', [$userId, $endpoint]);
    }

    public static function devices(int $userId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM push_subscriptions WHERE user_id = ?', [$userId]);
    }
}
