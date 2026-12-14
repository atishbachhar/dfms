<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Customer-specific price: milk_subscriptions.unit_rate. Blank means the
 * product's default rate (DeliveryService::plan / cleanLines).
 */
class AddSubscriptionRate extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('milk_subscriptions', [
            'unit_rate' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true, 'after' => 'quantity_per_day'],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('milk_subscriptions', 'unit_rate');
    }
}
