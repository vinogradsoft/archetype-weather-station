<?php

declare(strict_types=1);

namespace App\Observations\Command\ChangeStationStatus;

use App\Flusher;
use App\NotFound;
use App\Observations\Entity\Station\StationRepository;

final readonly class Handler
{
    public function __construct(private StationRepository $stations, private Flusher $flusher) {}

    public function handle(Command $command): void
    {
        $this->flusher->transactional(function () use ($command): void {
            $station = $this->stations->lock($command->stationId)
                ?? throw new NotFound('Станция не найдена.');
            if ($command->active) {
                $station->resume();
            } else {
                $station->suspend();
            }
        });
    }
}
