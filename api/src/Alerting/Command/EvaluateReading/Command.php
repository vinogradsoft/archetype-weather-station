<?php

declare(strict_types=1);

namespace App\Alerting\Command\EvaluateReading;

final readonly class Command
{
    public function __construct(
        public string $eventId,
        public string $stationId,
        public int $sequence,
        public \DateTimeImmutable $observedAt,
        public int $temperatureTenths,
    ) {}
}
