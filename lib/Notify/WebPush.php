<?php
declare(strict_types=1);

namespace App\Notify;

use App\Core\Config;
use App\Core\Settings;

/**
 * Web Push without libraries: RFC 8291 (aes128gcm payload encryption) and RFC 8292 (VAPID, ES256).
 * The VAPID private key lives in app_settings (database), never in Git.
 */
final class WebPush
{
    private const P256_SPKI = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    public static function b64(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function unb64(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    }

    public static function publicKey(): string
    {
        return Settings::get('push.vapid_public');
    }

    public static function ready(): bool
    {
        return self::publicKey() !== '' && Settings::get('push.vapid_private') !== '';
    }

    /** Creates a new VAPID key pair. Existing subscriptions stop working, so callers must confirm. */
    public static function generateKeys(): void
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if ($key === false || !openssl_pkey_export($key, $pem)) {
            throw new \RuntimeException('OpenSSL could not create an EC key');
        }
        Settings::set('push.vapid_private', $pem);
        Settings::set('push.vapid_public', self::b64(self::rawPublic($key)));
    }

    public static function rawPublic(\OpenSSLAsymmetricKey $key): string
    {
        $d = openssl_pkey_get_details($key);
        return "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
    }

    public static function publicFromRaw(string $point): \OpenSSLAsymmetricKey
    {
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin(self::P256_SPKI) . $point), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $k = openssl_pkey_get_public($pem);
        if ($k === false) {
            throw new \RuntimeException('Invalid public key');
        }
        return $k;
    }

    /** Builds a P-256 private key from the raw scalar and public point (used by tests with fixed vectors). */
    public static function privateFromRaw(string $d, string $point): \OpenSSLAsymmetricKey
    {
        $der = hex2bin('30770201010420') . $d . hex2bin('a00a06082a8648ce3d030107a144034200') . $point;
        $pem = "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
        $k = openssl_pkey_get_private($pem);
        if ($k === false) {
            throw new \RuntimeException('Invalid private key');
        }
        return $k;
    }

    /** RFC 8291 encryption; $asKey and $salt are only passed by tests. */
    public static function encrypt(string $payload, string $uaPublic, string $authSecret, ?\OpenSSLAsymmetricKey $asKey = null, ?string $salt = null): string
    {
        $asKey ??= openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $salt ??= random_bytes(16);
        $asPublic = self::rawPublic($asKey);
        $shared = openssl_pkey_derive(self::publicFromRaw($uaPublic), $asKey, 32);
        if ($shared === false) {
            throw new \RuntimeException('ECDH failed');
        }
        $prkKey = hash_hmac('sha256', $shared, $authSecret, true);
        $ikm = hash_hmac('sha256', "WebPush: info\0" . $uaPublic . $asPublic . "\x01", $prkKey, true);
        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\0\x01", $prk, true), 0, 16);
        $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\0\x01", $prk, true), 0, 12);
        $tag = '';
        $ct = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($ct === false) {
            throw new \RuntimeException('Encryption failed');
        }
        return $salt . pack('N', 4096) . chr(strlen($asPublic)) . $asPublic . $ct . $tag;
    }

    /** Signed VAPID header value for the push service behind $endpoint. */
    public static function vapid(string $endpoint): string
    {
        $p = parse_url($endpoint);
        $aud = $p['scheme'] . '://' . $p['host'];
        $sub = (string) Config::get('vapid.subject', '') ?: 'mailto:' . (string) Config::get('mail.from', 'noreply@czech-this.com');
        $input = self::b64('{"typ":"JWT","alg":"ES256"}') . '.' . self::b64((string) json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => $sub], JSON_UNESCAPED_SLASHES));
        $key = openssl_pkey_get_private(Settings::get('push.vapid_private'));
        if ($key === false || !openssl_sign($input, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('VAPID signing failed');
        }
        return 'vapid t=' . $input . '.' . self::b64(self::derToRaw($der)) . ', k=' . self::publicKey();
    }

    /** ECDSA DER signature → 64-byte r||s as JWS requires. */
    public static function derToRaw(string $der): string
    {
        $pos = 2 + (ord($der[1]) & 0x80 ? ord($der[1]) & 0x7f : 0);
        $out = '';
        for ($i = 0; $i < 2; $i++) {
            $len = ord($der[$pos + 1]);
            $int = substr($der, $pos + 2, $len);
            $out .= str_pad(ltrim($int, "\0"), 32, "\0", STR_PAD_LEFT);
            $pos += 2 + $len;
        }
        return $out;
    }

    /**
     * Sends payloads in parallel.
     * @param list<array{sub: array, payload: array}> $messages
     * @return list<int> HTTP status per message (0 = network error)
     */
    public static function send(array $messages): array
    {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($messages as $i => $m) {
            $sub = $m['sub'];
            $body = self::encrypt((string) json_encode($m['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), self::unb64($sub['p256dh']), self::unb64($sub['auth']));
            $ch = curl_init($sub['endpoint']);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/octet-stream',
                    'Content-Encoding: aes128gcm',
                    'TTL: 86400',
                    'Urgency: normal',
                    'Authorization: ' . self::vapid($sub['endpoint']),
                ],
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$i] = $ch;
        }
        do {
            $st = curl_multi_exec($mh, $running);
            if ($running) {
                curl_multi_select($mh, 0.5);
            }
        } while ($running && $st === CURLM_OK);
        $out = [];
        foreach ($handles as $i => $ch) {
            $out[$i] = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_multi_remove_handle($mh, $ch);
        }
        curl_multi_close($mh);
        return $out;
    }
}
