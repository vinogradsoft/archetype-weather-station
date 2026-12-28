<?php

declare(strict_types=1);

namespace App\Messaging\Store;

use App\Observations\Event\ReadingRecorded;

final readonly class Message
{
    public function __construct(
        public string $id,
        public string $stationId,
        public ReadingRecorded $payload,
    ) {
        if ($id !== $payload->eventId || $stationId !== $payload->stationId) {
            throw new \UnexpectedValueException('Идентификаторы записи Outbox и события не совпадают.');
        }
    }
}
