<?php

declare(strict_types=1);

namespace App\Alerting\Entity\FrostWatch;

interface FrostWatchRepository
{
    public function find(string $stationId): ?FrostWatch;

    public function insertWatch(FrostWatch $watch): void;

    public function updateWatch(FrostWatch $watch): void;
}
