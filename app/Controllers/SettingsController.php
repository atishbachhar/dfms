<?php

declare(strict_types=1);

namespace App\Controllers;

use Throwable;

class SettingsController extends BaseController
{
    public function index(): string
    {
        $this->requirePermission('settings.view');

        $farmId = (int) ($this->farmId() ?? 0);
        $row    = $farmId > 0
            ? db_connect()->table('farm_settings')->where('farm_id', $farmId)->get()->getRowArray()
            : null;

        $settings = [];
        if ($row !== null) {
            $decoded = json_decode((string) $row['settings_json'], true);
            $settings = is_array($decoded) ? $decoded : [];
        }

        return $this->render('settings/index', [
            'settings' => $settings,
            'farm'     => $this->farms()->farm(),
        ], lang('DFMS.nav.settings'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.settings')],
        ]);
    }

    public function update(): mixed
    {
        $this->requirePermission('settings.manage');

        $farmId = (int) ($this->farmId() ?? 0);

        if ($farmId <= 0) {
            return redirect()->back()->with('error', lang('DFMS.forbidden'));
        }

        $rules = [
            'farm_name'      => 'required|max_length[180]',
            'timezone'       => 'required|max_length[60]|in_list[' . implode(',', \DateTimeZone::listIdentifiers()) . ']',
            'currency'       => 'required|in_list[' . implode(',', \Config\Regional::currencyCodes()) . ']',
            'locale'         => 'required|in_list[' . implode(',', \Config\Regional::languageCodes()) . ']',
            'date_format'    => 'required|max_length[20]',
            'per_page'       => 'required|integer|greater_than[4]|less_than[201]',
            'expiry_warning' => 'permit_empty|integer|greater_than_equal_to[0]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $now = gmdate('Y-m-d H:i:s');

        db_connect()->table('farms')->where('id', $farmId)->update([
            'name'       => trim((string) $this->request->getPost('farm_name')),
            'timezone'   => (string) $this->request->getPost('timezone'),
            'currency'   => strtoupper((string) $this->request->getPost('currency')),
            'locale'     => (string) $this->request->getPost('locale'),
            'updated_at' => $now,
        ]);

        $existing = db_connect()->table('farm_settings')->where('farm_id', $farmId)->get()->getRowArray();
        $settings = [];
        if ($existing !== null) {
            $decoded = json_decode((string) $existing['settings_json'], true);
            $settings = is_array($decoded) ? $decoded : [];
        }

        $settings['inventory']['expiry_warning'] = (int) ($this->request->getPost('expiry_warning') ?? 30);
        $settings['ui']['date_format'] = (string) $this->request->getPost('date_format');
        $settings['ui']['per_page'] = (int) $this->request->getPost('per_page');
        $settings['notifications']['low_stock_alerts'] = (bool) $this->request->getPost('low_stock_alerts');
        $settings['notifications']['daily_digest'] = (bool) $this->request->getPost('daily_digest');

        // Milk acceptance rules: blank switches a check off; otherwise 0..1000.
        $milkInput = (array) ($this->request->getPost('milk') ?? []);
        foreach (array_keys(\App\Services\MilkCollectionService::DEFAULT_RULES) as $key) {
            $raw = trim((string) ($milkInput[$key] ?? ''));

            if ($raw !== '' && (! is_numeric($raw) || (float) $raw < 0 || (float) $raw > 1000)) {
                return redirect()->back()->withInput()->with('errors', [lang('DFMS.settings.' . $key) . ': ' . lang('DFMS.message.action_failed')]);
            }

            $settings['milk'][$key] = $raw === '' ? null : (float) $raw;
        }
        $settings['milk']['limit_sales_to_accepted'] = (bool) $this->request->getPost('limit_sales_to_accepted');

        try {
            if ($existing === null) {
                db_connect()->table('farm_settings')->insert([
                    'farm_id'       => $farmId,
                    'settings_json' => json_encode($settings, JSON_THROW_ON_ERROR),
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            } else {
                db_connect()->table('farm_settings')->where('farm_id', $farmId)->update([
                    'settings_json' => json_encode($settings, JSON_THROW_ON_ERROR),
                    'updated_at'    => $now,
                ]);
            }
        } catch (Throwable $e) {
            log_message('error', 'Settings update failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->with('error', lang('DFMS.message.action_failed'));
        }

        $this->farms()->clearCache();
        $this->audit()->log('update', 'farm_settings', $farmId, null, $settings);

        // Installation-wide switch: only a super admin may open/close self-registration.
        if (service('permissionService')->isSuperAdmin() && $this->request->getPost('allow_registration') !== null) {
            $allow = $this->request->getPost('allow_registration') === '1' ? '1' : '0';

            if (! $this->saveSystemSetting('allow_registration', $allow)) {
                return redirect()->back()->with('error', lang('DFMS.message.action_failed'));
            }
        }

        return redirect()->to(site_url('settings'))->with('success', lang('DFMS.message.updated'));
    }

    /**
     * Upsert one system_settings row; audit only when the value actually changes.
     */
    private function saveSystemSetting(string $key, string $value): bool
    {
        $table = db_connect()->table('system_settings');
        $now   = gmdate('Y-m-d H:i:s');

        try {
            $row = $table->where('setting_key', $key)->get()->getRowArray();

            if ($row === null) {
                db_connect()->table('system_settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $value,
                    'is_secret'     => 0,
                    'updated_at'    => $now,
                ]);
                $id = (int) db_connect()->insertID();
            } elseif ((string) $row['setting_value'] !== $value) {
                db_connect()->table('system_settings')->where('id', $row['id'])->update([
                    'setting_value' => $value,
                    'updated_at'    => $now,
                ]);
            } else {
                return true;
            }
        } catch (Throwable $e) {
            log_message('error', 'System setting update failed: {message}', ['message' => $e->getMessage()]);

            return false;
        }

        dfms_system_setting($key, null, true);
        $this->audit()->log('update', 'system_settings', (int) ($row['id'] ?? $id ?? 0), $row === null ? null : [$key => $row['setting_value']], [$key => $value]);

        return true;
    }
}
