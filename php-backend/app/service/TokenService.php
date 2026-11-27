<?php

namespace app\service;

use think\facade\Env;

/**
 * HMAC-SHA256 自签 token，payload 含 uid / type / exp
 */
class TokenService
{
    public static function make(array $payload, int $ttl = 86400): string
    {
        $secret = Env::get('TOKEN_KEY', '');
        $header = ['alg' => 'HS256', 'typ' => 'TKN'];
        $payload['exp'] = time() + $ttl;

        $h = self::b64url(json_encode($header));
        $p = self::b64url(json_encode($payload));
        $s = self::b64url(hash_hmac('sha256', $h . '.' . $p, $secret, true));

        return $h . '.' . $p . '.' . $s;
    }

    public static function parse(?string $token): ?array
    {
        if (!$token || substr_count($token, '.') !== 2) {
            return null;
        }

        $secret = Env::get('TOKEN_KEY', '');
        [$h, $p, $s] = explode('.', $token);

        $expect = self::b64url(hash_hmac('sha256', $h . '.' . $p, $secret, true));
        if (!hash_equals($expect, $s)) {
            return null;
        }

        $payload = json_decode(self::b64urlDecode($p), true);
        if (!$payload || !isset($payload['exp']) || $payload['exp'] < time()) {
            return null;
        }
        return $payload;
    }

    private static function b64url(string $s): string
    {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($s));
    }

    private static function b64urlDecode(string $s): string
    {
        return base64_decode(str_replace(['-', '_'], ['+', '/'], $s));
    }
}
