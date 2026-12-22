<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Events;
use App\Radar\Radar as Data;

final class Radar extends Controller
{
    public function index(): void
    {
        $cat = in_array($this->request->input('obor'), Data::CATEGORIES, true) ? (string) $this->request->input('obor') : null;
        $trend = in_array($this->request->input('vyhled'), Data::TRENDS, true) ? (string) $this->request->input('vyhled') : null;
        $q = mb_substr(trim((string) $this->request->input('q', '')), 0, 60);
        $filtered = $cat !== null || $trend !== null || $q !== '';
        $this->view('pages/radar', [
            'crumb' => t('nav.radar'),
            'meta' => [
                'title' => t('radar.meta_title'),
                'description' => t('radar.meta_description'),
                'canonical' => abs_url('/ai-radar'),
                'alternates' => !$filtered,
                'robots' => $filtered ? 'noindex, follow' : null,
            ],
            'groups' => Data::grouped($cat, $q, $trend),
            'jsonLd' => $filtered ? null : [
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                'name' => t('radar.h1'),
                'itemListElement' => array_map(static fn(array $p, int $i): array => [
                    '@type' => 'ListItem', 'position' => $i + 1, 'name' => $p['name'], 'url' => abs_url('/ai-radar/' . $p['slug']),
                ], Data::all(), array_keys(Data::all())),
            ],
            'cat' => $cat,
            'trend' => $trend,
            'q' => $q,
            'filtered' => $filtered,
            'total' => count(Data::slugs()),
        ]);
    }

    public function show(string $slug): void
    {
        $p = Data::find($slug) ?? $this->notFound();
        if (\App\Core\Auth::id()) {
            Events::track('radar_view', ['slug' => $slug]);
        }
        $this->view('pages/radar-detail', [
            'crumb' => $p['name'],
            'meta' => [
                'title' => t('radar.detail_title', ['name' => $p['name']]),
                'description' => $p['summary'],
                'canonical' => abs_url('/ai-radar/' . $slug),
                'alternates' => true,
            ],
            'p' => $p,
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@type' => 'Occupation',
                'name' => $p['name'],
                'description' => $p['summary'],
                'occupationalCategory' => t('radar.c_' . $p['cat']),
                'skills' => implode(', ', $p['learn']),
                'url' => abs_url('/ai-radar/' . $slug),
                'mainEntityOfPage' => abs_url('/ai-radar/' . $slug),
            ],
            'related' => array_values(array_filter(array_map(static fn(string $s): ?array => Data::find($s), $p['related']))),
        ]);
    }
}
