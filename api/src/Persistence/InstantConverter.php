<?php

declare(strict_types=1);

namespace App\Persistence;

final class InstantConverter
{
    public function from(?string $value): ?\DateTimeImmutable
    {
        return $value === null ? null : new \DateTimeImmutable($value);
    }

    public function to(?\DateTimeImmutable $value): ?string
    {
        return $value?->format('Y-m-d\TH:i:s.uP');
    }
}
