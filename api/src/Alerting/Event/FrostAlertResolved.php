<?php

declare(strict_types=1);

namespace App\Alerting\Event;

final readonly class FrostAlertResolved
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $at,
        public int $temperatureTenths,
    ) {}
}
