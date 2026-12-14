<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

class License extends BaseConfig
{
    public string $serverUrl = 'http://localhost/license/api/v1';
    public string $productCode = 'DFMS';
    public string $apiKey = '';
    public int $offlineGraceHours = 72;
    public int $verificationIntervalHours = 24;
    public int $connectTimeout = 10;
    public int $responseTimeout = 20;
    public string $tokenPublicKey = '';
    public string $tokenSecret = '';
    public string $supportEmail = 'support@example.com';
    public string $supportUrl = '';

    public function __construct()
    {
        parent::__construct();
        $this->serverUrl = rtrim((string) env('LICENSE_SERVER_URL', $this->serverUrl), '/');
        $this->productCode = (string) env('LICENSE_PRODUCT_CODE', $this->productCode);
        $this->apiKey = (string) env('LICENSE_API_KEY', $this->apiKey);
        $this->offlineGraceHours = max(0, (int) env('LICENSE_OFFLINE_GRACE_HOURS', $this->offlineGraceHours));
        $this->verificationIntervalHours = max(1, (int) env('LICENSE_VERIFICATION_INTERVAL', $this->verificationIntervalHours));
        $this->connectTimeout = max(1, (int) env('LICENSE_CONNECT_TIMEOUT', $this->connectTimeout));
        $this->responseTimeout = max(1, (int) env('LICENSE_RESPONSE_TIMEOUT', $this->responseTimeout));
        $this->tokenPublicKey = (string) env('LICENSE_TOKEN_PUBLIC_KEY', $this->tokenPublicKey);
        $this->tokenSecret = (string) env('LICENSE_TOKEN_SECRET', $this->tokenSecret);
        $this->supportEmail = (string) env('LICENSE_SUPPORT_EMAIL', $this->supportEmail);
        $this->supportUrl = (string) env('LICENSE_SUPPORT_URL', $this->supportUrl);
    }
}
