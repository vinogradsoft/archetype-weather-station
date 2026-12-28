<?php

declare(strict_types=1);

namespace App\Observations\Command\RegisterStation;

use App\Flusher;
use App\Observations\Entity\Station\{Coordinates, Id, Station, StationRepository};

final readonly class Handler
{
    public function __construct(private StationRepository $stations, private Flusher $flusher) {}

    public function handle(Command $command): void
    {
        $this->flusher->transactional(function () use ($command): void {
            if ($this->stations->find($command->id) !== null) {
                throw new \DomainException('Станция с этим кодом уже зарегистрирована.');
            }

            $this->flusher->add(Station::register(
                new Id($command->id),
                $command->name,
                new Coordinates($command->latitude, $command->longitude),
            ));
        });
    }
}
