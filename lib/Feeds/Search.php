<?php
declare(strict_types=1);

namespace App\Feeds;

use App\Core\Db;

/** Searches all relevant sources at once, caches the result and removes duplicates. */
final class Search
{
    public const TTL_HOURS = 6;

    /** @return array{jobs: list<array>, errors: array<string, string>, sources: list<string>, cached: bool} */
    public static function run(Query $q, bool $fresh = false): array
    {
        $sources = Sources::for($q);
        $cached = Db::one('SELECT * FROM feed_queries WHERE qhash = ?', [$q->hash()]);
        $isFresh = $cached && strtotime((string) $cached['fetched_at']) > time() - self::TTL_HOURS * 3600;
        if (!$isFresh || $fresh) {
            $errors = self::fetch($q, $sources);
        } else {
            $errors = json_decode((string) ($cached['errors'] ?? ''), true) ?: [];
        }
        $rows = Db::all(
            'SELECT j.* FROM feed_jobs j JOIN feed_query_jobs qj ON qj.job_id = j.id JOIN feed_queries q ON q.id = qj.query_id
             WHERE q.qhash = ? ORDER BY COALESCE(j.posted_at, j.first_seen) DESC LIMIT 400',
            [$q->hash()]
        );
        return ['jobs' => self::dedupe($rows), 'errors' => $errors, 'sources' => array_keys($sources), 'cached' => $isFresh && !$fresh];
    }

    /** @param array<string, Source> $sources */
    private static function fetch(Query $q, array $sources): array
    {
        $requests = [];
        foreach ($sources as $key => $s) {
            $requests[$key] = $s->request($q);
        }
        $responses = $requests ? Fetch::run($requests) : [];
        $errors = [];
        $ids = [];
        foreach ($responses as $key => $res) {
            try {
                if ($res['status'] < 200 || $res['status'] >= 300) {
                    throw new \RuntimeException($res['error'] !== '' ? $res['error'] : 'HTTP ' . $res['status']);
                }
                foreach ($sources[$key]->parse($res['body'], $q) as $row) {
                    $ids[] = self::upsert($row);
                }
            } catch (\Throwable $e) {
                $errors[$key] = mb_substr($e->getMessage(), 0, 160);
            }
        }
        Db::run(
            'INSERT INTO feed_queries (qhash, fetched_at, errors) VALUES (?, NOW(), ?) ON DUPLICATE KEY UPDATE fetched_at = NOW(), errors = VALUES(errors)',
            [$q->hash(), $errors ? json_encode($errors, JSON_UNESCAPED_UNICODE) : null]
        );
        $queryId = (int) Db::value('SELECT id FROM feed_queries WHERE qhash = ?', [$q->hash()]);
        Db::run('DELETE FROM feed_query_jobs WHERE query_id = ?', [$queryId]);
        foreach (array_unique($ids) as $id) {
            Db::run('INSERT IGNORE INTO feed_query_jobs (query_id, job_id) VALUES (?, ?)', [$queryId, $id]);
        }
        return $errors;
    }

    public static function upsert(array $row): int
    {
        Db::run(
            'INSERT INTO feed_jobs (source, ext_id, hash, title, company, location, country, remote, salary_min, salary_max, currency, url, snippet, posted_at)
             VALUES (:source, :ext_id, :hash, :title, :company, :location, :country, :remote, :salary_min, :salary_max, :currency, :url, :snippet, :posted_at)
             ON DUPLICATE KEY UPDATE hash = VALUES(hash), title = VALUES(title), company = VALUES(company), location = VALUES(location),
               remote = VALUES(remote), salary_min = VALUES(salary_min), salary_max = VALUES(salary_max), url = VALUES(url),
               snippet = VALUES(snippet), posted_at = COALESCE(VALUES(posted_at), posted_at), last_seen = NOW()',
            $row
        );
        return (int) Db::value('SELECT id FROM feed_jobs WHERE source = ? AND ext_id = ?', [$row['source'], $row['ext_id']]);
    }

    /** One card per hash; the other sources are kept as alternative links. */
    public static function dedupe(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $h = $r['hash'];
            if (!isset($out[$h])) {
                $r['also'] = [];
                $out[$h] = $r;
                continue;
            }
            $out[$h]['also'][] = ['source' => $r['source'], 'url' => $r['url']];
            foreach (['salary_min', 'salary_max', 'currency', 'snippet', 'company'] as $k) {
                if (empty($out[$h][$k]) && !empty($r[$k])) {
                    $out[$h][$k] = $r[$k];
                }
            }
        }
        return array_values($out);
    }

    /** Removes old offers that no search returned for 60 days. */
    public static function prune(): int
    {
        Db::run('DELETE FROM feed_queries WHERE fetched_at < NOW() - INTERVAL 14 DAY');
        return Db::run('DELETE FROM feed_jobs WHERE last_seen < NOW() - INTERVAL 60 DAY');
    }
}
