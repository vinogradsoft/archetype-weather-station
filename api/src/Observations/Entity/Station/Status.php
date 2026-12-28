<?php

declare(strict_types=1);

namespace App\Observations\Entity\Station;

enum Status: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
