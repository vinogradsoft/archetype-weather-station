<?php

declare(strict_types=1);

namespace App\Demo;

use App\Alerting\Entity\FrostWatch\{FrostWatch, StationId, Thresholds};
use App\Demo\Store\Controls;
use App\Flusher;
use App\Observations\Command\{RecordReading, RegisterStation};

final readonly class Fixtures
{
    public function __construct(
        private RegisterStation\Handler $register,
        private RecordReading\Handler $record,
        private Flusher $flusher,
        private Controls $controls,
    ) {}

    public function load(\DateTimeImmutable $now): void
    {
        // Synthetic locations and thresholds. These are teaching values.
        $stations = [
            ['MSK-01', 'Яблоневый сад', 55.718, 37.438, 0, 20, 6],
            ['MSK-02', 'Виноградник', 55.711, 37.451, 10, 30, -9],
            ['MSK-03', 'Теплица', 55.724, 37.462, 50, 70, 86],
        ];
        foreach ($stations as [$id, $name, $latitude, $longitude, $raiseAt, $clearAt, $last]) {
            $this->register->handle(new RegisterStation\Command($id, $name, $latitude, $longitude));
            $this->flusher->transactional(function () use ($id, $raiseAt, $clearAt): void {
                $this->flusher->add(FrostWatch::start(new StationId($id), new Thresholds($raiseAt, $clearAt)));
                $this->controls->register($id);
            });
            for ($i = 0; $i <= 96; ++$i) {
                $minutesAgo = (96 - $i) * 15;
                $value = $this->temperature($i, $raiseAt, $last);
                $this->record->handle(new RecordReading\Command(
                    id: "seed-$id-$i",
                    stationId: $id,
                    temperature: $value / 10,
                    humidity: (int) round(82 - $value / 6 + 3 * sin($i / 7)),
                    pressure: (int) round(1013 + 5 * cos($i / 13)),
                    observedAt: $now->modify("-$minutesAgo minutes"),
                ));
            }
        }
    }

    private function temperature(int $sample, int $threshold, int $last): int
    {
        $curve = [0 => 35, 10 => 21, 21 => -12, 28 => -5, 44 => 52, 57 => 73, 74 => 47, 85 => 32, 96 => $last - $threshold];
        $previous = 0;
        foreach ($curve as $index => $level) {
            if ($sample === $index) {
                return $level + $threshold;
            }
            if ($sample < $index) {
                $progress = ($sample - $previous) / ($index - $previous);
                $base = $curve[$previous] + ($level - $curve[$previous]) * $progress;

                return $threshold + (int) round($base + 2 * sin($sample * 1.2));
            }
            $previous = $index;
        }
        throw new \OutOfBoundsException();
    }
}
