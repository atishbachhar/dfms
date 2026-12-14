<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;

/**
 * Stateless HMAC-signed bearer tokens for API/mobile clients.
 *
 * Device authentication is handled separately by IotIngestionService using
 * the registered device secret hash.
 */
class TokenService
{
    private const TTL_SECONDS = 86400;

    /**
     * @param array<string, mixed> $claims
     */
    public function issue(int $userId, array $claims = [], ?int $ttl = null): string
    {
        $payload = array_merge($claims, [
            'uid' => $userId,
            'iat' => time(),
            'exp' => time() + ($ttl ?? self::TTL_SECONDS),
            'jti' => bin2hex(random_bytes(12)),
        ]);

        $encoded = rtrim(strtr(base64_encode((string) json_encode($payload, JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');

        return $encoded . '.' . $this->sign($encoded);
    }

    /**
     * @return array<string, mixed>
     */
    public function verify(string $token): array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 2) {
            throw new InvalidArgumentException('Malformed token');
        }

        [$encoded, $signature] = $parts;

        if (! hash_equals($this->sign($encoded), $signature)) {
            throw new InvalidArgumentException('Invalid token signature');
        }

        $json = base64_decode(strtr($encoded, '-_', '+/'), true);

        if ($json === false) {
            throw new InvalidArgumentException('Invalid token payload');
        }

        $payload = json_decode($json, true);

        if (! is_array($payload) || ! isset($payload['uid'], $payload['exp'])) {
            throw new InvalidArgumentException('Invalid token claims');
        }

        if ((int) $payload['exp'] < time()) {
            throw new InvalidArgumentException('Token expired');
        }

        return $payload;
    }

    public function userIdFromHeader(?string $header = null): ?int
    {
        $header ??= service('request')->getHeaderLine('Authorization');
        $header = trim($header);

        if ($header === '') {
            return null;
        }

        if (stripos($header, 'Bearer ') !== 0) {
            return null;
        }

        try {
            $payload = $this->verify(trim(substr($header, 7)));

            return (int) $payload['uid'];
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    protected function sign(string $data): string
    {
        $secret = (string) (getenv('app.apiSecret') ?: '');

        if ($secret === '') {
            throw new RuntimeException('app.apiSecret is not configured. Set it in .env.');
        }

        return rtrim(strtr(base64_encode(hash_hmac('sha256', $data, $secret, true)), '+/', '-_'), '=');
    }
}
