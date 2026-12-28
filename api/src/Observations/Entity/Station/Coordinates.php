<?php

declare(strict_types=1);

namespace App\Observations\Entity\Station;

final readonly class Coordinates
{
    public function __construct(public float $latitude, public float $longitude)
    {
        if (!is_finite($latitude) || !is_finite($longitude) || abs($latitude) > 90 || abs($longitude) > 180) {
            throw new \DomainException('Некорректные координаты станции.');
        }
    }
}
