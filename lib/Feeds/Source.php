<?php
declare(strict_types=1);

namespace App\Feeds;

use App\Core\Config;

/** One external job source. request() describes the HTTP call, parse() turns the answer into rows. */
abstract class Source
{
    abstract public function key(): string;

    abstract public function label(): string;

    abstract public function site(): string;

    /** Does this source make sense for the query (country, remote)? */
    abstract public function covers(Query $q): bool;

    /** @return array{url: string, method?: string, headers?: list<string>, body?: string} */
    abstract public function request(Query $q): array;

    /** @return list<array> normalised rows for feed_jobs */
    abstract public function parse(string $body, Query $q): array;

    public function configured(): bool
    {
        return true;
    }

    protected static function cfg(string $key): string
    {
        return trim((string) Config::get($key, ''));
    }

    protected function json(string $body): array
    {
        $d = json_decode($body, true);
        if (!is_array($d)) {
            throw new \RuntimeException('Invalid JSON');
        }
        return $d;
    }

    /** Fills defaults and cleans one row. */
    protected function row(array $r): ?array
    {
        $title = Text::plain((string) ($r['title'] ?? ''), 255);
        $url = Text::url($r['url'] ?? null);
        $ext = trim((string) ($r['ext_id'] ?? ''));
        if ($title === null || $url === null) {
            return null;
        }
        $company = Text::plain($r['company'] ?? null, 160);
        $location = Text::plain($r['location'] ?? null, 160);
        $num = static fn($v): ?int => is_numeric($v) && (float) $v > 0 ? (int) round((float) $v) : null;
        return [
            'source' => $this->key(),
            'ext_id' => mb_substr($ext !== '' ? $ext : sha1($url), 0, 120),
            'hash' => Text::hash($title, $company, $location),
            'title' => $title,
            'company' => $company,
            'location' => $location,
            'country' => isset($r['country']) && preg_match('/^[A-Z]{2}$/', strtoupper((string) $r['country'])) ? strtoupper((string) $r['country']) : null,
            'remote' => !empty($r['remote']) ? 1 : 0,
            'salary_min' => $num($r['salary_min'] ?? null),
            'salary_max' => $num($r['salary_max'] ?? null),
            'currency' => isset($r['currency']) && preg_match('/^[A-Z]{3}$/', (string) $r['currency']) ? $r['currency'] : null,
            'url' => $url,
            'snippet' => Text::plain($r['snippet'] ?? null, 600),
            'posted_at' => Text::date($r['posted_at'] ?? null),
        ];
    }
}
