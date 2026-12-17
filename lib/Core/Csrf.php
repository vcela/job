<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        $t = Session::get('_csrf');
        if (!is_string($t)) {
            $t = bin2hex(random_bytes(32));
            Session::set('_csrf', $t);
        }
        return $t;
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function verify(string $token): void
    {
        $t = Session::get('_csrf');
        if (!is_string($t) || $token === '' || !hash_equals($t, $token)) {
            throw new HttpException(419);
        }
    }
}
