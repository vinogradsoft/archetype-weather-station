<?php

declare(strict_types=1);

namespace App\Observations\Event;

/** Public event contract shared with the alerting subscriber. */
final readonly class ReadingRecorded
{
    public function __construct(
        public string $eventId,
        public string $stationId,
        public int $sequence,
        public string $observedAt,
        public int $temperatureTenths,
    ) {}
}
