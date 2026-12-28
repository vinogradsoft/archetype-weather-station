<?php

declare(strict_types=1);

namespace App\Observations\Query;

final readonly class StationView
{
    public function __construct(
        public string $id,
        public string $name,
        public float $latitude,
        public float $longitude,
        public string $status,
        public int $sequence,
        public ?string $observedAt,
        public ?float $temperature,
        public ?int $humidity,
        public ?int $pressure,
    ) {}
}
