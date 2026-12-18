<?php
declare(strict_types=1);

namespace App\Feeds;

use App\Core\Db;

/** Public job feeds of applicant tracking systems, detected from a company's careers URL. */
final class Ats
{
    public const LABELS = [
        'greenhouse' => 'Greenhouse',
        'lever' => 'Lever',
        'ashby' => 'Ashby',
        'recruitee' => 'Recruitee',
        'workable' => 'Workable',
        'smartrecruiters' => 'SmartRecruiters',
        'personio' => 'Personio',
    ];

    /** @return array{0: string, 1: string}|null [ats, slug] */
    public static function detect(?string $url): ?array
    {
        if (!$url || !($p = parse_url($url)) || empty($p['host'])) {
            return null;
        }
        $host = strtolower($p['host']);
        $first = explode('/', trim((string) ($p['path'] ?? ''), '/'))[0] ?? '';
        $slug = preg_match('/^[A-Za-z0-9._-]{2,80}$/', $first) ? $first : '';
        $sub = static fn(string $suffix): string => preg_match('/^([a-z0-9-]{2,80})\.' . preg_quote($suffix, '/') . '$/', $host, $m) ? $m[1] : '';
        return match (true) {
            in_array($host, ['boards.greenhouse.io', 'job-boards.greenhouse.io', 'job-boards.eu.greenhouse.io', 'boards.eu.greenhouse.io'], true) && $slug !== '' => ['greenhouse', $slug],
            in_array($host, ['jobs.lever.co', 'jobs.eu.lever.co'], true) && $slug !== '' => ['lever', $slug],
            $host === 'jobs.ashbyhq.com' && $slug !== '' => ['ashby', $slug],
            $sub('recruitee.com') !== '' => ['recruitee', $sub('recruitee.com')],
            $host === 'apply.workable.com' && $slug !== '' => ['workable', $slug],
            in_array($host, ['careers.smartrecruiters.com', 'jobs.smartrecruiters.com'], true) && $slug !== '' => ['smartrecruiters', $slug],
            $sub('jobs.personio.de') !== '' => ['personio', $sub('jobs.personio.de')],
            $sub('jobs.personio.com') !== '' => ['personio', $sub('jobs.personio.com')],
            default => null,
        };
    }

    public static function request(string $ats, string $slug): array
    {
        $s = rawurlencode($slug);
        return ['url' => match ($ats) {
            'greenhouse' => "https://boards-api.greenhouse.io/v1/boards/$s/jobs",
            'lever' => "https://api.lever.co/v0/postings/$s?mode=json",
            'ashby' => "https://api.ashbyhq.com/posting-api/job-board/$s",
            'recruitee' => "https://$s.recruitee.com/api/offers/",
            'workable' => "https://apply.workable.com/api/v1/widget/accounts/$s",
            'smartrecruiters' => "https://api.smartrecruiters.com/v1/companies/$s/postings?limit=100",
            'personio' => "https://$s.jobs.personio.de/xml",
            default => throw new \InvalidArgumentException('Unknown ATS'),
        }];
    }

    /** @return list<array{ext_id: string, title: string, location: ?string, url: string}> */
    public static function parse(string $ats, string $slug, string $body): array
    {
        $rows = [];
        if ($ats === 'personio') {
            $prev = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($body, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            libxml_use_internal_errors($prev);
            if ($xml === false) {
                throw new \RuntimeException('Invalid XML');
            }
            foreach ($xml->position as $p) {
                $id = (string) $p->id;
                $rows[] = [$id, (string) $p->name, (string) $p->office, "https://$slug.jobs.personio.de/job/" . rawurlencode($id)];
            }
        } else {
            $d = json_decode($body, true);
            if (!is_array($d)) {
                throw new \RuntimeException('Invalid JSON');
            }
            $list = match ($ats) {
                'greenhouse', 'ashby', 'workable' => $d['jobs'] ?? [],
                'recruitee' => $d['offers'] ?? [],
                'smartrecruiters' => $d['content'] ?? [],
                default => array_is_list($d) ? $d : [],
            };
            foreach ($list as $j) {
                $rows[] = match ($ats) {
                    'greenhouse' => [$j['id'] ?? '', $j['title'] ?? '', $j['location']['name'] ?? null, $j['absolute_url'] ?? ''],
                    'lever' => [$j['id'] ?? '', $j['text'] ?? '', $j['categories']['location'] ?? null, $j['hostedUrl'] ?? ''],
                    'ashby' => [$j['id'] ?? $j['jobUrl'] ?? '', $j['title'] ?? '', $j['location'] ?? null, $j['jobUrl'] ?? ''],
                    'recruitee' => [$j['id'] ?? '', $j['title'] ?? '', $j['location'] ?? null, $j['careers_url'] ?? ''],
                    'workable' => [$j['shortcode'] ?? '', $j['title'] ?? '', implode(', ', array_filter([$j['city'] ?? null, $j['country'] ?? null])), $j['url'] ?? ''],
                    'smartrecruiters' => [$j['id'] ?? '', $j['name'] ?? '', implode(', ', array_filter([$j['location']['city'] ?? null, $j['location']['country'] ?? null])), 'https://jobs.smartrecruiters.com/' . rawurlencode($slug) . '/' . rawurlencode((string) ($j['id'] ?? ''))],
                };
            }
        }
        $out = [];
        foreach ($rows as [$id, $title, $loc, $url]) {
            $title = Text::plain((string) $title, 255);
            $url = Text::url((string) $url);
            if ($title !== null && $url !== null && (string) $id !== '') {
                $out[] = ['ext_id' => mb_substr((string) $id, 0, 120), 'title' => $title, 'location' => Text::plain(is_string($loc) ? $loc : null, 160), 'url' => $url];
            }
        }
        return $out;
    }

    /**
     * Checks the given companies in parallel and stores postings.
     * @return array<int, array{new: list<array>, error: ?string, count: int}>
     */
    public static function check(array $companies): array
    {
        $req = [];
        foreach ($companies as $c) {
            if (!empty($c['ats']) && !empty($c['ats_slug'])) {
                $req[$c['ats'] . ':' . $c['id']] = self::request($c['ats'], $c['ats_slug']);
            }
        }
        $res = $req ? Fetch::run($req, 15) : [];
        $out = [];
        foreach ($companies as $c) {
            $key = $c['ats'] . ':' . $c['id'];
            if (!isset($res[$key])) {
                continue;
            }
            $r = $res[$key];
            $id = (int) $c['id'];
            try {
                if ($r['status'] < 200 || $r['status'] >= 300) {
                    throw new \RuntimeException($r['status'] === 404 ? 'Not found (404)' : ($r['error'] ?: 'HTTP ' . $r['status']));
                }
                $postings = self::parse($c['ats'], $c['ats_slug'], $r['body']);
                $first = $c['ats_checked'] === null;
                $known = array_flip(array_column(Db::all('SELECT ext_id FROM company_postings WHERE company_id = ?', [$id]), 'ext_id'));
                $new = [];
                foreach ($postings as $p) {
                    if (!isset($known[$p['ext_id']]) && !$first) {
                        $new[] = $p;
                    }
                    Db::run(
                        'INSERT INTO company_postings (company_id, ext_id, title, location, url) VALUES (?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE title = VALUES(title), location = VALUES(location), url = VALUES(url), last_seen = NOW()',
                        [$id, $p['ext_id'], $p['title'], $p['location'], $p['url']]
                    );
                }
                Db::run('DELETE FROM company_postings WHERE company_id = ? AND last_seen < NOW() - INTERVAL 2 DAY', [$id]);
                Db::run('UPDATE companies SET ats_checked = NOW(), ats_error = NULL WHERE id = ?', [$id]);
                $out[$id] = ['new' => $new, 'error' => null, 'count' => count($postings)];
            } catch (\Throwable $e) {
                $msg = mb_substr($e->getMessage(), 0, 250);
                Db::run('UPDATE companies SET ats_checked = NOW(), ats_error = ? WHERE id = ?', [$msg, $id]);
                $out[$id] = ['new' => [], 'error' => $msg, 'count' => 0];
            }
        }
        return $out;
    }
}
