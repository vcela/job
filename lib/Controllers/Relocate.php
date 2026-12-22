<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Relocate\Relocate as Data;

final class Relocate extends Controller
{
    public function index(): void
    {
        $countries = Data::all();
        $this->view('pages/relocate', [
            'crumb' => t('nav.relocate'),
            'meta' => [
                'title' => t('relo.meta_title'),
                'description' => t('relo.meta_description'),
                'canonical' => abs_url('/relokace'),
                'alternates' => true,
            ],
            'countries' => $countries,
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                'name' => t('relo.h1'),
                'itemListElement' => array_map(static fn(array $c, int $i): array => [
                    '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'url' => abs_url('/relokace/' . $c['code']),
                ], array_values($countries), range(0, count($countries) - 1)),
            ],
        ]);
    }

    public function show(string $code): void
    {
        $c = Data::find($code) ?? $this->notFound();
        $title = t('relo.detail_title', ['name' => $c['name']]);
        $url = abs_url('/relokace/' . $code);
        $this->view('pages/relocate-detail', [
            'crumb' => $c['name'],
            'meta' => ['title' => $title, 'description' => $c['summary'], 'canonical' => $url, 'alternates' => true],
            'c' => $c,
            'others' => array_diff_key(Data::all(), [$code => 1]),
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@type' => 'WebPage',
                'name' => $title,
                'description' => $c['summary'],
                'url' => $url,
                'dateModified' => Data::REVIEWED,
                'about' => ['@type' => 'Country', 'name' => $c['name']],
            ],
        ]);
    }

    public function app(): void
    {
        $me = Data::personal((int) Auth::id());
        $all = Data::all();
        $ordered = [];
        foreach (array_merge($me['targets'], array_keys($all)) as $code) {
            $ordered[$code] = $all[$code];
        }
        $keys = array_keys($ordered);
        $pick = function (string $param, string $fallback) use ($all): string {
            $v = strtolower((string) $this->request->input($param, ''));
            return isset($all[$v]) ? $v : $fallback;
        };
        $a = $pick('a', $keys[0]);
        $b = $pick('b', $keys[0] === $a ? $keys[1] : $keys[0]);
        $this->view('pages/app/relocate', [
            'meta' => ['title' => t('relo.app_title'), 'robots' => 'noindex'],
            'nav' => 'relokace',
            'me' => $me,
            'countries' => $ordered,
            'a' => $all[$a],
            'b' => $all[$b],
        ], 'app');
    }
}
