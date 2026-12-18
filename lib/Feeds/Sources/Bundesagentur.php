<?php
declare(strict_types=1);

namespace App\Feeds\Sources;

use App\Feeds\Query;
use App\Feeds\Source;

/** Bundesagentur für Arbeit, Jobsuche API (public client key). Germany only. */
final class Bundesagentur extends Source
{
    public function key(): string { return 'ba'; }
    public function label(): string { return 'Bundesagentur für Arbeit'; }
    public function site(): string { return 'https://www.arbeitsagentur.de/jobsuche/'; }

    public function covers(Query $q): bool
    {
        return $q->country === 'DE';
    }

    public function request(Query $q): array
    {
        $params = ['was' => $q->q, 'size' => 50, 'page' => 1, 'angebotsart' => 1, 'veroeffentlichtseit' => 30];
        if ($q->location !== '') {
            $params['wo'] = $q->location;
            $params['umkreis'] = 50;
        }
        return [
            'url' => 'https://rest.arbeitsagentur.de/jobboerse/jobsuche-service/pc/v4/jobs?' . http_build_query($params),
            'headers' => ['X-API-Key: jobboerse-jobsuche'],
        ];
    }

    public function parse(string $body, Query $q): array
    {
        $d = $this->json($body);
        $list = $d['stellenangebote'] ?? $d['ergebnisse'] ?? $d['jobs'] ?? [];
        $out = [];
        foreach ($list as $j) {
            $ref = (string) ($j['refnr'] ?? $j['referenznummer'] ?? '');
            $place = $j['arbeitsort'] ?? $j['arbeitsorte'][0] ?? [];
            $row = $this->row([
                'ext_id' => $ref,
                'title' => $j['titel'] ?? $j['stellenangebotsTitel'] ?? $j['beruf'] ?? '',
                'company' => $j['arbeitgeber'] ?? null,
                'location' => trim(implode(', ', array_filter([$place['ort'] ?? null, $place['region'] ?? null]))),
                'country' => 'DE',
                'url' => $j['externeUrl'] ?? ($ref !== '' ? 'https://www.arbeitsagentur.de/jobsuche/jobdetail/' . rawurlencode($ref) : ''),
                'posted_at' => $j['aktuelleVeroeffentlichungsdatum'] ?? $j['eintrittsdatum'] ?? null,
            ]);
            if ($row) {
                $out[] = $row;
            }
        }
        return $out;
    }
}
