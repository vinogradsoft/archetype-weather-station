<?php

declare(strict_types=1);

namespace App\Observations\Command\ChangeStationStatus;

final readonly class Command
{
    public function __construct(public string $stationId, public bool $active) {}
}
