<?php

declare(strict_types=1);

namespace App\Demo\Store;

final readonly class Sensor
{
    public function __construct(
        public string $stationId,
        public string $scenario,
        public int $step,
        public int $temperature,
        public int $raiseAt,
        public int $clearAt,
    ) {}
}
