<?php
declare(strict_types=1);

namespace App\Core;

/** Cleaning of user input before it goes to the database. Null means "empty". */
final class Input
{
    public static function text(mixed $value, int $max): ?string
    {
        $value = is_string($value) ? trim(preg_replace('/[ \t]+/u', ' ', $value) ?? '') : '';
        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    public static function longText(mixed $value, int $max = 5000): ?string
    {
        $value = is_string($value) ? trim(str_replace("\r\n", "\n", $value)) : '';
        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    /** Only http(s) links; a bare domain gets https://. */
    public static function url(mixed $value, int $max = 500): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        if ($value === '') {
            return null;
        }
        if (!preg_match('#^https?://#i', $value)) {
            $value = 'https://' . $value;
        }
        $parts = parse_url($value);
        if (!$parts || empty($parts['host']) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || strlen($value) > $max) {
            return null;
        }
        return filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }

    public static function email(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        return filter_var($value, FILTER_VALIDATE_EMAIL) && strlen($value) <= 190 ? $value : null;
    }

    public static function money(mixed $value): ?int
    {
        $n = (int) preg_replace('/\D/', '', is_string($value) ? $value : '');
        return $n > 0 ? min($n, 99_999_999) : null;
    }

    public static function date(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $d && $d->format('Y-m-d') === $value ? $value : null;
    }

    public static function oneOf(mixed $value, array $allowed, ?string $default = null): ?string
    {
        return in_array($value, $allowed, true) ? $value : $default;
    }
}
