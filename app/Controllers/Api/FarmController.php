<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use DomainException;
use InvalidArgumentException;
use Throwable;

class FarmController extends BaseApiController
{
    public function index()
    {
        $userId = $this->userId();

        if ($userId === null) {
            return $this->failure(lang('DFMS.unauthorized'), [], 401);
        }

        return $this->success(service('farmContextService')->farms($userId));
    }

    /**
     * Create a farm with its chart of accounts, periods and owner access.
     * The creator is always given access; no client farm id is trusted.
     */
    public function create()
    {
        $userId = $this->userId();

        if ($userId === null) {
            return $this->failure(lang('DFMS.unauthorized'), [], 401);
        }

        if (! service('permissionService')->can('farms.create', $userId)) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $input = $this->input();
        $data  = [];

        foreach (['farm_code', 'name', 'legal_name', 'phone', 'email', 'address', 'city', 'state',
            'country', 'postal_code', 'timezone', 'currency', 'locale', 'fiscal_start_month'] as $field) {
            if (array_key_exists($field, $input)) {
                $data[$field] = $input[$field];
            }
        }

        try {
            $farmId = service('farmSetupService')->create($userId, $data);
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API farm create failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        $farm = db_connect()->table('farms')->where('id', $farmId)->get()->getRowArray();

        return $this->success($farm, lang('DFMS.farm.created'), null, 201);
    }
}
