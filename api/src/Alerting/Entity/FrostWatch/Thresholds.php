<?php

declare(strict_types=1);

namespace App\Alerting\Entity\FrostWatch;

/** Temperatures in tenths of a degree Celsius. */
final readonly class Thresholds
{
    public function __construct(public int $raiseAt, public int $clearAt)
    {
        if ($raiseAt < -600 || $clearAt > 600 || $raiseAt >= $clearAt) {
            throw new \DomainException('Порог снятия должен быть выше порога предупреждения.');
        }
    }
}
