<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;

/**
 * Raised when an IoT reading cannot be accepted. Carries the HTTP status and
 * field errors the ingestion endpoint should return to the device.
 */
class IotIngestionException extends DomainException
{
    /**
     * @param array<string, string> $errors
     */
    public function __construct(
        string $message,
        public readonly int $status = 422,
        public readonly array $errors = [],
    ) {
        parent::__construct($message);
    }
}
