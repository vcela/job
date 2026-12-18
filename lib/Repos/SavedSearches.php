<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\Db;
use App\Core\Input;
use App\Feeds\Query;

final class SavedSearches
{
    public const MAX = 10;

    public static function all(int $userId): array
    {
        return Db::all('SELECT * FROM saved_searches WHERE user_id = ? ORDER BY created_at DESC', [$userId]);
    }

    public static function find(int $userId, int $id): ?array
    {
        return Db::one('SELECT * FROM saved_searches WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function count(int $userId): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM saved_searches WHERE user_id = ?', [$userId]);
    }

    /** Builds a query from the search form (GET parameters q, zeme, misto, remote). */
    public static function queryFrom(array $in): ?Query
    {
        $q = Input::text($in['q'] ?? '', 120);
        if ($q === null || mb_strlen($q) < 2) {
            return null;
        }
        return new Query(
            $q,
            Input::oneOf($in['zeme'] ?? '', Profile::COUNTRIES),
            (string) Input::text($in['misto'] ?? '', 120),
            ($in['remote'] ?? '') === '1',
        );
    }

    public static function toQuery(array $s): Query
    {
        return new Query((string) $s['q'], $s['country'] ?: null, (string) ($s['location'] ?? ''), (bool) $s['remote']);
    }

    /** Query string for the search page. */
    public static function params(Query $q): string
    {
        return http_build_query(array_filter(['q' => $q->q, 'zeme' => $q->country, 'misto' => $q->location, 'remote' => $q->remote ? '1' : null]));
    }

    public static function create(int $userId, Query $q): int
    {
        $name = $q->q . ($q->location !== '' ? ', ' . $q->location : '') . ($q->country ? ' (' . $q->country . ')' : '') . ($q->remote ? ' · remote' : '');
        return Db::insert('saved_searches', [
            'user_id' => $userId,
            'name' => mb_substr($name, 0, 120),
            'q' => $q->q,
            'country' => $q->country,
            'location' => $q->location !== '' ? $q->location : null,
            'remote' => $q->remote ? 1 : 0,
        ]);
    }

    /** Marks the given hashes as seen so only later offers count as new. */
    public static function markSeen(int $searchId, array $hashes): void
    {
        foreach (array_unique($hashes) as $h) {
            Db::run('INSERT IGNORE INTO saved_search_seen (search_id, hash) VALUES (?, ?)', [$searchId, $h]);
        }
    }

    /** @return list<array> jobs whose hash the search has not seen yet */
    public static function unseen(int $searchId, array $jobs): array
    {
        $seen = array_flip(array_column(Db::all('SELECT hash FROM saved_search_seen WHERE search_id = ?', [$searchId]), 'hash'));
        return array_values(array_filter($jobs, static fn($j) => !isset($seen[$j['hash']])));
    }

    public static function toggle(int $userId, int $id): void
    {
        Db::run('UPDATE saved_searches SET notify = 1 - notify WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function delete(int $userId, int $id): void
    {
        Db::run('DELETE FROM saved_searches WHERE id = ? AND user_id = ?', [$id, $userId]);
    }
}
