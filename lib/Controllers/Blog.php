<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Blocks;
use App\Core\Events;
use App\Core\Lang;
use App\Repos\Articles;

final class Blog extends Controller
{
    private const PER_PAGE = 9;

    public function index(): void
    {
        $this->listing(null);
    }

    public function category(string $slug): void
    {
        $cats = array_column(Articles::categories(), null, 'slug');
        if (!isset($cats[$slug])) {
            $this->notFound();
        }
        $this->listing($cats[$slug]);
    }

    private function listing(?array $category): void
    {
        $lang = Lang::current();
        $page = max(1, $this->request->int('strana', 1));
        $catSlug = $category['slug'] ?? null;
        $total = Articles::countPublic($lang, $catSlug);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        if ($page > $pages) {
            $this->notFound();
        }
        $articles = Articles::latest($lang, self::PER_PAGE, ($page - 1) * self::PER_PAGE, $catSlug);
        $base = $category ? '/blog/kategorie/' . $category['slug'] : '/blog';
        $catName = $category ? $category['name_' . $lang] : null;

        $this->view('pages/blog-list', [
            'crumb' => $catName ?? t('nav.blog'),
            'meta' => [
                'title' => ($catName ? $catName . ' · ' : '') . t('blog.meta_title') . ($page > 1 ? ' · ' . t('blog.page', ['n' => $page]) : ''),
                'description' => t('blog.meta_description'),
                'canonical' => abs_url($base) . ($page > 1 ? '?strana=' . $page : ''),
                'alternates' => $page === 1 && !$category,
                'rss' => true,
            ],
            'articles' => $articles,
            'featured' => $page === 1 && !$category ? array_shift($articles) : null,
            'rest' => $articles,
            'categories' => Articles::categories(),
            'activeCategory' => $catSlug,
            'page' => $page,
            'pages' => $pages,
            'base' => $base,
        ]);
    }

    public function show(string $slug): void
    {
        $lang = Lang::current();
        $a = Articles::findPublic($lang, $slug);
        if (!$a) {
            $this->notFound();
        }
        $blocks = json_decode((string) $a['body'], true) ?: [];
        [$html, $toc] = Blocks::render($blocks);
        Events::track('article_view', ['article' => (int) $a['id']]);

        $translation = Articles::translation($a);
        // Without a translation the language switch leads to the other language's blog instead of a 404.
        \App\Core\View::share('langSwitch', $translation ? url('/blog/' . $translation['slug'], $translation['lang']) : url('/blog', $a['lang'] === 'cs' ? 'en' : 'cs'));
        $this->view('pages/blog-detail', [
            'crumb' => $a['title'],
            'meta' => [
                'title' => $a['seo_title'] ?: $a['title'],
                'description' => $a['seo_description'] ?: mb_substr(strip_tags($a['perex']), 0, 160),
                'canonical' => abs_url('/blog/' . $a['slug']),
                'type' => 'article',
                'image' => $a['cover_path'] ? rtrim((string) \App\Core\Config::get('base_url'), '/') . $a['cover_path'] : null,
                'translations' => $translation ? [$translation['lang'] => abs_url('/blog/' . $translation['slug'], $translation['lang'])] : [],
            ],
            'article' => $a,
            'html' => $html,
            'toc' => $toc,
            'tags' => Articles::tags((int) $a['id']),
            'related' => Articles::related($a),
        ]);
    }

    public function feed(): void
    {
        $lang = Lang::current();
        header('Content-Type: application/rss+xml; charset=utf-8');
        $items = Articles::latest($lang, 20);
        echo \App\Core\View::fetch('feeds/rss', ['items' => $items, 'lang' => $lang]);
    }
}
