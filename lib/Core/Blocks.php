<?php
declare(strict_types=1);

namespace App\Core;

// Article body = JSON list of blocks: {type, text, items?, src?, alt?, caption?}.
final class Blocks
{
    public const TYPES = ['p', 'h2', 'h3', 'list', 'quote', 'callout', 'img', 'youtube'];

    public static function sanitize(mixed $raw): array
    {
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $b) {
            $type = (string) ($b['type'] ?? '');
            if (!in_array($type, self::TYPES, true)) {
                continue;
            }
            $text = trim((string) ($b['text'] ?? ''));
            $block = ['type' => $type, 'text' => mb_substr($text, 0, 20000)];
            if ($type === 'img') {
                $block['src'] = (string) ($b['src'] ?? '');
                $block['alt'] = mb_substr((string) ($b['alt'] ?? ''), 0, 200);
            }
            if ($text === '' && $type !== 'img') {
                continue;
            }
            $out[] = $block;
        }
        return $out;
    }

    public static function inline(string $text): string
    {
        $s = e($text);
        $s = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $s) ?? $s;
        $s = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/u', '<em>$1</em>', $s) ?? $s;
        $s = preg_replace_callback('/\[([^\]]+)\]\(((?:https?:\/\/|\/)[^\s)]+)\)/u', static function ($m) {
            $href = html_entity_decode($m[2], ENT_QUOTES);
            $external = str_starts_with($href, 'http') && !str_contains($href, (string) parse_url((string) Config::get('base_url'), PHP_URL_HOST));
            return '<a href="' . e($href) . '"' . ($external ? ' rel="noopener" target="_blank"' : '') . '>' . $m[1] . '</a>';
        }, $s) ?? $s;
        return nl2br($s, false);
    }

    // Returns [html, toc] where toc lists the h2 headings with anchors.
    public static function render(array $blocks): array
    {
        $html = '';
        $toc = [];
        $used = [];
        foreach ($blocks as $b) {
            $text = (string) ($b['text'] ?? '');
            switch ($b['type']) {
                case 'h2':
                case 'h3':
                    $id = slugify($text);
                    while (isset($used[$id])) {
                        $id .= '-x';
                    }
                    $used[$id] = true;
                    if ($b['type'] === 'h2') {
                        $toc[] = ['id' => $id, 'text' => $text];
                    }
                    $html .= sprintf('<%1$s id="%2$s">%3$s</%1$s>', $b['type'], e($id), e($text));
                    break;
                case 'list':
                    $items = array_filter(array_map('trim', preg_split('/\R/u', $text) ?: []));
                    $html .= '<ul>' . implode('', array_map(static fn($i) => '<li>' . self::inline(ltrim($i, '-• ')) . '</li>', $items)) . '</ul>';
                    break;
                case 'quote':
                    $html .= '<blockquote><p>' . self::inline($text) . '</p></blockquote>';
                    break;
                case 'callout':
                    $html .= '<aside class="prose__callout"><p>' . self::inline($text) . '</p></aside>';
                    break;
                case 'img':
                    $src = (string) ($b['src'] ?? '');
                    if (!preg_match('#^(/|https://)#', $src)) {
                        break;
                    }
                    $html .= '<figure><img src="' . e($src) . '" alt="' . e($b['alt'] ?? '') . '" loading="lazy" decoding="async">'
                        . ($text !== '' ? '<figcaption>' . self::inline($text) . '</figcaption>' : '') . '</figure>';
                    break;
                case 'youtube':
                    if (preg_match('#(?:youtu\.be/|v=|embed/)([\w-]{11})#', $text, $m)) {
                        $html .= '<div class="prose__embed"><iframe src="https://www.youtube-nocookie.com/embed/' . $m[1] . '" title="YouTube video" loading="lazy" allowfullscreen></iframe></div>';
                    }
                    break;
                default:
                    $html .= '<p>' . self::inline($text) . '</p>';
            }
        }
        return [$html, $toc];
    }

    public static function readingMinutes(array $blocks): int
    {
        $words = 0;
        foreach ($blocks as $b) {
            $words += str_word_count(strip_tags((string) ($b['text'] ?? '')), 0, 'áčďéěíňóřšťúůýžÁČĎÉĚÍŇÓŘŠŤÚŮÝŽ');
        }
        return max(1, (int) round($words / 200));
    }
}
