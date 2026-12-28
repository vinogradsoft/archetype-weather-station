<?php

declare(strict_types=1);

namespace App\Alerting\Event;

final readonly class FrostAlertRaised
{
    public function __construct(
        public string $id,
        public string $stationId,
        public \DateTimeImmutable $at,
        public int $temperatureTenths,
    ) {}
}
