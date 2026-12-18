<?php
declare(strict_types=1);

namespace App\Feeds\Sources;

use App\Feeds\Query;
use App\Feeds\Source;

/** Jooble REST API. Each country needs its own key: config feeds.jooble.<CC>. */
final class Jooble extends Source
{
    private const NAMES = ['CZ' => 'Česká republika', 'DE' => 'Deutschland', 'AT' => 'Österreich', 'CH' => 'Schweiz', 'IT' => 'Italia', 'ES' => 'España', 'GB' => 'United Kingdom'];

    public function key(): string { return 'jooble'; }
    public function label(): string { return 'Jooble'; }
    public function site(): string { return 'https://jooble.org/'; }

    public function configured(): bool
    {
        foreach (array_keys(self::NAMES) as $c) {
            if (self::cfg('feeds.jooble.' . $c) !== '') {
                return true;
            }
        }
        return false;
    }

    public function covers(Query $q): bool
    {
        return $q->country !== null && self::cfg('feeds.jooble.' . $q->country) !== '';
    }

    public function request(Query $q): array
    {
        $host = $q->country === 'GB' ? 'uk.jooble.org' : strtolower((string) $q->country) . '.jooble.org';
        return [
            'url' => 'https://' . $host . '/api/' . rawurlencode(self::cfg('feeds.jooble.' . $q->country)),
            'method' => 'POST',
            'headers' => ['Content-Type: application/json'],
            'body' => (string) json_encode(['keywords' => $q->q, 'location' => $q->location !== '' ? $q->location : self::NAMES[$q->country], 'page' => '1', 'ResultOnPage' => '50'], JSON_UNESCAPED_UNICODE),
        ];
    }

    public function parse(string $body, Query $q): array
    {
        $out = [];
        foreach ($this->json($body)['jobs'] ?? [] as $j) {
            $row = $this->row([
                'ext_id' => (string) ($j['id'] ?? ''),
                'title' => $j['title'] ?? '',
                'company' => $j['company'] ?? null,
                'location' => $j['location'] ?? null,
                'country' => $q->country,
                'remote' => stripos((string) ($j['type'] ?? '') . ' ' . ($j['location'] ?? ''), 'remote') !== false,
                'url' => $j['link'] ?? '',
                'snippet' => trim(($j['salary'] ?? '') . ' ' . ($j['snippet'] ?? '')) ?: null,
                'posted_at' => $j['updated'] ?? null,
            ]);
            if ($row) {
                $out[] = $row;
            }
        }
        return $out;
    }
}
