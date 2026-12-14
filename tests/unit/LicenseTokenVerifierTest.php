<?php

declare(strict_types=1);

use App\Services\LicenseTokenVerifier;
use CodeIgniter\Test\CIUnitTestCase;
use Config\License;

/**
 * @internal
 */
final class LicenseTokenVerifierTest extends CIUnitTestCase
{
    public function testAcceptsValidHs256Token(): void
    {
        $verifier = $this->verifier();
        $token    = $this->token($this->payload(), 'shared-secret');

        $result = $verifier->verify($token, 'installation-123', 'dfms.example.com');

        $this->assertTrue($result['valid']);
    }

    public function testRejectsInvalidHs256Signature(): void
    {
        $verifier = $this->verifier();
        $token    = $this->token($this->payload(), 'wrong-secret');

        $result = $verifier->verify($token, 'installation-123', 'dfms.example.com');

        $this->assertFalse($result['valid']);
    }

    public function testRejectsTokenForDifferentInstallation(): void
    {
        $verifier = $this->verifier();
        $token    = $this->token($this->payload(), 'shared-secret');

        $result = $verifier->verify($token, 'another-installation', 'dfms.example.com');

        $this->assertFalse($result['valid']);
    }

    private function verifier(): LicenseTokenVerifier
    {
        $config = new License();
        $config->apiKey = 'shared-secret';
        $config->productCode = 'DFMS';

        return new LicenseTokenVerifier($config);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'exp'             => time() + 3600,
            'product_code'    => 'DFMS',
            'installation_id' => 'installation-123',
            'domain'          => 'dfms.example.com',
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function token(array $payload, string $secret): string
    {
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body   = $this->base64UrlEncode((string) json_encode($payload));
        $input  = $header . '.' . $body;
        $signature = $this->base64UrlEncode(hash_hmac('sha256', $input, $secret, true));

        return $input . '.' . $signature;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
