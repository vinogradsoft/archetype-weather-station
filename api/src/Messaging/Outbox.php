<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Messaging\Store\{Message, Messages};
use App\Observations\Event\ReadingRecorded;

final readonly class Outbox
{
    public function __construct(private Messages $messages) {}

    public function append(ReadingRecorded $event): void
    {
        $this->messages->append(new Message($event->eventId, $event->stationId, $event));
    }
}
