<?php
declare(strict_types=1);

namespace App\Stats;

use App\Core\Config;
use App\Core\Db as CoreDb;

/** Which app paths may be counted. Anything else a browser reports is refused. */
final class Pages
{
    private const STATIC = ['/', '/blog', '/registrace', '/prihlaseni', '/zapomenute-heslo', '/podminky', '/soukromi', '/app', '/ai-radar'];

    public static function isKnown(string $path): bool
    {
        $langs = (array) Config::get('langs', ['cs', 'en']);
        $default = (string) Config::get('default_lang', 'cs');
        $lang = $default;
        if (preg_match('#^/([a-z]{2})(/.*)?$#', $path, $m) && $m[1] !== $default && in_array($m[1], $langs, true)) {
            $lang = $m[1];
            $path = $m[2] ?? '/';
        }
        $path = $path === '/' ? '/' : rtrim($path, '/');
        if (in_array($path, self::STATIC, true)) {
            return true;
        }
        if (preg_match('#^/ai-radar/([a-z0-9-]+)$#', $path, $m)) {
            return \App\Radar\Radar::exists($m[1]);
        }
        if (preg_match('#^/blog/kategorie/([a-z0-9-]+)$#', $path, $m)) {
            return CoreDb::value('SELECT 1 FROM article_categories WHERE slug = ?', [$m[1]]) !== null;
        }
        if (preg_match('#^/blog/([a-z0-9-]+)$#', $path, $m)) {
            return CoreDb::value(
                "SELECT 1 FROM articles WHERE lang = ? AND slug = ? AND status IN ('published','scheduled') AND published_at <= UTC_TIMESTAMP()",
                [$lang, $m[1]]
            ) !== null;
        }
        return false;
    }
}
