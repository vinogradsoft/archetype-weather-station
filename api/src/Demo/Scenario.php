<?php

declare(strict_types=1);

namespace App\Demo;

use App\Demo\Store\Sensor;

enum Scenario: string
{
    case Manual = 'manual';
    case Frost = 'frost';
    case Warming = 'warming';
    case Live = 'live';

    /** One tick every five seconds. Temperatures are expressed in tenths. */
    public function nextTemperature(Sensor $sensor): int
    {
        return match ($this) {
            self::Frost => $sensor->raiseAt + [15, 6, -5, -16, 4][$sensor->step],
            self::Warming => max($sensor->temperature + 6, $sensor->clearAt + [-18, -10, -4, 0, 12][$sensor->step]),
            self::Live => $sensor->temperature + random_int(-6, 6),
            self::Manual => throw new \LogicException('Ручной режим ожидает замера оператора.'),
        };
    }

    public function afterStep(int $step): self
    {
        return $this !== self::Live && $step >= 4 ? self::Manual : $this;
    }
}
