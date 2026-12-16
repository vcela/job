<?php
declare(strict_types=1);

namespace App\Core;

final class Lang
{
    private static string $lang = 'cs';
    private static array $strings = [];

    public static function set(string $lang): void
    {
        if (!in_array($lang, Config::get('langs', ['cs']), true)) {
            $lang = Config::get('default_lang', 'cs');
        }
        self::$lang = $lang;
        $file = ROOT . "/lang/$lang.php";
        self::$strings = is_file($file) ? require $file : [];
    }

    public static function current(): string
    {
        return self::$lang;
    }

    public static function t(string $key, array $vars = []): string
    {
        $s = self::$strings[$key] ?? $key;
        foreach ($vars as $k => $v) {
            $s = str_replace('{' . $k . '}', (string) $v, $s);
        }
        return $s;
    }
}
