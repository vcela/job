<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Lang;
use App\Core\Session;

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    return rtrim((string) Config::get('base_path', ''), '/');
}

// Language-aware URL inside the app.
function url(string $path = '/', ?string $lang = null): string
{
    $lang ??= Lang::current();
    $prefix = $lang !== Config::get('default_lang', 'cs') && !str_starts_with($path, '/admin') ? '/' . $lang : '';
    $path = '/' . ltrim($path, '/');
    $full = base_path() . $prefix . ($path === '/' && $prefix !== '' ? '' : $path);
    return $full === '' ? '/' : $full;
}

function abs_url(string $path = '/', ?string $lang = null): string
{
    return rtrim((string) Config::get('base_url', ''), '/') . url($path, $lang);
}

function asset(string $path): string
{
    $file = ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '0';
    return base_path() . '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function t(string $key, array $vars = []): string
{
    return Lang::t($key, $vars);
}

function redirect(string $to, int $status = 303): never
{
    header('Location: ' . $to, true, $status);
    exit;
}

function csrf_field(): string
{
    return Csrf::field();
}

function old(string $key, string $default = ''): string
{
    $o = Session::get('_old', []);
    return e($o[$key] ?? $default);
}

function icon(string $name, string $class = 'icon', ?string $label = null): string
{
    $aria = $label === null ? ' aria-hidden="true"' : ' role="img" aria-label="' . e($label) . '"';
    return '<svg class="' . e($class) . '"' . $aria . ' focusable="false"><use href="' . e(asset('icons/sprite.svg')) . '#i-' . e($name) . '"></use></svg>';
}

function component(string $name, array $props = []): string
{
    return App\Core\View::component($name, $props);
}

function format_date(?string $utc, string $lang = ''): string
{
    if (!$utc) {
        return '';
    }
    $d = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    $d = $d->setTimezone(new DateTimeZone('Europe/Prague'));
    return ($lang ?: Lang::current()) === 'cs' ? $d->format('j. n. Y') : $d->format('j M Y');
}

function slugify(string $text): string
{
    $t = $text;
    if (function_exists('transliterator_transliterate')) {
        $t = (string) transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $t);
    } else {
        $t = strtr($t, [
            'á' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'ě' => 'e', 'í' => 'i', 'ň' => 'n', 'ó' => 'o', 'ř' => 'r',
            'š' => 's', 'ť' => 't', 'ú' => 'u', 'ů' => 'u', 'ý' => 'y', 'ž' => 'z', 'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss',
            'Á' => 'a', 'Č' => 'c', 'Ď' => 'd', 'É' => 'e', 'Ě' => 'e', 'Í' => 'i', 'Ň' => 'n', 'Ó' => 'o', 'Ř' => 'r',
            'Š' => 's', 'Ť' => 't', 'Ú' => 'u', 'Ů' => 'u', 'Ý' => 'y', 'Ž' => 'z',
        ]);
        $t = mb_strtolower($t);
    }
    $t = preg_replace('/[^a-z0-9]+/', '-', $t) ?? '';
    return trim($t, '-') ?: 'clanek';
}

/** @return array<string,string> */
function country_options(bool $withEmpty = true): array
{
    $out = $withEmpty ? ['' => t('form.none')] : [];
    foreach (\App\Repos\Profile::COUNTRIES as $c) {
        $out[$c] = t('country.' . $c);
    }
    return $out;
}

/** @return array<string,string> */
function work_mode_options(): array
{
    $out = ['' => t('form.none')];
    foreach (\App\Repos\Profile::WORK_MODES as $m) {
        $out[$m] = t('profile.wm_' . $m);
    }
    return $out;
}

function money_range(?int $min, ?int $max, string $currency): string
{
    $f = static fn(int $n): string => number_format($n, 0, ',', ' ');
    if ($min !== null && $max !== null) {
        return $f($min) . ' – ' . $f($max) . ' ' . $currency;
    }
    if ($min !== null || $max !== null) {
        return ($min !== null ? '≥ ' . $f($min) : '≤ ' . $f((int) $max)) . ' ' . $currency;
    }
    return '';
}

/** srcset for a cover image when a 800 px sibling (name-800.webp) exists next to it. */
function cover_srcset(string $path): string
{
    $base = base_path();
    $rel = str_starts_with($path, $base . '/') ? substr($path, strlen($base)) : $path;
    $small = preg_replace('/\.(webp|jpe?g|png|avif)$/i', '-800.$1', $rel);
    if ($small === null || $small === $rel || !is_file(ROOT . $small)) {
        return '';
    }
    return $base . $small . ' 800w, ' . $path . ' 1600w';
}
