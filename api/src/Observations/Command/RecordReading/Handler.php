<?php

declare(strict_types=1);

namespace App\Observations\Command\RecordReading;

use App\Flusher;
use App\Messaging\Outbox;
use App\NotFound;
use App\Observations\Entity\Reading\{ReadingRepository, Temperature};
use App\Observations\Entity\Station\StationRepository;

final readonly class Handler
{
    public function __construct(
        private StationRepository $stations,
        private ReadingRepository $readings,
        private Outbox $outbox,
        private Flusher $flusher,
    ) {}

    public function handle(Command $command): bool
    {
        return $this->flusher->transactional(function () use ($command): bool {
            $station = $this->stations->lock($command->stationId)
                ?? throw new NotFound('Станция не найдена.');
            $temperature = Temperature::fromCelsius($command->temperature);
            $previous = $this->readings->find($command->id);
            if ($previous !== null) {
                if ($previous->stationId->value !== $command->stationId
                    || $previous->temperature != $temperature
                    || $previous->humidity !== $command->humidity
                    || $previous->pressure !== $command->pressure
                    || ($command->observedAt !== null && $previous->observedAt != $command->observedAt)
                ) {
                    throw new \DomainException('Этот идентификатор уже использован для другого замера.');
                }

                return false;
            }

            $reading = $station->recordReading(
                $command->id,
                $command->observedAt ?? new \DateTimeImmutable(),
                $temperature,
                $command->humidity,
                $command->pressure,
            );
            $this->flusher->add($reading);
            foreach ($station->releaseEvents() as $event) {
                $this->outbox->append($event);
            }

            return true;
        });
    }
}
