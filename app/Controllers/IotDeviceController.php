<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

/**
 * IoT device registration and credential rotation. The plaintext secret is
 * shown once, immediately after creation or rotation, and only its hash is
 * stored. Metadata edits remain available through the generic register.
 */
class IotDeviceController extends BaseController
{
    private const BASE = 'iot/devices';

    private const TYPES = [
        'environment', 'milk_meter', 'collar', 'feed_scale',
        'water_meter', 'gate', 'camera', 'other',
    ];

    private const STATUSES = ['active', 'inactive', 'retired'];

    public function create(): string
    {
        $this->requirePermission('iot.manage');
        $this->requireFarm();

        return $this->render('iot/device_form', [
            'types'    => self::TYPES,
            'statuses' => self::STATUSES,
            'device'   => null,
            'basePath' => self::BASE,
        ], lang('DFMS.iot.register_device'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.devices'), 'url' => site_url(self::BASE)],
            ['label' => lang('DFMS.iot.register_device')],
        ]);
    }

    public function store(): RedirectResponse
    {
        $this->requirePermission('iot.manage');
        $farmId = $this->requireFarm();

        $code   = strtoupper(trim((string) $this->request->getPost('device_code')));
        $name   = trim((string) $this->request->getPost('name'));
        $type   = strtolower(trim((string) $this->request->getPost('device_type')));
        $status = strtolower(trim((string) $this->request->getPost('status')));
        $errors = [];

        if ($code === '') {
            $errors['device_code'] = lang('DFMS.iot.error.device_code');
        }

        if ($name === '') {
            $errors['name'] = lang('DFMS.iot.error.name');
        }

        if (! in_array($type, self::TYPES, true)) {
            $errors['device_type'] = lang('DFMS.iot.error.device_type');
        }

        if (! in_array($status, self::STATUSES, true)) {
            $errors['status'] = lang('DFMS.iot.error.status');
        }

        if ($code !== '' && $this->exists($farmId, $code)) {
            $errors['device_code'] = lang('DFMS.iot.error.device_exists');
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', array_values($errors));
        }

        $secret = bin2hex(random_bytes(24));
        $now    = gmdate('Y-m-d H:i:s');

        try {
            db_connect()->table('iot_devices')->insert([
                'farm_id'     => $farmId,
                'device_code' => $code,
                'device_type' => $type,
                'name'        => $name,
                'secret_hash' => password_hash($secret, PASSWORD_DEFAULT),
                'status'      => $status,
                'last_seen_at'=> null,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'IoT device create failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        $id = (int) db_connect()->insertID();

        service('auditService')->log('create', 'iot_devices', $id, null, [
            'device_code' => $code,
            'device_type' => $type,
            'status'      => $status,
        ], $farmId, (int) $this->auth()->id());

        dfms_flash(lang('DFMS.iot.device_created'), 'success');

        return redirect()->to(site_url(self::BASE . '/' . $id))->with('iot_device_secret', [
            'device_code' => $code,
            'secret'      => $secret,
        ]);
    }

    public function show(int $id): string
    {
        $this->requirePermission('iot.view');
        $farmId = $this->requireFarm();

        $device = db_connect()->table('iot_devices')
            ->where('farm_id', $farmId)
            ->where('id', $id)
            ->get()->getRowArray();

        if ($device === null) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.iot.error.not_found'));
        }

        $readings = db_connect()->table('iot_readings')
            ->where('farm_id', $farmId)
            ->where('device_id', $id)
            ->orderBy('recorded_at', 'DESC')
            ->limit(10)
            ->get()->getResultArray();

        $alerts = db_connect()->table('iot_alerts')
            ->where('farm_id', $farmId)
            ->where('device_id', $id)
            ->orderBy('triggered_at', 'DESC')
            ->limit(10)
            ->get()->getResultArray();

        $readingCount = db_connect()->table('iot_readings')
            ->where('farm_id', $farmId)
            ->where('device_id', $id)
            ->countAllResults();

        $openAlerts = db_connect()->table('iot_alerts')
            ->where('farm_id', $farmId)
            ->where('device_id', $id)
            ->where('resolved_at', null)
            ->countAllResults();

        return $this->render('iot/device_show', [
            'device'       => $device,
            'readings'     => $readings,
            'alerts'       => $alerts,
            'readingCount' => $readingCount,
            'openAlerts'   => $openAlerts,
            'newSecret'    => session()->getFlashdata('iot_device_secret'),
            'basePath'     => self::BASE,
        ], (string) $device['name'], [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.devices'), 'url' => site_url(self::BASE)],
            ['label' => (string) $device['device_code']],
        ]);
    }

    public function rotate(int $id): RedirectResponse
    {
        $this->requirePermission('iot.manage');
        $farmId = $this->requireFarm();

        $device = db_connect()->table('iot_devices')
            ->where('farm_id', $farmId)
            ->where('id', $id)
            ->get()->getRowArray();

        if ($device === null) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.iot.error.not_found'));
        }

        $secret = bin2hex(random_bytes(24));

        db_connect()->table('iot_devices')->where('id', $id)->update([
            'secret_hash' => password_hash($secret, PASSWORD_DEFAULT),
            'updated_at'  => gmdate('Y-m-d H:i:s'),
        ]);

        service('auditService')->log('rotate-secret', 'iot_devices', $id, null, [
            'device_code' => (string) $device['device_code'],
        ], $farmId, (int) $this->auth()->id());

        dfms_flash(lang('DFMS.iot.secret_rotated'), 'success');

        return redirect()->to(site_url(self::BASE . '/' . $id))->with('iot_device_secret', [
            'device_code' => (string) $device['device_code'],
            'secret'      => $secret,
        ]);
    }

    private function exists(int $farmId, string $code, ?int $ignoreId = null): bool
    {
        $builder = db_connect()->table('iot_devices')
            ->where('farm_id', $farmId)
            ->where('device_code', $code);

        if ($ignoreId !== null) {
            $builder->where('id !=', $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }
}
