<?php
declare(strict_types=1);

namespace App\Radar;

use App\Core\Lang;

/** Curated, static AI radar dataset (see professions.php). */
final class Radar
{
    public const REVIEWED = '2026-12-22';
    public const TRENDS = ['grow', 'transform', 'stable', 'decline'];
    public const CATEGORIES = ['office', 'it', 'science', 'creative', 'sales', 'health', 'education', 'services', 'legal', 'trades', 'industry', 'green', 'logistics', 'hospitality'];

    private static ?array $raw = null;

    private static function raw(): array
    {
        if (self::$raw === null) {
            self::$raw = require __DIR__ . '/professions.php';
            foreach (glob(__DIR__ . '/more/*.php') ?: [] as $file) {
                self::$raw += require $file;
            }
        }
        return self::$raw;
    }

    private static ?array $about = null;

    /** Plain description of what the job involves, keyed by slug and language. */
    private static function about(string $slug, string $lang): string
    {
        if (self::$about === null) {
            self::$about = [];
            foreach (glob(__DIR__ . '/about/*.php') ?: [] as $file) {
                self::$about += require $file;
            }
        }
        return self::$about[$slug][$lang] ?? self::$about[$slug]['cs'] ?? '';
    }

    private static function shape(string $slug, array $p, string $lang): array
    {
        $t = $p[$lang] ?? $p['cs'];
        $split = static fn(string $s): array => array_map('trim', explode('|', $s));
        return [
            'slug' => $slug,
            'cat' => $p['cat'],
            'trend' => $p['trend'],
            'exp' => $p['exp'],
            'horizon' => $p['horizon'],
            'demand' => $p['demand'],
            'related' => $p['related'],
            'name' => $t['name'],
            'summary' => $t['summary'],
            'about' => self::about($slug, $lang),
            'ai' => $split($t['ai']),
            'human' => $split($t['human']),
            'learn' => $split($t['learn']),
        ];
    }

    /** @return list<array> sorted: highest AI impact first within a trend, then by name. */
    public static function all(?string $lang = null): array
    {
        $lang ??= Lang::current();
        $out = [];
        foreach (self::raw() as $slug => $p) {
            $out[] = self::shape($slug, $p, $lang);
        }
        $coll = class_exists(\Collator::class) ? new \Collator($lang === 'cs' ? 'cs_CZ' : 'en_GB') : null;
        usort($out, static function (array $a, array $b) use ($coll): int {
            $byExp = ($b['exp'][0] + $b['exp'][1]) <=> ($a['exp'][0] + $a['exp'][1]);
            return $byExp ?: ($coll ? $coll->compare($a['name'], $b['name']) : strcmp($a['name'], $b['name']));
        });
        return $out;
    }

    public static function find(string $slug, ?string $lang = null): ?array
    {
        $p = self::raw()[$slug] ?? null;
        return $p === null ? null : self::shape($slug, $p, $lang ?? Lang::current());
    }

    public static function exists(string $slug): bool
    {
        return isset(self::raw()[$slug]);
    }

    public static function slugs(): array
    {
        return array_keys(self::raw());
    }

    /** @return array<string, list<array>> professions grouped by trend, filtered. */
    public static function grouped(?string $cat, string $query, ?string $trend): array
    {
        // Diacritics-insensitive, matches both language names and the slug ("zednik" finds "Zedník").
        $q = \App\Feeds\Text::fold(trim($query));
        $raw = self::raw();
        $groups = array_fill_keys(self::TRENDS, []);
        foreach (self::all() as $p) {
            if ($cat !== null && $p['cat'] !== $cat) {
                continue;
            }
            if ($trend !== null && $p['trend'] !== $trend) {
                continue;
            }
            $hay = $p['slug'] . ' ' . $p['name'] . ' ' . $p['summary'] . ' ' . $p['about'] . ' ' . ($raw[$p['slug']]['cs']['name'] ?? '') . ' ' . ($raw[$p['slug']]['en']['name'] ?? '');
            if ($q !== '' && !str_contains(\App\Feeds\Text::fold($hay), $q)) {
                continue;
            }
            $groups[$p['trend']][] = $p;
        }
        // Growing and stable lists start with the most AI-resilient jobs.
        $groups['grow'] = array_reverse($groups['grow']);
        $groups['stable'] = array_reverse($groups['stable']);
        return $groups;
    }
}
