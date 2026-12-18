<?php
declare(strict_types=1);

namespace App\Feeds\Sources;

use App\Feeds\Query;
use App\Feeds\Source;

/** Arbeitnow public job board API (Germany and remote, English-friendly). No search parameter: filtered locally. */
final class Arbeitnow extends Source
{
    public function key(): string { return 'arbeitnow'; }
    public function label(): string { return 'Arbeitnow'; }
    public function site(): string { return 'https://www.arbeitnow.com/'; }

    public function covers(Query $q): bool
    {
        return $q->country === 'DE' || $q->remote;
    }

    public function request(Query $q): array
    {
        return ['url' => 'https://www.arbeitnow.com/api/job-board-api?page=1'];
    }

    public function parse(string $body, Query $q): array
    {
        $out = [];
        foreach ($this->json($body)['data'] ?? [] as $j) {
            $text = ($j['title'] ?? '') . ' ' . implode(' ', (array) ($j['tags'] ?? [])) . ' ' . ($j['company_name'] ?? '');
            if (!$q->matches($text) || ($q->remote && empty($j['remote']))) {
                continue;
            }
            if ($q->location !== '' && !$q->remote && stripos((string) ($j['location'] ?? ''), $q->location) === false) {
                continue;
            }
            $row = $this->row([
                'ext_id' => $j['slug'] ?? '',
                'title' => $j['title'] ?? '',
                'company' => $j['company_name'] ?? null,
                'location' => $j['location'] ?? null,
                'country' => 'DE',
                'remote' => !empty($j['remote']),
                'url' => $j['url'] ?? '',
                'snippet' => $j['description'] ?? null,
                'posted_at' => $j['created_at'] ?? null,
            ]);
            if ($row) {
                $out[] = $row;
            }
        }
        return $out;
    }
}
