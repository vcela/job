<?php
declare(strict_types=1);

namespace App\Core;

final class RateLimit
{
    // Returns true when the action is still allowed, and records the hit.
    public static function hit(string $bucket, string $key, int $max, int $windowSeconds): bool
    {
        $k = hash('sha256', $bucket . '|' . $key);
        Db::run('DELETE FROM rate_limits WHERE expires_at < UTC_TIMESTAMP()');
        $count = (int) Db::value('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND key_hash = ?', [$bucket, $k]);
        if ($count >= $max) {
            return false;
        }
        Db::run(
            'INSERT INTO rate_limits (bucket, key_hash, expires_at) VALUES (?, ?, UTC_TIMESTAMP() + INTERVAL ? SECOND)',
            [$bucket, $k, $windowSeconds]
        );
        return true;
    }

    public static function clear(string $bucket, string $key): void
    {
        Db::run('DELETE FROM rate_limits WHERE bucket = ? AND key_hash = ?', [$bucket, hash('sha256', $bucket . '|' . $key)]);
    }
}
