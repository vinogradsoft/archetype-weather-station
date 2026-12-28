<?php

declare(strict_types=1);

namespace App\Persistence;

use App\Observations\Entity\Reading\Temperature;

final class TemperatureConverter
{
    public function from(int|string $value): Temperature
    {
        return new Temperature((int) $value);
    }

    public function to(Temperature $temperature): int
    {
        return $temperature->tenths;
    }
}
