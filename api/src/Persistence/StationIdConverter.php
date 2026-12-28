<?php

declare(strict_types=1);

namespace App\Persistence;

use App\Observations\Entity\Station\Id;

final class StationIdConverter
{
    public function from(string $value): Id
    {
        return new Id($value);
    }

    public function to(Id $id): string
    {
        return $id->value;
    }
}
