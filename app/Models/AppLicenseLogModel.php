<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class AppLicenseLogModel extends Model
{
    protected $table = 'app_license_logs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['action', 'status', 'message', 'response_code', 'created_at'];

    public function record(string $action, string $status, string $message = '', int $responseCode = 0): void
    {
        if (! $this->db->tableExists($this->table)) {
            log_message('warning', 'License event not persisted because the {table} table is missing: {action} ({status}).', [
                'table'  => $this->table,
                'action' => $action,
                'status' => $status,
            ]);

            return;
        }

        $this->insert([
            'action'        => $action,
            'status'        => $status,
            'message'       => substr($message, 0, 1000),
            'response_code' => $responseCode,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }
}
