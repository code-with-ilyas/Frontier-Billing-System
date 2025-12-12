<?php

namespace App\Helpers;

class SignatureHelper
{
    // Normalize secret: if APP_KEY uses base64: prefix, decode it
    public static function normalizeSecret(string $key): string
    {
        if (str_starts_with($key, 'base64:')) {
            return base64_decode(substr($key, 7));
        }
        return $key;
    }

    /**
     * Generate HMAC signature for given data (array)
     */
    public static function generate(array $data, string $rawSecret): string
    {
        // Ensure deterministic ordering
        ksort($data);
        $payload = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return hash_hmac('sha256', $payload, $rawSecret);
    }

    /**
     * Verify signature in timing-safe way
     */
    public static function verify(array $data, string $rawSecret, string $signature): bool
    {
        $expected = self::generate($data, $rawSecret);
        return hash_equals($expected, $signature);
    }
}
