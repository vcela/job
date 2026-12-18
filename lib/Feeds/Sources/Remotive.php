<?php
declare(strict_types=1);

namespace App\Feeds\Sources;

use App\Feeds\Query;
use App\Feeds\Source;

/** Remotive public API: remote jobs. Their terms ask for a link back and few requests, so results are cached. */
final class Remotive extends Source
{
    public function key(): string { return 'remotive'; }
    public function label(): string { return 'Remotive'; }
    public function site(): string { return 'https://remotive.com/'; }

    public function covers(Query $q): bool
    {
        return $q->remote;
    }

    public function request(Query $q): array
    {
        return ['url' => 'https://remotive.com/api/remote-jobs?' . http_build_query(['search' => $q->q, 'limit' => 50])];
    }

    public function parse(string $body, Query $q): array
    {
        $out = [];
        foreach ($this->json($body)['jobs'] ?? [] as $j) {
            $row = $this->row([
                'ext_id' => (string) ($j['id'] ?? ''),
                'title' => $j['title'] ?? '',
                'company' => $j['company_name'] ?? null,
                'location' => $j['candidate_required_location'] ?? 'Remote',
                'remote' => true,
                'url' => $j['url'] ?? '',
                'snippet' => trim(($j['salary'] ?? '') . ' ' . ($j['job_type'] ?? '')) ?: null,
                'posted_at' => $j['publication_date'] ?? null,
            ]);
            if ($row) {
                $out[] = $row;
            }
        }
        return $out;
    }
}
