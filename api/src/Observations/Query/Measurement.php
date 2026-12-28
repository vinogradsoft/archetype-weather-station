<?php

declare(strict_types=1);

namespace App\Observations\Query;

final readonly class Measurement
{
    public function __construct(
        public string $id,
        public int $sequence,
        public string $observedAt,
        public float $temperature,
        public int $humidity,
        public int $pressure,
    ) {}
}
