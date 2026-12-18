<?php
declare(strict_types=1);

namespace App\Feeds\Sources;

use App\Feeds\Query;
use App\Feeds\Source;

/** Adzuna search API (needs app_id and app_key in config.php). Covers DE, AT, CH, IT, ES, GB. */
final class Adzuna extends Source
{
    private const COUNTRIES = ['DE' => 'de', 'AT' => 'at', 'CH' => 'ch', 'IT' => 'it', 'ES' => 'es', 'GB' => 'gb'];
    private const CURRENCY = ['DE' => 'EUR', 'AT' => 'EUR', 'IT' => 'EUR', 'ES' => 'EUR', 'CH' => 'CHF', 'GB' => 'GBP'];

    public function key(): string { return 'adzuna'; }
    public function label(): string { return 'Adzuna'; }
    public function site(): string { return 'https://www.adzuna.com/'; }

    public function configured(): bool
    {
        return self::cfg('feeds.adzuna.app_id') !== '' && self::cfg('feeds.adzuna.app_key') !== '';
    }

    public function covers(Query $q): bool
    {
        return isset(self::COUNTRIES[$q->country ?? '']);
    }

    public function request(Query $q): array
    {
        $params = [
            'app_id' => self::cfg('feeds.adzuna.app_id'),
            'app_key' => self::cfg('feeds.adzuna.app_key'),
            'what' => $q->q,
            'results_per_page' => 50,
            'max_days_old' => 30,
            'content-type' => 'application/json',
        ];
        if ($q->location !== '') {
            $params['where'] = $q->location;
        }
        return ['url' => 'https://api.adzuna.com/v1/api/jobs/' . self::COUNTRIES[$q->country] . '/search/1?' . http_build_query($params)];
    }

    public function parse(string $body, Query $q): array
    {
        $out = [];
        foreach ($this->json($body)['results'] ?? [] as $j) {
            $predicted = !empty($j['salary_is_predicted']) && $j['salary_is_predicted'] !== '0';
            $row = $this->row([
                'ext_id' => (string) ($j['id'] ?? ''),
                'title' => $j['title'] ?? '',
                'company' => $j['company']['display_name'] ?? null,
                'location' => $j['location']['display_name'] ?? null,
                'country' => $q->country,
                'url' => $j['redirect_url'] ?? '',
                'salary_min' => $predicted ? null : ($j['salary_min'] ?? null),
                'salary_max' => $predicted ? null : ($j['salary_max'] ?? null),
                'currency' => self::CURRENCY[$q->country] ?? null,
                'snippet' => $j['description'] ?? null,
                'posted_at' => $j['created'] ?? null,
            ]);
            if ($row) {
                // Adzuna reports yearly salaries; the app works with monthly gross.
                foreach (['salary_min', 'salary_max'] as $k) {
                    if ($row[$k] !== null && $row[$k] > 20000) {
                        $row[$k] = (int) round($row[$k] / 12);
                    }
                }
                $out[] = $row;
            }
        }
        return $out;
    }
}
