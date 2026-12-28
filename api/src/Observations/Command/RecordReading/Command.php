<?php

declare(strict_types=1);

namespace App\Observations\Command\RecordReading;

final readonly class Command
{
    public function __construct(
        public string $id,
        public string $stationId,
        public float $temperature,
        public int $humidity,
        public int $pressure,
        public ?\DateTimeImmutable $observedAt = null,
    ) {}
}
