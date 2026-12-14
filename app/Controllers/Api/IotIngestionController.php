<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Services\IotIngestionException;
use Throwable;

class IotIngestionController extends BaseApiController
{
    public function ingest()
    {
        $json  = $this->request->getJSON(true);
        $input = is_array($json) ? $json : (array) $this->request->getPost();

        try {
            $result = service('iotIngestionService')->ingest(
                $input,
                $this->request->getHeaderLine('X-Device-Code'),
                $this->request->getHeaderLine('X-Device-Secret'),
            );
        } catch (IotIngestionException $e) {
            return $this->failure($e->getMessage(), $e->errors, $e->status);
        } catch (Throwable $e) {
            log_message('error', 'IoT ingestion failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        $status  = $result['duplicate'] ? 200 : 201;
        $message = $result['duplicate'] ? lang('DFMS.iot.duplicate') : lang('DFMS.message.created');

        return $this->success($result, $message, null, $status);
    }
}
