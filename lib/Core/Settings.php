<?php
declare(strict_types=1);

namespace App\Core;

/** Key/value settings stored in app_settings, editable in the admin. */
final class Settings
{
    private static ?array $cache = null;

    public static function get(string $key, string $default = ''): string
    {
        if (self::$cache === null) {
            try {
                self::$cache = array_column(Db::all('SELECT `key`, `value` FROM app_settings'), 'value', 'key');
            } catch (\Throwable) {
                self::$cache = [];
            }
        }
        return (string) (self::$cache[$key] ?? $default);
    }

    public static function set(string $key, string $value): void
    {
        Db::run('INSERT INTO app_settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)', [$key, $value]);
        self::$cache = null;
    }
}
