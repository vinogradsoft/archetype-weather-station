<?php

declare(strict_types=1);

namespace App\Observations\Entity\Reading;

use App\Observations\Entity\Station\Id;

final readonly class Reading
{
    public function __construct(
        public string $id,
        public Id $stationId,
        public int $sequence,
        public \DateTimeImmutable $observedAt,
        public Temperature $temperature,
        public int $humidity,
        public int $pressure,
    ) {
        if (!preg_match('/^[a-zA-Z0-9_-]{8,64}$/D', $id)) {
            throw new \DomainException('Неверный идентификатор замера.');
        }
        if ($humidity < 0 || $humidity > 100) {
            throw new \DomainException('Влажность должна быть от 0 до 100 %.');
        }
        if ($pressure < 800 || $pressure > 1100) {
            throw new \DomainException('Давление должно быть от 800 до 1100 гПа.');
        }
    }
}
