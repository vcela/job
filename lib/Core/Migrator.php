<?php
declare(strict_types=1);

namespace App\Core;

final class Migrator
{
    public static function ensureTable(): void
    {
        Db::pdo()->exec('CREATE TABLE IF NOT EXISTS migrations (name VARCHAR(190) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public static function pending(): array
    {
        self::ensureTable();
        $done = array_column(Db::all('SELECT name FROM migrations'), 'name');
        $files = glob(ROOT . '/migrations/*.sql') ?: [];
        sort($files);
        return array_values(array_filter(array_map('basename', $files), static fn($f) => !in_array($f, $done, true)));
    }

    // Applies pending migrations in order; returns the list that ran.
    public static function run(): array
    {
        $ran = [];
        foreach (self::pending() as $name) {
            $sql = (string) file_get_contents(ROOT . '/migrations/' . $name);
            foreach (self::split($sql) as $statement) {
                Db::pdo()->exec($statement);
            }
            Db::run('INSERT INTO migrations (name) VALUES (?)', [$name]);
            $ran[] = $name;
        }
        return $ran;
    }

    private static function split(string $sql): array
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? '';
        return array_values(array_filter(array_map('trim', explode(";\n", $sql . "\n"))));
    }
}
