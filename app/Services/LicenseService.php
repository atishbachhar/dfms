<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppLicenseLogModel;
use App\Models\AppLicenseModel;
use Config\Encryption;
use Config\License;
use RuntimeException;

class LicenseService
{
    private AppLicenseModel $licenseModel;
    private AppLicenseLogModel $logModel;
    private LicenseApiClient $api;
    private LicenseTokenVerifier $tokenVerifier;
    private InstallationIdentifierService $installation;
    private License $config;

    public function __construct(
        ?AppLicenseModel $licenseModel = null,
        ?AppLicenseLogModel $logModel = null,
        ?LicenseApiClient $api = null,
        ?LicenseTokenVerifier $tokenVerifier = null,
        ?InstallationIdentifierService $installation = null,
        ?License $config = null
    ) {
        $this->config        = $config ?? config(License::class);
        $this->licenseModel  = $licenseModel ?? new AppLicenseModel();
        $this->logModel      = $logModel ?? new AppLicenseLogModel();
        $this->api           = $api ?? new LicenseApiClient($this->config);
        $this->tokenVerifier = $tokenVerifier ?? new LicenseTokenVerifier($this->config);
        $this->installation = $installation ?? new InstallationIdentifierService();
    }

    public function status(): array
    {
        $installationId = $this->installation->get();
        $domain         = $this->installation->getDomain();
        $db             = db_connect();
        if (! $db->tableExists('app_license')) {
            return $this->statusArray('Not Activated', $installationId, $domain, null,
                'License database tables are missing. Run php spark migrate.');
        }

        $record = $this->licenseModel->current();
        if ($record === null) {
            return $this->statusArray('Not Activated', $installationId, $domain, null);
        }

        $storedStatus = (string) ($record['license_status'] ?? 'Not Activated');
        if (in_array($storedStatus, ['Expired', 'Suspended', 'Revoked'], true)) {
            return $this->statusArray($storedStatus, $installationId, $domain, $record);
        }

        $token       = $this->decrypt((string) ($record['activation_token'] ?? ''));
        $tokenResult = $token === ''
            ? ['valid' => false, 'message' => 'The local activation token is missing.', 'payload' => []]
            : $this->tokenVerifier->verify($token, $installationId, $domain);
        if (! ($tokenResult['valid'] ?? false)) {
            return $this->statusArray('Verification Required', $installationId, $domain, $record,
                (string) ($tokenResult['message'] ?? 'Activation token is invalid.'));
        }

        $lastVerified = strtotime((string) ($record['last_verified_at'] ?? '')) ?: 0;
        $ageHours     = $lastVerified > 0 ? (time() - $lastVerified) / 3600 : PHP_INT_MAX;
        if ($ageHours < $this->config->verificationIntervalHours) {
            return $this->statusArray('Active', $installationId, $domain, $record);
        }

        $licenseKey = $this->decrypt((string) ($record['license_key_encrypted'] ?? ''));
        if ($licenseKey === '') {
            return $this->statusArray('Verification Required', $installationId, $domain, $record,
                'The encrypted license key is unavailable. Activate the license again.');
        }

        $cacheKey    = 'license_verify_' . hash('sha256', $installationId);
        $verification = cache()->get($cacheKey);
        if (! is_array($verification)) {
            $verification = $this->api->verify($licenseKey, $installationId, $domain);
            cache()->save($cacheKey, $verification, 300);
        }

        if (! ($verification['ok'] ?? false)) {
            $serverStatus = (string) ($verification['status'] ?? 'Server Unavailable');
            if (in_array($serverStatus, ['Expired', 'Suspended', 'Revoked'], true)) {
                $this->licenseModel->saveCurrent(['license_status' => $serverStatus]);
                $this->logModel->record('verify', strtolower($serverStatus),
                    (string) ($verification['message'] ?? ''), (int) ($verification['http_code'] ?? 0));

                return $this->statusArray($serverStatus, $installationId, $domain, $record,
                    (string) ($verification['message'] ?? 'License is ' . strtolower($serverStatus) . '.'));
            }

            $httpCode = (int) ($verification['http_code'] ?? 0);
            if (($httpCode === 0 || $httpCode >= 500) && $ageHours <= $this->config->offlineGraceHours) {
                $message = 'License server unavailable; access is allowed during the offline grace period.';
                $this->logModel->record('verify', 'server_unavailable', $message, $httpCode);

                return $this->statusArray('Active', $installationId, $domain, $record, $message);
            }

            $message = (string) ($verification['message'] ?? 'License verification is required.');
            $this->licenseModel->saveCurrent(['license_status' => 'Verification Required']);
            $this->logModel->record('verify', 'failed', $message, $httpCode);

            return $this->statusArray('Verification Required', $installationId, $domain, $record, $message);
        }

        $responseData = $verification['data'] ?? [];
        $newToken     = (string) ($responseData['token'] ?? $responseData['activation_token'] ?? $responseData['data']['token'] ?? $token);
        $newTokenResult = $this->tokenVerifier->verify($newToken, $installationId, $domain);
        if (! ($newTokenResult['valid'] ?? false)) {
            $this->licenseModel->saveCurrent(['license_status' => 'Verification Required']);
            $message = (string) ($newTokenResult['message'] ?? 'License server returned an invalid token.');
            $this->logModel->record('verify', 'invalid_token', $message, (int) ($verification['http_code'] ?? 200));

            return $this->statusArray('Verification Required', $installationId, $domain, $record, $message);
        }

        $expiresAt  = (int) ($newTokenResult['payload']['exp'] ?? 0);
        $verifiedAt = date('Y-m-d H:i:s');
        $this->licenseModel->saveCurrent([
            'license_status'    => 'Active',
            'activation_token'  => $this->encrypt($newToken),
            'token_expires_at'  => $expiresAt > 0 ? date('Y-m-d H:i:s', $expiresAt) : null,
            'last_verified_at'  => $verifiedAt,
        ]);
        $record = array_merge($record, [
            'license_status'   => 'Active',
            'token_expires_at' => $expiresAt > 0 ? date('Y-m-d H:i:s', $expiresAt) : null,
            'last_verified_at' => $verifiedAt,
        ]);
        $this->logModel->record('verify', 'active', 'License verified.', (int) ($verification['http_code'] ?? 200));

        return $this->statusArray('Active', $installationId, $domain, $record);
    }

    public function activate(string $licenseKey): array
    {
        $licenseKey = trim($licenseKey);
        if ($licenseKey === '' || strlen($licenseKey) > 255 || ! preg_match('/^[A-Za-z0-9_-]{8,255}$/D', $licenseKey)) {
            return ['ok' => false, 'status' => 'Not Activated', 'message' => 'Enter a valid license key.'];
        }

        $db = db_connect();
        if (! $db->tableExists('app_license') || ! $db->tableExists('app_license_logs')) {
            return ['ok' => false, 'status' => 'Not Activated', 'message' => 'License database tables are missing. Run php spark migrate.'];
        }

        try {
            $this->encryptionKey();
        } catch (RuntimeException $error) {
            return ['ok' => false, 'status' => 'Not Activated', 'message' => $error->getMessage()];
        }

        $installationId = $this->installation->get();
        $domain         = $this->installation->getDomain();
        $response       = $this->api->activate($licenseKey, $installationId, $domain);
        $httpCode       = (int) ($response['http_code'] ?? 0);
        if (! ($response['ok'] ?? false)) {
            $message = (string) ($response['message'] ?? 'License activation failed.');
            $this->logModel->record('activate', 'failed', $message, $httpCode);

            return ['ok' => false, 'status' => (string) ($response['status'] ?? 'Verification Required'), 'message' => $message];
        }

        $data     = $response['data'] ?? [];
        $token    = (string) ($data['token'] ?? $data['activation_token'] ?? $data['data']['token'] ?? '');
        $verified = $this->tokenVerifier->verify($token, $installationId, $domain);
        if (! ($verified['valid'] ?? false)) {
            $message = (string) ($verified['message'] ?? 'License activation token is invalid.');
            $this->logModel->record('activate', 'invalid_token', $message, $httpCode);

            return ['ok' => false, 'status' => 'Verification Required', 'message' => $message];
        }

        $expiresAt = (int) ($verified['payload']['exp'] ?? 0);
        $now       = date('Y-m-d H:i:s');
        $this->licenseModel->saveCurrent([
            'product_code'          => $this->config->productCode,
            'installation_id'       => $installationId,
            'license_key_hash'      => hash_hmac('sha256', $licenseKey, $this->config->apiKey),
            'license_key_encrypted' => $this->encrypt($licenseKey),
            'license_status'        => 'Active',
            'domain'                => $domain,
            'activation_token'      => $this->encrypt($token),
            'token_expires_at'      => $expiresAt > 0 ? date('Y-m-d H:i:s', $expiresAt) : null,
            'activated_at'          => $now,
            'last_verified_at'      => $now,
        ]);
        $this->logModel->record('activate', 'success', 'License activated.', $httpCode);

        return [
            'ok'         => true,
            'status'     => 'Active',
            'message'    => 'License activated successfully.',
            'expiration' => $expiresAt > 0 ? date('Y-m-d H:i:s', $expiresAt) : null,
        ];
    }

    public function deactivate(): array
    {
        $db = db_connect();
        if (! $db->tableExists('app_license')) {
            return ['ok' => false, 'message' => 'License database tables are missing. Run php spark migrate.'];
        }

        $record = $this->licenseModel->current();
        if ($record === null) {
            return ['ok' => false, 'message' => 'No activated license was found.'];
        }

        $licenseKey = $this->decrypt((string) ($record['license_key_encrypted'] ?? ''));
        if ($licenseKey === '') {
            return ['ok' => false, 'message' => 'The encrypted license key is unavailable; contact support to deactivate this installation.'];
        }

        $installationId = $this->installation->get();
        $domain         = $this->installation->getDomain();
        $response       = $this->api->deactivate($licenseKey, $installationId, $domain);
        if (! ($response['ok'] ?? false)) {
            $message = (string) ($response['message'] ?? 'License deactivation failed.');
            $this->logModel->record('deactivate', 'failed', $message, (int) ($response['http_code'] ?? 0));

            return ['ok' => false, 'message' => $message];
        }

        $this->licenseModel->saveCurrent([
            'license_status'        => 'Not Activated',
            'license_key_hash'      => '',
            'license_key_encrypted' => '',
            'activation_token'      => '',
            'token_expires_at'      => null,
            'last_verified_at'      => null,
        ]);
        $this->logModel->record('deactivate', 'success', 'License deactivated.', (int) ($response['http_code'] ?? 200));

        return ['ok' => true, 'message' => 'License deactivated successfully.'];
    }

    public function canAccess(): bool
    {
        return ($this->status()['status'] ?? '') === 'Active';
    }

    private function statusArray(string $status, string $installationId, string $domain, ?array $record, ?string $message = null): array
    {
        return [
            'status'           => $status,
            'installation_id'  => $installationId,
            'domain'           => (string) ($record['domain'] ?? $domain),
            'product_code'     => $this->config->productCode,
            'activated_at'     => $record['activated_at'] ?? null,
            'expires_at'       => $record['token_expires_at'] ?? null,
            'last_verified_at' => $record['last_verified_at'] ?? null,
            'message'          => $message,
        ];
    }

    private function encrypt(string $value): string
    {
        $key        = $this->encryptionKey();
        $nonce      = random_bytes(12);
        $ciphertext = openssl_encrypt($value, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag);
        if ($ciphertext === false) {
            throw new RuntimeException('Unable to encrypt local license credentials.');
        }

        return 'gcm:' . base64_encode($nonce . $tag . $ciphertext);
    }

    private function decrypt(string $value): string
    {
        if ($value === '' || ! str_starts_with($value, 'gcm:') || ! function_exists('openssl_decrypt')) {
            return '';
        }

        $raw = base64_decode(substr($value, 4), true);
        if ($raw === false || strlen($raw) < 28) {
            return '';
        }

        try {
            $key = $this->encryptionKey();
        } catch (RuntimeException) {
            return '';
        }

        $plaintext = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key,
            OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));

        return $plaintext === false ? '' : $plaintext;
    }

    private function encryptionKey(): string
    {
        if (! function_exists('openssl_encrypt') || ! function_exists('openssl_decrypt')) {
            throw new RuntimeException('OpenSSL is required to protect local license credentials.');
        }

        $keyMaterial = $this->config->tokenSecret !== ''
            ? $this->config->tokenSecret
            : (string) config(Encryption::class)->key;
        if ($keyMaterial === '') {
            throw new RuntimeException('Set encryption.key or LICENSE_TOKEN_SECRET to protect local license credentials.');
        }

        return hash('sha256', $keyMaterial, true);
    }
}
