<?php
declare(strict_types=1);

namespace App\Account;

use App\Core\Config;

/** "Sign in with Google" via OAuth 2.0 authorization code flow with PKCE (scopes: openid email profile). */
final class Google
{
    private const AUTH = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN = 'https://oauth2.googleapis.com/token';
    private const USERINFO = 'https://openidconnect.googleapis.com/v1/userinfo';

    public static function enabled(): bool
    {
        return (string) Config::get('google.client_id', '') !== '' && (string) Config::get('google.client_secret', '') !== '';
    }

    public static function redirectUri(): string
    {
        return abs_url('/prihlaseni/google/zpet', 'cs');
    }

    /** @return array{url: string, state: string, verifier: string} */
    public static function start(): array
    {
        $state = bin2hex(random_bytes(16));
        $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $url = self::AUTH . '?' . http_build_query([
            'client_id' => Config::get('google.client_id'),
            'redirect_uri' => self::redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ]);
        return ['url' => $url, 'state' => $state, 'verifier' => $verifier];
    }

    /** @return array{sub: string, email: string, email_verified: bool, name: string} */
    public static function finish(string $code, string $verifier): array
    {
        $token = self::post(self::TOKEN, [
            'code' => $code,
            'client_id' => Config::get('google.client_id'),
            'client_secret' => Config::get('google.client_secret'),
            'redirect_uri' => self::redirectUri(),
            'grant_type' => 'authorization_code',
            'code_verifier' => $verifier,
        ]);
        $access = (string) ($token['access_token'] ?? '');
        if ($access === '') {
            throw new \RuntimeException('Google token exchange failed: ' . (string) ($token['error'] ?? 'unknown'));
        }
        // Userinfo is fetched over TLS straight from Google, so the claims need no separate signature check.
        $info = self::get(self::USERINFO, $access);
        $sub = (string) ($info['sub'] ?? '');
        $email = mb_strtolower((string) ($info['email'] ?? ''));
        if ($sub === '' || $email === '') {
            throw new \RuntimeException('Google userinfo incomplete');
        }
        return [
            'sub' => $sub,
            'email' => $email,
            'email_verified' => ($info['email_verified'] ?? false) === true || ($info['email_verified'] ?? '') === 'true',
            'name' => mb_substr((string) ($info['name'] ?? ''), 0, 120),
        ];
    }

    private static function post(string $url, array $fields): array
    {
        return self::request($url, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($fields)]);
    }

    private static function get(string $url, string $bearer): array
    {
        return self::request($url, [CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $bearer]]);
    }

    private static function request(string $url, array $opts): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, $opts + [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 20]);
        $raw = curl_exec($ch);
        if ($raw === false) {
            throw new \RuntimeException('Google request failed: ' . curl_error($ch));
        }
        $res = json_decode((string) $raw, true);
        return is_array($res) ? $res : [];
    }
}
