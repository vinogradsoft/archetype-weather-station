<?php

declare(strict_types=1);

namespace App\Observations\Entity\Station;

interface StationRepository
{
    public function find(string $id): ?Station;

    public function lock(string $id): ?Station;

    public function storedStatus(string $id): ?string;

    public function insertStation(Station $station): void;

    public function updateStation(Station $station): void;
}
