<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\Db;

final class AiDocs
{
    public const KINDS = ['cv_tailor', 'cover_letter'];

    public static function all(int $userId, int $limit = 30): array
    {
        return Db::all("SELECT id, kind, job_id, title, created_at FROM ai_documents WHERE user_id = ? ORDER BY id DESC LIMIT $limit", [$userId]);
    }

    /** Returns the row with decoded input and output, only for its owner. */
    public static function find(int $userId, int $id): ?array
    {
        $row = Db::one('SELECT * FROM ai_documents WHERE id = ? AND user_id = ?', [$id, $userId]);
        if ($row === null) {
            return null;
        }
        $row['input'] = json_decode((string) $row['input'], true) ?: [];
        $row['output'] = json_decode((string) $row['output'], true) ?: [];
        return $row;
    }

    public static function create(int $userId, string $kind, ?int $jobId, string $title, array $input, array $output): int
    {
        return Db::insert('ai_documents', [
            'user_id' => $userId,
            'kind' => $kind,
            'job_id' => $jobId,
            'title' => mb_substr($title, 0, 220),
            'input' => json_encode($input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'output' => json_encode($output, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    public static function saveOutput(int $userId, int $id, array $output): void
    {
        Db::run('UPDATE ai_documents SET output = ? WHERE id = ? AND user_id = ?', [json_encode($output, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $id, $userId]);
    }

    public static function delete(int $userId, int $id): void
    {
        Db::run('DELETE FROM ai_documents WHERE id = ? AND user_id = ?', [$id, $userId]);
    }
}
