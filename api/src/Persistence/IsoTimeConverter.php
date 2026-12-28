<?php

declare(strict_types=1);

namespace App\Persistence;

/** Never pass driver-specific timestamp strings to a browser. */
final class IsoTimeConverter
{
    public function from(string $value): string
    {
        return (new \DateTimeImmutable($value))->format(DATE_RFC3339_EXTENDED);
    }
}
