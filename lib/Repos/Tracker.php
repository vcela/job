<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\Db;
use App\Core\Input;

final class Tracker
{
    public const STATUSES = ['idea', 'applied', 'interview', 'offer', 'closed'];
    public const OUTCOMES = ['hired', 'declined', 'rejected', 'silent'];

    /** Items grouped by status, in board order. */
    public static function board(int $userId): array
    {
        $rows = Db::all(
            'SELECT t.*, COALESCE(c.name, t.company_name, jc.name, j.company_name) AS company, j.url AS job_url
             FROM tracker_items t
             LEFT JOIN companies c ON c.id = t.company_id
             LEFT JOIN jobs j ON j.id = t.job_id
             LEFT JOIN companies jc ON jc.id = j.company_id
             WHERE t.user_id = ?
             ORDER BY t.next_action_at IS NULL, t.next_action_at, t.updated_at DESC',
            [$userId]
        );
        $board = array_fill_keys(self::STATUSES, []);
        foreach ($rows as $row) {
            $board[$row['status']][] = $row;
        }
        return $board;
    }

    public static function find(int $userId, int $id): ?array
    {
        return Db::one(
            'SELECT t.*, COALESCE(c.name, t.company_name, jc.name, j.company_name) AS company, j.url AS job_url, j.title AS job_title
             FROM tracker_items t
             LEFT JOIN companies c ON c.id = t.company_id
             LEFT JOIN jobs j ON j.id = t.job_id
             LEFT JOIN companies jc ON jc.id = j.company_id
             WHERE t.id = ? AND t.user_id = ?',
            [$id, $userId]
        );
    }

    public static function history(int $itemId): array
    {
        return Db::all('SELECT * FROM tracker_events WHERE item_id = ? ORDER BY created_at DESC, id DESC', [$itemId]);
    }

    public static function counts(int $userId): array
    {
        $out = array_fill_keys(self::STATUSES, 0);
        foreach (Db::all('SELECT status, COUNT(*) n FROM tracker_items WHERE user_id = ? GROUP BY status', [$userId]) as $r) {
            $out[$r['status']] = (int) $r['n'];
        }
        return $out;
    }

    /** Next steps with a date, soonest first. */
    public static function upcoming(int $userId, int $limit = 5): array
    {
        return Db::all(
            "SELECT id, title, next_action, next_action_at FROM tracker_items
             WHERE user_id = ? AND status <> 'closed' AND next_action_at IS NOT NULL ORDER BY next_action_at LIMIT $limit",
            [$userId]
        );
    }

    public static function create(int $userId, array $in): ?int
    {
        $title = Input::text($in['title'] ?? '', 200);
        if ($title === null) {
            return null;
        }
        $status = Input::oneOf($in['status'] ?? '', self::STATUSES, 'idea');
        $companyId = (int) ($in['company_id'] ?? 0);
        if ($companyId > 0 && Companies::find($userId, $companyId) === null) {
            $companyId = 0;
        }
        $jobId = (int) ($in['job_id'] ?? 0);
        if ($jobId > 0 && Jobs::find($userId, $jobId) === null) {
            $jobId = 0;
        }
        $id = Db::insert('tracker_items', [
            'user_id' => $userId,
            'job_id' => $jobId ?: null,
            'company_id' => $companyId ?: null,
            'title' => $title,
            'company_name' => $companyId ? null : Input::text($in['company_name'] ?? '', 160),
            'status' => $status,
        ]);
        Db::insert('tracker_events', ['item_id' => $id, 'from_status' => null, 'to_status' => $status]);
        return $id;
    }

    /** Adds a saved job to the board once; returns the board item. */
    public static function fromJob(int $userId, int $jobId): ?int
    {
        $job = Jobs::find($userId, $jobId);
        if ($job === null) {
            return null;
        }
        $existing = Db::value('SELECT id FROM tracker_items WHERE job_id = ? AND user_id = ?', [$jobId, $userId]);
        if ($existing) {
            return (int) $existing;
        }
        return self::create($userId, [
            'title' => $job['title'], 'job_id' => $jobId, 'company_id' => $job['company_id'],
            'company_name' => $job['company_name'], 'status' => 'idea',
        ]);
    }

    public static function move(int $userId, int $id, string $status, ?string $note = null): bool
    {
        $item = self::find($userId, $id);
        if ($item === null || !in_array($status, self::STATUSES, true)) {
            return false;
        }
        if ($item['status'] !== $status) {
            Db::run('UPDATE tracker_items SET status = ? WHERE id = ? AND user_id = ?', [$status, $id, $userId]);
            Db::insert('tracker_events', ['item_id' => $id, 'from_status' => $item['status'], 'to_status' => $status, 'note' => $note]);
        }
        return true;
    }

    public static function update(int $userId, int $id, array $in): bool
    {
        $item = self::find($userId, $id);
        $title = Input::text($in['title'] ?? '', 200);
        if ($item === null || $title === null) {
            return false;
        }
        $status = Input::oneOf($in['status'] ?? '', self::STATUSES, $item['status']);
        Db::update('tracker_items', [
            'title' => $title,
            'next_action' => Input::text($in['next_action'] ?? '', 200),
            'next_action_at' => Input::date($in['next_action_at'] ?? ''),
            'outcome' => $status === 'closed' ? Input::oneOf($in['outcome'] ?? '', self::OUTCOMES) : null,
            'notes' => Input::longText($in['notes'] ?? ''),
        ], 'id = :id AND user_id = :uid', ['id' => $id, 'uid' => $userId]);
        self::move($userId, $id, $status, Input::text($in['event_note'] ?? '', 300));
        return true;
    }

    public static function delete(int $userId, int $id): void
    {
        Db::run('DELETE FROM tracker_items WHERE id = ? AND user_id = ?', [$id, $userId]);
    }
}
