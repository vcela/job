<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Blocks;
use App\Core\Db;
use App\Core\Images;
use App\Core\Session;
use App\Repos\Articles as Repo;

final class Articles extends Controller
{
    public function index(): void
    {
        $status = $this->request->input('stav');
        $status = in_array($status, ['draft', 'scheduled', 'published'], true) ? $status : null;
        $this->view('pages/admin/articles', [
            'meta' => ['title' => 'Články'],
            'nav' => 'articles',
            'rows' => Repo::adminList($status),
            'status' => $status,
        ], 'admin');
    }

    public function import(): void
    {
        $r = \App\Repos\ArticleImport::run((int) Auth::id());
        Session::flash('success', "Zveřejněno: {$r['published']} (z toho nově načteno {$r['added']}), beze změny: {$r['skipped']}.");
        redirect(url('/admin/clanky'));
    }

    public function create(): void
    {
        if ($this->request->isPost()) {
            $id = $this->save(null);
            redirect(url('/admin/clanky/' . $id));
        }
        $this->form(null);
    }

    public function edit(string $id): void
    {
        $article = Repo::find((int) $id);
        if (!$article) {
            $this->notFound();
        }
        if ($this->request->isPost()) {
            $this->save($article);
            redirect(url('/admin/clanky/' . $article['id']));
        }
        $this->form($article);
    }

    public function delete(string $id): void
    {
        Db::run('DELETE FROM articles WHERE id = ?', [(int) $id]);
        Session::flash('success', 'Článek byl smazán.');
        redirect(url('/admin/clanky'));
    }

    public function upload(): void
    {
        header('Content-Type: application/json');
        try {
            $url = Images::storeUpload($this->request->files['image'] ?? [], 'blog');
            echo json_encode(['url' => $url]);
        } catch (\Throwable $e) {
            http_response_code(422);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    private function form(?array $article): void
    {
        $translations = Db::all("SELECT id, lang, title FROM articles ORDER BY created_at DESC LIMIT 200");
        $this->view('pages/admin/article-form', [
            'meta' => ['title' => $article ? 'Upravit článek' : 'Nový článek'],
            'nav' => 'articles',
            'a' => $article,
            'blocks' => $article ? (json_decode((string) $article['body'], true) ?: []) : [['type' => 'p', 'text' => '']],
            'tags' => $article ? implode(', ', Repo::tags((int) $article['id'])) : '',
            'categories' => Repo::categories(),
            'translations' => $translations,
        ], 'admin');
    }

    private function save(?array $article): int
    {
        $r = $this->request;
        $here = $article ? url('/admin/clanky/' . $article['id']) : url('/admin/clanky/novy');
        $lang = in_array($r->input('lang'), ['cs', 'en'], true) ? $r->input('lang') : 'cs';
        $title = mb_substr($r->input('title'), 0, 200);
        if ($title === '') {
            $this->back($here, 'error', 'Článek potřebuje titulek.');
        }
        $blocks = Blocks::sanitize(json_decode($r->input('body'), true));
        $status = in_array($r->input('status'), ['draft', 'scheduled', 'published'], true) ? $r->input('status') : 'draft';

        $publishedAt = null;
        $local = $r->input('published_at');
        if ($local !== '') {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $local, new \DateTimeZone('Europe/Prague'));
            $publishedAt = $dt ? $dt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s') : null;
        }
        if ($status === 'published' && $publishedAt === null) {
            $publishedAt = gmdate('Y-m-d H:i:s');
        }
        if ($status === 'scheduled' && $publishedAt === null) {
            $this->back($here, 'error', 'Naplánovaný článek potřebuje datum zveřejnění.');
        }

        $slug = slugify($r->input('slug') !== '' ? $r->input('slug') : $title);
        $slug = Repo::uniqueSlug($lang, $slug, (int) ($article['id'] ?? 0));
        $translationOf = $r->int('translation_of') ?: null;
        if ($translationOf !== null && $article && $translationOf === (int) $article['id']) {
            $translationOf = null;
        }

        $row = [
            'lang' => $lang,
            'slug' => $slug,
            'title' => $title,
            'perex' => mb_substr($r->input('perex'), 0, 600),
            'body' => json_encode($blocks, JSON_UNESCAPED_UNICODE),
            'cover_path' => preg_match('#^/[\w/.-]+$#', $r->input('cover_path')) ? $r->input('cover_path') : null,
            'cover_alt' => mb_substr($r->input('cover_alt'), 0, 200) ?: null,
            'category_id' => $r->int('category_id') ?: null,
            'status' => $status,
            'published_at' => $publishedAt,
            'seo_title' => mb_substr($r->input('seo_title'), 0, 200) ?: null,
            'seo_description' => mb_substr($r->input('seo_description'), 0, 300) ?: null,
            'reading_minutes' => Blocks::readingMinutes($blocks),
            'translation_of' => $translationOf,
        ];

        if ($article) {
            Db::update('articles', $row, 'id = :id', ['id' => $article['id']]);
            $id = (int) $article['id'];
        } else {
            $row['author_id'] = Auth::id();
            $id = Db::insert('articles', $row);
        }

        Db::run('DELETE FROM article_tags WHERE article_id = ?', [$id]);
        $tags = array_unique(array_filter(array_map(static fn($t) => mb_substr(trim($t), 0, 60), explode(',', $r->input('tags')))));
        foreach ($tags as $tag) {
            Db::insert('article_tags', ['article_id' => $id, 'tag' => $tag]);
        }
        Session::flash('success', $status === 'draft' ? 'Koncept uložen.' : 'Článek uložen.');
        return $id;
    }
}
