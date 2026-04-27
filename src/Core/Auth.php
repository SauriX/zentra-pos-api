<?php

declare(strict_types=1);

namespace App\Core;

use stdClass;
use Throwable;

final class Auth
{
    private static string $secret;
    private static int $ttl;

    private static function init(): void
    {
        if (!isset(self::$secret)) {
            $config     = require __DIR__ . '/../../config/app.php';
            self::$secret = $config['jwt_secret'];
            self::$ttl    = $config['jwt_ttl'];
        }
    }

    public static function generateToken(array $payload): string
    {
        self::init();

        $now = time();
        $claims = array_merge($payload, [
            'iat' => $now,
            'exp' => $now + self::$ttl,
        ]);

        return self::encodeHs256($claims, self::$secret);
    }

    public static function validateToken(string $token): ?stdClass
    {
        self::init();

        try {
            $payload = self::decodeHs256($token, self::$secret);

            if (isset($payload['exp']) && time() >= (int) $payload['exp']) {
                return null;
            }

            return json_decode((string) json_encode($payload, JSON_UNESCAPED_UNICODE), false, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }
    }

    private static function encodeHs256(array $payload, string $secret): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];

        $headerEncoded = self::base64UrlEncode((string) json_encode($header, JSON_UNESCAPED_UNICODE));
        $payloadEncoded = self::base64UrlEncode((string) json_encode($payload, JSON_UNESCAPED_UNICODE));

        $signature = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, $secret, true);
        $signatureEncoded = self::base64UrlEncode($signature);

        return $headerEncoded . '.' . $payloadEncoded . '.' . $signatureEncoded;
    }

    private static function decodeHs256(string $token, string $secret): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new \RuntimeException('Invalid token format');
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        $expected = self::base64UrlEncode(hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, $secret, true));
        if (!hash_equals($expected, $signatureEncoded)) {
            throw new \RuntimeException('Invalid token signature');
        }

        $payloadJson = self::base64UrlDecode($payloadEncoded);
        $payload = json_decode($payloadJson, true);

        if (!is_array($payload)) {
            throw new \RuntimeException('Invalid token payload');
        }

        return $payload;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}
