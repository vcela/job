<?php
declare(strict_types=1);

namespace App\Stats;

use App\Core\Db as CoreDb;

/** The statistics module's database calls, on the app's MariaDB connection. */
final class Db
{
    public static function run(string $sql, array $params = []): int
    {
        return CoreDb::run($sql, $params);
    }

    public static function all(string $sql, array $params = []): array
    {
        return CoreDb::all($sql, $params);
    }

    public static function one(string $sql, array $params = []): ?array
    {
        return CoreDb::one($sql, $params);
    }

    public static function value(string $sql, array $params = []): mixed
    {
        return CoreDb::value($sql, $params);
    }

    public static function meta(string $name): ?string
    {
        $value = self::value('SELECT value FROM stats_meta WHERE name = ?', [$name]);
        return $value === null ? null : (string) $value;
    }

    public static function setMeta(string $name, string $value): void
    {
        self::run('INSERT INTO stats_meta (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$name, $value]);
    }
}
