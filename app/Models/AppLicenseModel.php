<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class AppLicenseModel extends Model
{
    protected $table = 'app_license';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'product_code', 'installation_id', 'license_key_hash', 'license_key_encrypted',
        'license_status', 'domain', 'activation_token', 'token_expires_at',
        'activated_at', 'last_verified_at', 'created_at', 'updated_at',
    ];

    public function current(): ?array
    {
        return $this->orderBy('id', 'DESC')->first();
    }

    public function saveCurrent(array $data): void
    {
        $current = $this->current();
        $data['updated_at'] = date('Y-m-d H:i:s');

        if ($current === null) {
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->insert($data);

            return;
        }

        $this->update((int) $current['id'], $data);
    }
}
