<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\Db;

final class Articles
{
    private const PUBLIC_WHERE = "a.status IN ('published','scheduled') AND a.published_at <= UTC_TIMESTAMP()";

    private const SELECT = 'SELECT a.*, c.slug AS category_slug, c.name_cs AS category_cs, c.name_en AS category_en
        FROM articles a LEFT JOIN article_categories c ON c.id = a.category_id';

    public static function latest(string $lang, int $limit, int $offset = 0, ?string $category = null): array
    {
        $params = [$lang];
        $where = 'a.lang = ? AND ' . self::PUBLIC_WHERE;
        if ($category !== null) {
            $where .= ' AND c.slug = ?';
            $params[] = $category;
        }
        return Db::all(self::SELECT . " WHERE $where ORDER BY a.published_at DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, $params);
    }

    public static function countPublic(string $lang, ?string $category = null): int
    {
        $params = [$lang];
        $sql = 'SELECT COUNT(*) FROM articles a LEFT JOIN article_categories c ON c.id = a.category_id WHERE a.lang = ? AND ' . self::PUBLIC_WHERE;
        if ($category !== null) {
            $sql .= ' AND c.slug = ?';
            $params[] = $category;
        }
        return (int) Db::value($sql, $params);
    }

    public static function findPublic(string $lang, string $slug): ?array
    {
        return Db::one(self::SELECT . ' WHERE a.lang = ? AND a.slug = ? AND ' . self::PUBLIC_WHERE, [$lang, $slug]);
    }

    public static function find(int $id): ?array
    {
        return Db::one(self::SELECT . ' WHERE a.id = ?', [$id]);
    }

    public static function related(array $article, int $limit = 3): array
    {
        return Db::all(
            self::SELECT . ' WHERE a.lang = ? AND a.id <> ? AND ' . self::PUBLIC_WHERE . ' ORDER BY (a.category_id <=> ?) DESC, a.published_at DESC LIMIT ' . (int) $limit,
            [$article['lang'], $article['id'], $article['category_id']]
        );
    }

    public static function translation(array $article): ?array
    {
        $root = $article['translation_of'] ?: $article['id'];
        return Db::one(
            self::SELECT . ' WHERE (a.id = ? OR a.translation_of = ?) AND a.id <> ? AND ' . self::PUBLIC_WHERE . ' LIMIT 1',
            [$root, $root, $article['id']]
        );
    }

    public static function tags(int $articleId): array
    {
        return array_column(Db::all('SELECT tag FROM article_tags WHERE article_id = ? ORDER BY tag', [$articleId]), 'tag');
    }

    public static function categories(): array
    {
        return Db::all('SELECT * FROM article_categories ORDER BY sort, id');
    }

    public static function adminList(?string $status = null): array
    {
        $sql = self::SELECT;
        $params = [];
        if ($status !== null) {
            $sql .= ' WHERE a.status = ?';
            $params[] = $status;
        }
        return Db::all($sql . ' ORDER BY COALESCE(a.published_at, a.created_at) DESC', $params);
    }

    public static function uniqueSlug(string $lang, string $slug, int $exceptId = 0): string
    {
        $base = $slug;
        $i = 2;
        while (Db::value('SELECT id FROM articles WHERE lang = ? AND slug = ? AND id <> ?', [$lang, $slug, $exceptId])) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }
}
