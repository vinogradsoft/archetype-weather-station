<?php

declare(strict_types=1);

namespace App\Observations\Command\RegisterStation;

final readonly class Command
{
    public function __construct(
        public string $id,
        public string $name,
        public float $latitude,
        public float $longitude,
    ) {}
}
