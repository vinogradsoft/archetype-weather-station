<?php

declare(strict_types=1);

namespace App\Alerting\Command\AcknowledgeAlert;

final readonly class Command
{
    public function __construct(public string $alertId) {}
}
