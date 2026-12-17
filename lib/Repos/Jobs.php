<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\Db;
use App\Core\Input;

final class Jobs
{
    public static function all(int $userId, ?int $companyId = null): array
    {
        $sql = 'SELECT j.*, COALESCE(c.name, j.company_name) AS company,
                       (SELECT t.status FROM tracker_items t WHERE t.job_id = j.id LIMIT 1) AS tracker_status,
                       (SELECT t.id FROM tracker_items t WHERE t.job_id = j.id LIMIT 1) AS tracker_id
                FROM jobs j LEFT JOIN companies c ON c.id = j.company_id
                WHERE j.user_id = ?';
        $params = [$userId];
        if ($companyId !== null) {
            $sql .= ' AND j.company_id = ?';
            $params[] = $companyId;
        }
        return Db::all($sql . ' ORDER BY j.created_at DESC, j.id DESC', $params);
    }

    public static function find(int $userId, int $id): ?array
    {
        return Db::one(
            'SELECT j.*, COALESCE(c.name, j.company_name) AS company FROM jobs j LEFT JOIN companies c ON c.id = j.company_id WHERE j.id = ? AND j.user_id = ?',
            [$id, $userId]
        );
    }

    /** @return array{0: ?array, 1: array} */
    public static function clean(int $userId, array $in): array
    {
        $companyId = (int) ($in['company_id'] ?? 0);
        if ($companyId > 0 && Companies::find($userId, $companyId) === null) {
            $companyId = 0;
        }
        $min = Input::money($in['salary_min'] ?? '');
        $max = Input::money($in['salary_max'] ?? '');
        if ($min !== null && $max !== null && $max < $min) {
            [$min, $max] = [$max, $min];
        }
        $row = [
            'title' => Input::text($in['title'] ?? '', 200),
            'company_id' => $companyId ?: null,
            'company_name' => $companyId ? null : Input::text($in['company_name'] ?? '', 160),
            'url' => Input::url($in['url'] ?? ''),
            'location' => Input::text($in['location'] ?? '', 160),
            'country' => Input::oneOf($in['country'] ?? '', Profile::COUNTRIES),
            'work_mode' => Input::oneOf($in['work_mode'] ?? '', Profile::WORK_MODES),
            'salary_min' => $min,
            'salary_max' => $max,
            'currency' => Input::oneOf($in['currency'] ?? '', ['CZK', 'EUR', 'GBP', 'CHF'], 'CZK'),
            'deadline' => Input::date($in['deadline'] ?? ''),
            'notes' => Input::longText($in['notes'] ?? ''),
        ];
        $errors = [];
        if ($row['title'] === null) {
            $errors['title'] = 'jobs.err_title';
        }
        if (trim((string) ($in['url'] ?? '')) !== '' && $row['url'] === null) {
            $errors['url'] = 'form.err_url';
        }
        return [$errors ? null : $row, $errors];
    }

    public static function create(int $userId, array $row): int
    {
        return Db::insert('jobs', $row + ['user_id' => $userId]);
    }

    public static function update(int $userId, int $id, array $row): void
    {
        Db::update('jobs', $row, 'id = :id AND user_id = :uid', ['id' => $id, 'uid' => $userId]);
    }

    public static function delete(int $userId, int $id): void
    {
        Db::run('DELETE FROM jobs WHERE id = ? AND user_id = ?', [$id, $userId]);
    }
}
