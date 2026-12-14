<?php

declare(strict_types=1);

namespace App\Services;

use Config\License;
use Config\Services;
use Throwable;

class LicenseApiClient
{
    private License $config;

    public function __construct(?License $config = null)
    {
        $this->config = $config ?? config(License::class);
    }

    public function activate(string $licenseKey, string $installationId, string $domain): array
    {
        return $this->post('/licenses/activate', $licenseKey, $installationId, $domain);
    }

    public function verify(string $licenseKey, string $installationId, string $domain): array
    {
        return $this->post('/licenses/verify', $licenseKey, $installationId, $domain);
    }

    public function deactivate(string $licenseKey, string $installationId, string $domain): array
    {
        return $this->post('/licenses/deactivate', $licenseKey, $installationId, $domain);
    }

    private function post(string $endpoint, string $licenseKey, string $installationId, string $domain): array
    {
        if ($this->config->serverUrl === '' || $this->config->apiKey === '') {
            return [
                'ok'        => false,
                'status'    => 'Server Unavailable',
                'http_code' => 0,
                'message'   => 'License server URL or product API key is not configured.',
                'data'      => [],
            ];
        }

        $scheme      = strtolower((string) parse_url($this->config->serverUrl, PHP_URL_SCHEME));
        $host        = strtolower(trim((string) parse_url($this->config->serverUrl, PHP_URL_HOST), '[]'));
        $isLocalHttp = $scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        if ($scheme !== 'https' && ! $isLocalHttp) {
            return [
                'ok'        => false,
                'status'    => 'Server Unavailable',
                'http_code' => 0,
                'message'   => 'License server must use HTTPS.',
                'data'      => [],
            ];
        }

        try {
            $response = Services::curlrequest()->request('POST', $this->config->serverUrl . $endpoint, [
                'headers' => [
                    'Accept'           => 'application/json',
                    'X-Product-API-Key' => $this->config->apiKey,
                    'Authorization'    => 'Bearer ' . $this->config->apiKey,
                ],
                'json' => [
                    'license_key'     => $licenseKey,
                    'product_code'    => $this->config->productCode,
                    'installation_id' => $installationId,
                    'domain'           => $domain,
                ],
                'timeout'        => $this->config->responseTimeout,
                'connect_timeout'=> $this->config->connectTimeout,
                'http_errors'    => false,
            ]);
        } catch (Throwable $error) {
            log_message('error', 'License API transport failure ({exception}): {message}', [
                'exception' => $error::class,
                'message'   => $error->getMessage(),
            ]);

            return [
                'ok'        => false,
                'status'    => 'Server Unavailable',
                'http_code' => 0,
                'message'   => 'Unable to connect to the license server. Check LICENSE_SERVER_URL and server availability.',
                'data'      => [],
            ];
        }

        $httpCode = $response->getStatusCode();
        $data     = json_decode((string) $response->getBody(), true);
        if (! is_array($data)) {
            return [
                'ok'        => false,
                'status'    => 'Server Unavailable',
                'http_code' => $httpCode,
                'message'   => $httpCode >= 400
                    ? 'License server returned HTTP ' . $httpCode . ' with a non-JSON response. Check the API URL.'
                    : 'License server returned invalid JSON.',
                'data' => [],
            ];
        }

        $status = $this->normalizeStatus((string) ($data['status'] ?? $data['license_status'] ?? $data['code'] ?? ''));
        if ($httpCode < 200 || $httpCode >= 300) {
            $message = trim((string) ($data['message'] ?? $data['error'] ?? $data['code'] ?? ''));

            return [
                'ok'        => false,
                'status'    => $status ?: 'Server Unavailable',
                'http_code' => $httpCode,
                'message'   => $message !== '' ? $message : 'License server returned HTTP ' . $httpCode . '.',
                'data'      => $data,
            ];
        }

        return [
            'ok'        => (bool) ($data['success'] ?? ($status !== '')),
            'status'    => $status ?: 'Active',
            'http_code' => $httpCode,
            'message'   => (string) ($data['message'] ?? ''),
            'data'      => $data,
        ];
    }

    private function normalizeStatus(string $status): string
    {
        $status = strtolower(str_replace(['_', '-'], ' ', trim($status)));
        if (str_contains($status, 'revok')) {
            return 'Revoked';
        }
        if (str_contains($status, 'suspend')) {
            return 'Suspended';
        }
        if (str_contains($status, 'expir')) {
            return 'Expired';
        }

        return match ($status) {
            'active', 'activated'        => 'Active',
            'verification required'      => 'Verification Required',
            'inactive', 'not activated'  => 'Not Activated',
            default                      => '',
        };
    }
}
