<?php
declare(strict_types=1);

namespace App\Repos;

use App\Core\Blocks;
use App\Core\Db;

/** Imports prepared articles from content/blog/*.json and publishes them; existing drafts with the same slug are published, others are left alone. */
final class ArticleImport
{
    /** @return array{added:int, published:int, skipped:int} */
    public static function run(?int $authorId): array
    {
        $files = glob(ROOT . '/content/blog/*.json') ?: [];
        // Czech first, so the English versions can point to them.
        usort($files, static fn($a, $b) => [str_ends_with($a, '.en.json'), $a] <=> [str_ends_with($b, '.en.json'), $b]);
        $cats = [];
        foreach (Db::all('SELECT id, slug FROM article_categories') as $c) {
            $cats[$c['slug']] = (int) $c['id'];
        }
        $byKey = [];
        $out = ['added' => 0, 'published' => 0, 'skipped' => 0];
        foreach ($files as $file) {
            $a = json_decode((string) file_get_contents($file), true);
            if (!is_array($a) || !isset($a['lang'], $a['slug'], $a['title'])) {
                continue;
            }
            // Article 01 is the newest; the rest follow one hour apart so the blog keeps the intended order.
            $publishedAt = gmdate('Y-m-d H:i:s', time() - max(0, (int) ($a['order'] ?? 1) - 1) * 3600);
            $existing = Db::value('SELECT id FROM articles WHERE lang = ? AND slug = ?', [$a['lang'], $a['slug']]);
            if ($existing !== null) {
                $byKey[$a['translation_key'] ?? ''][$a['lang']] = (int) $existing;
                if (Db::run("UPDATE articles SET status = 'published', published_at = ? WHERE id = ? AND status = 'draft'", [$publishedAt, $existing]) > 0) {
                    $out['published']++;
                } else {
                    $out['skipped']++;
                }
                continue;
            }
            $body = Blocks::sanitize($a['body'] ?? []);
            $id = Db::insert('articles', [
                'lang' => $a['lang'] === 'en' ? 'en' : 'cs',
                'translation_of' => $a['lang'] === 'en' ? ($byKey[$a['translation_key'] ?? '']['cs'] ?? null) : null,
                'slug' => mb_substr((string) $a['slug'], 0, 160),
                'title' => mb_substr((string) $a['title'], 0, 200),
                'perex' => (string) ($a['perex'] ?? ''),
                'body' => json_encode($body, JSON_UNESCAPED_UNICODE),
                'cover_path' => isset($a['cover_path']) && is_file(ROOT . preg_replace('#^/job#', '', (string) $a['cover_path'])) ? $a['cover_path'] : null,
                'cover_alt' => isset($a['cover_alt']) ? mb_substr((string) $a['cover_alt'], 0, 200) : null,
                'category_id' => $cats[$a['category_slug'] ?? ''] ?? null,
                'status' => 'published',
                'published_at' => $publishedAt,
                'author_id' => $authorId,
                'seo_title' => isset($a['seo_title']) ? mb_substr((string) $a['seo_title'], 0, 200) : null,
                'seo_description' => isset($a['seo_description']) ? mb_substr((string) $a['seo_description'], 0, 300) : null,
                'reading_minutes' => Blocks::readingMinutes($body),
            ]);
            foreach (array_slice((array) ($a['tags'] ?? []), 0, 10) as $tag) {
                Db::run('INSERT IGNORE INTO article_tags (article_id, tag) VALUES (?, ?)', [$id, mb_substr((string) $tag, 0, 60)]);
            }
            $byKey[$a['translation_key'] ?? ''][$a['lang']] = $id;
            $out['added']++;
            $out['published']++;
        }
        return $out;
    }
}
