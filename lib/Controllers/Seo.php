<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Db;

final class Seo extends Controller
{
    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $urls = [];
        foreach (Config::get('langs', ['cs']) as $lang) {
            $urls[] = ['loc' => abs_url('/', $lang), 'lastmod' => null];
            $urls[] = ['loc' => abs_url('/blog', $lang), 'lastmod' => null];
            $urls[] = ['loc' => abs_url('/ai-radar', $lang), 'lastmod' => \App\Radar\Radar::REVIEWED];
            foreach (\App\Radar\Radar::slugs() as $slug) {
                $urls[] = ['loc' => abs_url('/ai-radar/' . $slug, $lang), 'lastmod' => \App\Radar\Radar::REVIEWED];
            }
            foreach (array_merge([''], array_map(static fn(string $c): string => '/' . $c, \App\Relocate\Relocate::codes())) as $path) {
                $urls[] = ['loc' => abs_url('/relokace' . $path, $lang), 'lastmod' => \App\Relocate\Relocate::REVIEWED];
            }
        }
        $rows = Db::all("SELECT lang, slug, updated_at FROM articles WHERE status IN ('published','scheduled') AND published_at <= UTC_TIMESTAMP() ORDER BY published_at DESC");
        foreach ($rows as $r) {
            $urls[] = ['loc' => abs_url('/blog/' . $r['slug'], $r['lang']), 'lastmod' => substr($r['updated_at'], 0, 10)];
        }
        foreach (\App\Repos\PublicProfile::indexable() as $r) {
            $urls[] = ['loc' => abs_url('/u/' . $r['nick'], 'cs'), 'lastmod' => substr($r['updated_at'], 0, 10)];
        }
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            echo '  <url><loc>' . e($u['loc']) . '</loc>' . ($u['lastmod'] ? '<lastmod>' . e($u['lastmod']) . '</lastmod>' : '') . "</url>\n";
        }
        echo '</urlset>';
    }

    public function llms(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $rows = Db::all("SELECT title, slug, perex FROM articles WHERE lang = 'cs' AND status IN ('published','scheduled') AND published_at <= UTC_TIMESTAMP() ORDER BY published_at DESC LIMIT 30");
        echo "# Job Ikigai · Czech Th!s\n\n> " . t('home.meta_description') . "\n\n";
        echo "## Hlavní stránky\n- [Úvod](" . abs_url('/', 'cs') . ")\n- [Blog](" . abs_url('/blog', 'cs') . ")\n- [AI radar profesí](" . abs_url('/ai-radar', 'cs') . "): " . t('radar.meta_description') . "\n- [Relokace do zemí Evropy](" . abs_url('/relokace', 'cs') . ")\n- [Test kariérního typu](" . abs_url('/test', 'cs') . ")\n- [English](" . abs_url('/', 'en') . ")\n\n";
        if ($rows) {
            echo "## Články\n";
            foreach ($rows as $r) {
                echo '- [' . $r['title'] . '](' . abs_url('/blog/' . $r['slug'], 'cs') . '): ' . preg_replace('/\s+/', ' ', strip_tags($r['perex'])) . "\n";
            }
        }
    }
}
