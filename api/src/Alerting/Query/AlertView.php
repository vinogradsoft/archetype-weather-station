<?php

declare(strict_types=1);

namespace App\Alerting\Query;

final readonly class AlertView
{
    public function __construct(
        public string $id,
        public string $stationId,
        public string $raisedAt,
        public float $raisedTemperature,
        public ?string $acknowledgedAt,
        public ?string $resolvedAt,
        public ?float $resolvedTemperature,
    ) {}
}
