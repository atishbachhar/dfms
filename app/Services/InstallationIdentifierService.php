<?php

declare(strict_types=1);

namespace App\Services;

class InstallationIdentifierService
{
    private string $filePath;

    public function __construct(?string $filePath = null)
    {
        $this->filePath = $filePath ?? WRITEPATH . 'license-installation.json';
    }

    public function get(): string
    {
        if (is_file($this->filePath)) {
            $data = json_decode((string) file_get_contents($this->filePath), true);
            $id   = is_array($data) ? trim((string) ($data['installation_id'] ?? '')) : '';

            if ($this->isUuid($id)) {
                return $id;
            }
        }

        $db = db_connect();
        if ($db->tableExists('app_license')) {
            $row = $db->table('app_license')
                ->select('installation_id')
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            $id = trim((string) ($row['installation_id'] ?? ''));

            if ($this->isUuid($id)) {
                $this->persist($id);

                return $id;
            }
        }

        $id = $this->generateUuid();
        $this->persist($id);

        return $id;
    }

    public function getDomain(): string
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? parse_url((string) config('App')->baseURL, PHP_URL_HOST));

        return strtolower(preg_replace('/:\d+$/', '', $host) ?: '');
    }

    private function persist(string $id): void
    {
        $directory = dirname($this->filePath);
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Unable to create the license installation identifier directory.');
        }

        $written = file_put_contents($this->filePath, json_encode([
            'installation_id' => $id,
            'created_at'      => date(DATE_ATOM),
        ], JSON_UNESCAPED_SLASHES), LOCK_EX);
        if ($written === false) {
            throw new \RuntimeException('Unable to save the license installation identifier.');
        }

        @chmod($this->filePath, 0600);
    }

    private function generateUuid(): string
    {
        $bytes    = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex      = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20)
        );
    }

    private function isUuid(string $value): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $value) === 1;
    }
}
