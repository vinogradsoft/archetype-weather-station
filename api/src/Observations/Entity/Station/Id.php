<?php

declare(strict_types=1);

namespace App\Observations\Entity\Station;

final readonly class Id implements \Stringable
{
    public function __construct(public string $value)
    {
        if (!preg_match('/^[A-Z]{3}-[0-9]{2}$/D', $value)) {
            throw new \DomainException('Нужен код станции вида MSK-01.');
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
