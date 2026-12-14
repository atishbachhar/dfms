<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Built-in system settings and notification templates every installation needs.
 *
 * Idempotent: a setting or template that already exists is left unchanged, so it
 * is safe on a fresh database, after InitialSetupSeeder and on upgrades.
 */
class SystemSettingsSeeder extends Seeder
{
    /** setting_key => default value */
    public const SETTINGS = [
        'app_name'                => 'Dairy Farm Management System',
        'default_locale'          => 'en',
        'supported_locales'       => 'en,bn,hi',
        'invoice_prefix'          => 'INV',
        'journal_prefix'          => 'JV',
        'receipt_prefix'          => 'RCPT',
        'collection_prefix'       => 'MC',
        'purchase_prefix'         => 'PO',
        'grn_prefix'              => 'GRN',
        'expense_prefix'          => 'EXP',
        'animal_code_prefix'      => 'GV',
        'session_timeout_seconds' => '7200',
        'api_token_ttl_seconds'   => '86400',
        'iot_ingest_rate_limit'   => '120',
        'max_upload_size_kb'      => '5120',
        'allow_registration'      => '1',
    ];

    /** [template_key, locale, channel, subject, body] */
    public const TEMPLATES = [
        ['vaccination_due', 'en', 'inapp', 'Vaccination due', 'Vaccination for {{animal}} is due on {{date}}.'],
        ['low_stock', 'en', 'inapp', 'Low stock', '{{product}} is below the reorder level ({{available}} {{unit}} left).'],
        ['invoice_overdue', 'en', 'inapp', 'Invoice overdue', 'Invoice {{invoice}} for {{customer}} is overdue.'],
        ['iot_alert', 'en', 'inapp', 'Sensor alert', '{{device}} reported {{metric}} {{value}} {{unit}}.'],
    ];

    public function run(): void
    {
        $now = gmdate('Y-m-d H:i:s');

        foreach (self::SETTINGS as $key => $value) {
            if ($this->db->table('system_settings')->where('setting_key', $key)->countAllResults() === 0) {
                $this->db->table('system_settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $value,
                    'is_secret'     => 0,
                    'updated_at'    => $now,
                ]);
            }
        }

        foreach (self::TEMPLATES as [$key, $locale, $channel, $subject, $body]) {
            $exists = $this->db->table('notification_templates')
                ->where(['template_key' => $key, 'locale' => $locale, 'channel' => $channel])
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('notification_templates')->insert([
                    'template_key' => $key, 'locale' => $locale, 'channel' => $channel,
                    'subject' => $subject, 'body' => $body,
                ]);
            }
        }
    }
}
