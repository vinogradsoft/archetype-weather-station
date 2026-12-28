<?php

declare(strict_types=1);

namespace App\Persistence;

use App\Observations\Entity\Station\Status;

final class StatusConverter
{
    public function from(string $value): Status
    {
        return Status::from($value);
    }

    public function to(Status $status): string
    {
        return $status->value;
    }
}
