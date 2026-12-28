<?php

declare(strict_types=1);

namespace App\Observations\Query;

interface Fetcher
{
    /** @return list<StationView> */
    public function stations(): array;

    /** @return list<Measurement> */
    public function series(string $stationId): array;

    /** @return list<Measurement> */
    public function history(string $stationId, ?string $since, ?string $until, int $limit, int $offset): array;

    public function statistics(string $stationId, ?string $since, ?string $until): Statistics;
}
