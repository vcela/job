<?php
declare(strict_types=1);

namespace App\Play;

use App\Core\Db;

/** Shareable snapshots of a result. The payload is copied at share time, so later profile edits do not leak. */
final class Share
{
    public const KINDS = ['type', 'ikigai', 'journey'];

    public static function create(?int $userId, string $kind, array $payload): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(12)), '+/', '-_'), '=');
        Db::insert('shares', ['token' => $token, 'user_id' => $userId, 'kind' => $kind, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE)]);
        return $token;
    }

    public static function find(string $token): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{16}$/', $token)) {
            return null;
        }
        $row = Db::one('SELECT * FROM shares WHERE token = ?', [$token]);
        if ($row === null) {
            return null;
        }
        $row['payload'] = json_decode((string) $row['payload'], true) ?: [];
        return $row;
    }

    public static function seen(int $id): void
    {
        Db::run('UPDATE shares SET views = views + 1 WHERE id = ?', [$id]);
    }

    public static function delete(int $userId, string $token): bool
    {
        $ok = Db::run('DELETE FROM shares WHERE token = ? AND user_id = ?', [$token, $userId]) > 0;
        if ($ok) {
            @unlink(OgImage::path($token));
        }
        return $ok;
    }

    public static function mine(int $userId): array
    {
        return Db::all('SELECT token, kind, views, created_at FROM shares WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$userId]);
    }
}
