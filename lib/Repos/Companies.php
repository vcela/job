<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\Db;
use App\Core\Input;

final class Companies
{
    public const MODES = ['watch', 'reach'];

    public static function all(int $userId): array
    {
        return Db::all(
            'SELECT c.*, (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.id) AS job_count,
                    (SELECT COUNT(*) FROM tracker_items t WHERE t.company_id = c.id AND t.status <> \'closed\') AS open_count
             FROM companies c WHERE c.user_id = ? ORDER BY c.mode = \'reach\' DESC, c.name',
            [$userId]
        );
    }

    public static function options(int $userId): array
    {
        return Db::all('SELECT id, name FROM companies WHERE user_id = ? ORDER BY name', [$userId]);
    }

    public static function find(int $userId, int $id): ?array
    {
        return Db::one('SELECT * FROM companies WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    /** @return array{0: ?array, 1: array} [row, errors] */
    public static function clean(array $in): array
    {
        $row = [
            'name' => Input::text($in['name'] ?? '', 160),
            'website' => Input::url($in['website'] ?? '', 300),
            'careers_url' => Input::url($in['careers_url'] ?? '', 300),
            'country' => Input::oneOf($in['country'] ?? '', Profile::COUNTRIES),
            'industry' => Input::text($in['industry'] ?? '', 120),
            'mode' => Input::oneOf($in['mode'] ?? '', self::MODES, 'watch'),
            'reason' => Input::text($in['reason'] ?? '', 500),
            'contact_name' => Input::text($in['contact_name'] ?? '', 120),
            'contact_email' => Input::email($in['contact_email'] ?? ''),
            'notes' => Input::longText($in['notes'] ?? ''),
        ];
        $errors = [];
        if ($row['name'] === null) {
            $errors['name'] = 'companies.err_name';
        }
        foreach (['website', 'careers_url'] as $f) {
            if (trim((string) ($in[$f] ?? '')) !== '' && $row[$f] === null) {
                $errors[$f] = 'form.err_url';
            }
        }
        if (trim((string) ($in['contact_email'] ?? '')) !== '' && $row['contact_email'] === null) {
            $errors['contact_email'] = 'form.err_email';
        }
        return [$errors ? null : $row, $errors];
    }

    public static function create(int $userId, array $row): int
    {
        return Db::insert('companies', $row + ['user_id' => $userId]);
    }

    public static function update(int $userId, int $id, array $row): void
    {
        Db::update('companies', $row, 'id = :id AND user_id = :uid', ['id' => $id, 'uid' => $userId]);
    }

    public static function delete(int $userId, int $id): void
    {
        Db::run('DELETE FROM companies WHERE id = ? AND user_id = ?', [$id, $userId]);
    }
}
