<?php

declare(strict_types=1);

namespace App\Services;

use Config\License;

class LicenseTokenVerifier
{
    private License $config;

    public function __construct(?License $config = null)
    {
        $this->config = $config ?? config(License::class);
    }

    public function verify(string $token, string $installationId, string $domain): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return ['valid' => false, 'message' => 'Unsupported activation token format.', 'payload' => []];
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
        $header = json_decode($this->base64UrlDecode($encodedHeader), true);
        $payload = json_decode($this->base64UrlDecode($encodedPayload), true);
        if (! is_array($header) || ! is_array($payload)) {
            return ['valid' => false, 'message' => 'Activation token is malformed.', 'payload' => []];
        }

        $signedData = $encodedHeader . '.' . $encodedPayload;
        $signature  = $this->base64UrlDecode($encodedSignature);
        $algorithm  = (string) ($header['alg'] ?? '');
        $valid      = false;

        if ($algorithm === 'HS256') {
            if ($this->config->apiKey === '') {
                return ['valid' => false, 'message' => 'HS256 token verification requires LICENSE_API_KEY.', 'payload' => $payload];
            }

            $valid = hash_equals(hash_hmac('sha256', $signedData, $this->config->apiKey, true), $signature);
        } elseif ($algorithm === 'RS256' && $this->config->tokenPublicKey !== '') {
            $valid = function_exists('openssl_verify')
                && openssl_verify($signedData, $signature, $this->config->tokenPublicKey, OPENSSL_ALGO_SHA256) === 1;
        } else {
            return [
                'valid'   => false,
                'message' => 'Unsupported or unconfigured activation token algorithm: ' . ($algorithm ?: 'unspecified') . '.',
                'payload' => $payload,
            ];
        }

        if (! $valid) {
            return ['valid' => false, 'message' => 'Activation token signature does not match the configured verification key.', 'payload' => $payload];
        }

        $expiresAt = (int) ($payload['exp'] ?? strtotime((string) ($payload['expires_at'] ?? '')));
        if ($expiresAt <= time()) {
            return ['valid' => false, 'message' => 'License token has expired.', 'payload' => $payload];
        }
        if (($payload['product_code'] ?? $this->config->productCode) !== $this->config->productCode) {
            return ['valid' => false, 'message' => 'License token product does not match.', 'payload' => $payload];
        }
        if (isset($payload['installation_id']) && (string) $payload['installation_id'] !== $installationId) {
            return ['valid' => false, 'message' => 'License token installation does not match.', 'payload' => $payload];
        }
        if (isset($payload['domain']) && strtolower(trim((string) $payload['domain'])) !== strtolower(trim($domain))) {
            return ['valid' => false, 'message' => 'License token domain does not match.', 'payload' => $payload];
        }

        $status = strtolower((string) ($payload['status'] ?? $payload['license_status'] ?? 'active'));
        if (in_array($status, ['expired', 'revoked', 'suspended'], true)) {
            return ['valid' => false, 'message' => 'License is ' . $status . '.', 'payload' => $payload];
        }

        return ['valid' => true, 'message' => 'License token is valid.', 'payload' => $payload];
    }

    private function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder > 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }
}
