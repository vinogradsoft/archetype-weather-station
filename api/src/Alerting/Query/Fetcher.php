<?php

declare(strict_types=1);

namespace App\Alerting\Query;

interface Fetcher
{
    public function watch(string $stationId): ?WatchView;

    public function latestAlert(string $stationId): ?AlertView;

    /** @return list<AlertView> */
    public function alerts(string $stationId, int $limit, int $offset): array;

    public function total(string $stationId): int;
}
