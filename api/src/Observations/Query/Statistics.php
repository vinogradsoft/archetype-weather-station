<?php

declare(strict_types=1);

namespace App\Observations\Query;

final readonly class Statistics
{
    public function __construct(
        public int $count,
        public ?float $minimum,
        public ?float $maximum,
        public ?float $average,
    ) {}
}
