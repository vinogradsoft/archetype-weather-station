<?php

declare(strict_types=1);

namespace App\Demo;

use App\Demo\Store\Controls;
use App\Observations\Command\RecordReading;
use Archetype\Database\ClientRegistry;

final readonly class Simulator
{
    public function __construct(
        private Controls $controls,
        private RecordReading\Handler $record,
        private ClientRegistry $clients,
    ) {}

    public function tick(): bool
    {
        return $this->clients->withTransaction(['default'], function (): bool {
            $sensor = $this->controls->due();
            if ($sensor === null) {
                return false;
            }

            $scenario = Scenario::from($sensor->scenario);
            $temperature = max(-600, min(600, $scenario->nextTemperature($sensor)));
            $this->record->handle(new RecordReading\Command(
                id: bin2hex(random_bytes(16)),
                stationId: $sensor->stationId,
                temperature: $temperature / 10,
                humidity: max(30, min(100, 80 - (int) round($temperature / 5) + random_int(-2, 2))),
                pressure: random_int(1007, 1013),
            ));
            $next = $scenario->afterStep($sensor->step);
            $this->controls->advance($sensor->stationId, $next->value, $next === $scenario ? $sensor->step + 1 : 0);

            return true;
        });
    }
}
