<?php

declare(strict_types=1);

namespace App\Persistence;

use App\Alerting\Entity\FrostWatch\StationId;

final class WatchIdConverter
{
    public function from(string $value): StationId
    {
        return new StationId($value);
    }

    public function to(StationId $id): string
    {
        return $id->value;
    }
}
