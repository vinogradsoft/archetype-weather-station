<?php

declare(strict_types=1);

namespace App\Alerting\Query;

final readonly class WatchView
{
    public function __construct(
        public float $raiseAt,
        public float $clearAt,
        public int $lastSequence,
        public ?string $activeAlertId,
    ) {}
}
