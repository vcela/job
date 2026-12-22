<?php
declare(strict_types=1);

namespace App\Relocate;

use App\Core\Db;
use App\Core\Lang;

/** M15: static relocation cards (see countries.php). */
final class Relocate
{
    public const REVIEWED = '2026-12-22';

    // CZK for one unit; rough planning rates, not exchange quotes.
    public const RATES = ['CZK' => 1.0, 'EUR' => 24.5, 'CHF' => 26.0, 'GBP' => 28.0, 'PLN' => 5.8, 'DKK' => 3.3, 'SEK' => 2.2, 'NOK' => 2.1, 'CAD' => 17.0, 'AUD' => 15.5, 'NZD' => 14.0];

    private static ?array $raw = null;

    private static function raw(): array
    {
        if (self::$raw === null) {
            self::$raw = require __DIR__ . '/countries.php';
            foreach (glob(__DIR__ . '/more/*.php') ?: [] as $file) {
                self::$raw += require $file;
            }
        }
        return self::$raw;
    }

    /** @return list<string> lowercase country codes */
    public const REGIONS = [
        'near' => ['cz', 'sk', 'pl', 'de', 'at', 'ch'],
        'west' => ['nl', 'be', 'lu', 'fr', 'ie', 'gb'],
        'south' => ['it', 'es', 'pt'],
        'north' => ['dk', 'se', 'no', 'fi'],
        'overseas' => ['ca', 'au', 'nz'],
    ];

    /** @return array<string, list<array>> countries grouped by region, in region order. */
    public static function byRegion(array $countries): array
    {
        $out = array_fill_keys(array_keys(self::REGIONS), []);
        foreach (self::REGIONS as $region => $codes) {
            foreach ($codes as $code) {
                foreach ($countries as $c) {
                    if ($c['code'] === $code) {
                        $out[$region][] = $c;
                    }
                }
            }
        }
        return $out;
    }

    private static ?array $portals = null;

    /** Homepage of a job portal for a country, or null when unknown. */
    public static function portalUrl(string $name, string $code): ?string
    {
        self::$portals ??= require __DIR__ . '/portals.php';
        return self::$portals[$name . '@' . $code] ?? self::$portals[$name] ?? null;
    }

    public static function codes(): array
    {
        return array_keys(self::raw());
    }

    public static function find(string $code, ?string $lang = null): ?array
    {
        $c = self::raw()[$code] ?? null;
        if ($c === null) {
            return null;
        }
        $lang ??= Lang::current();
        $text = $c[$lang] ?? $c['cs'];
        unset($c['cs'], $c['en']);
        return ['code' => $code, 'short' => strtoupper($code)] + $c + $text;
    }

    /** @return array<string,array> keyed by code */
    public static function all(?string $lang = null): array
    {
        $out = [];
        foreach (self::codes() as $code) {
            $out[$code] = self::find($code, $lang);
        }
        return $out;
    }

    public static function convert(float $amount, string $from, string $to): int
    {
        $value = $amount * (self::RATES[$from] ?? 1.0) / (self::RATES[$to] ?? 1.0);
        $step = $to === 'CZK' ? 500 : 50;
        return (int) (round($value / $step) * $step);
    }

    /** Midpoint of net pay minus midpoint of living cost, in the local currency. */
    public static function leftover(array $country): int
    {
        return (int) round((array_sum($country['net']) - array_sum($country['cost'])) / 2);
    }

    /**
     * What the profile says about moving: target countries, minimum gross salary and a hint per country.
     * @return array{targets:list<string>, min_salary:?int, currency:string, hints:array<string,array{amount:int,verdict:string}>}
     */
    public static function personal(int $userId): array
    {
        $p = Db::one('SELECT relocate_countries, min_salary, currency FROM profiles WHERE user_id = ?', [$userId]) ?? [];
        $targets = array_values(array_intersect(
            array_map('strtolower', explode(',', (string) ($p['relocate_countries'] ?? ''))),
            self::codes()
        ));
        $min = !empty($p['min_salary']) ? (int) $p['min_salary'] : null;
        $currency = isset(self::RATES[$p['currency'] ?? '']) ? $p['currency'] : (Lang::current() === 'cs' ? 'CZK' : 'EUR');
        $hints = [];
        if ($min !== null) {
            foreach (self::all() as $code => $c) {
                $amount = self::convert($min, $currency, $c['currency']);
                $verdict = $amount < $c['gross'][0] ? 'below' : ($amount > $c['gross'][1] ? 'above' : 'within');
                $hints[$code] = ['amount' => $amount, 'verdict' => $verdict];
            }
        }
        return ['targets' => $targets, 'min_salary' => $min, 'currency' => $currency, 'hints' => $hints];
    }
}
