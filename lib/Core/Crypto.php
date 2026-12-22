<?php
declare(strict_types=1);

namespace App\Core;

/** Symmetric encryption for small secrets stored in the database (key derived from security.app_key). */
final class Crypto
{
    private static function key(string $purpose): string
    {
        // Changing security.app_key makes stored secrets unreadable (users then have to set up 2FA again).
        $appKey = (string) Config::get('security.app_key', '');
        return sodium_crypto_generichash($purpose . '|' . ($appKey !== '' ? $appKey : 'dev-only-key'), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }

    public static function encrypt(string $plain, string $purpose): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key($purpose)));
    }

    public static function decrypt(string $stored, string $purpose): ?string
    {
        $raw = base64_decode($stored, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), self::key($purpose));
        return $plain === false ? null : $plain;
    }
}
