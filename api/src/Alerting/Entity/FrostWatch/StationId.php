<?php

declare(strict_types=1);

namespace App\Alerting\Entity\FrostWatch;

final readonly class StationId implements \Stringable
{
    public function __construct(public string $value)
    {
        if ($value === '') {
            throw new \DomainException('Для наблюдения нужна станция.');
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
