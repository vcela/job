<?php
declare(strict_types=1);

namespace App\Feeds;

final class Text
{
    /** Lowercase without diacritics, for matching and de-duplication. */
    public static function fold(string $s): string
    {
        $s = mb_strtolower($s);
        if (class_exists(\Normalizer::class)) {
            $s = (string) preg_replace('/\p{Mn}+/u', '', (string) \Normalizer::normalize($s, \Normalizer::FORM_D));
        }
        return trim((string) preg_replace('/\s+/u', ' ', $s));
    }

    public static function plain(?string $html, int $max = 600): ?string
    {
        if ($html === null || $html === '') {
            return null;
        }
        $t = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>'], ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = trim((string) preg_replace('/\s+/u', ' ', $t));
        return $t === '' ? null : mb_substr($t, 0, $max);
    }

    /** Same job from different sources: title + company + first word of the place. */
    public static function hash(string $title, ?string $company, ?string $location): string
    {
        $place = explode(',', self::fold((string) $location))[0] ?? '';
        $title = (string) preg_replace('/\s*\((m|w|d|f|h)(\s*\/\s*(m|w|d|f|h|x))+\)\s*/u', ' ', self::fold($title));
        $company = (string) preg_replace('/\b(gmbh|s\.?r\.?o\.?|a\.?s\.?|ag|ltd|inc|se|spa|s\.?l\.?)\b\.?/u', '', self::fold((string) $company));
        return sha1(trim($title) . '|' . trim($company) . '|' . trim($place));
    }

    public static function url(?string $u): ?string
    {
        $u = trim((string) $u);
        return preg_match('#^https://#i', $u) ? mb_substr($u, 0, 700) : (preg_match('#^http://#i', $u) ? mb_substr($u, 0, 700) : null);
    }

    public static function date(mixed $v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        try {
            $d = is_numeric($v) ? (new \DateTimeImmutable('@' . (int) ((int) $v > 20_000_000_000 ? (int) $v / 1000 : $v))) : new \DateTimeImmutable((string) $v);
            return $d->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }
}
