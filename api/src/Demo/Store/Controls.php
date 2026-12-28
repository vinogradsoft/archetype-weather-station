<?php

declare(strict_types=1);

namespace App\Demo\Store;

interface Controls
{
    public function paused(): int;

    public function pause(bool $paused): void;

    public function register(string $stationId): void;

    public function scenario(string $stationId): ?string;

    public function switchScenario(string $stationId, string $scenario): int;

    public function due(): ?Sensor;

    public function advance(string $stationId, string $scenario, int $step): void;

    /** @return list<Trace> */
    public function deliveries(string $stationId): array;
}
