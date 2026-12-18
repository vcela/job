<?php
declare(strict_types=1);

namespace App\Feeds;

use App\Core\Settings;

final class Sources
{
    private const CLASSES = [
        Sources\Bundesagentur::class,
        Sources\Arbeitnow::class,
        Sources\Remotive::class,
        Sources\Adzuna::class,
        Sources\Jooble::class,
    ];

    /** @return array<string, Source> every known source, enabled or not */
    public static function all(): array
    {
        $out = [];
        foreach (self::CLASSES as $class) {
            $s = new $class();
            $out[$s->key()] = $s;
        }
        return $out;
    }

    /** @return list<string> */
    public static function enabledKeys(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) Settings::get('feeds.enabled', '')))));
    }

    /** @return array<string, Source> enabled, configured and relevant for the query */
    public static function for(Query $q): array
    {
        $enabled = self::enabledKeys();
        return array_filter(self::all(), static fn(Source $s): bool => in_array($s->key(), $enabled, true) && $s->configured() && $s->covers($q));
    }
}
