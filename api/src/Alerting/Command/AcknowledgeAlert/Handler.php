<?php

declare(strict_types=1);

namespace App\Alerting\Command\AcknowledgeAlert;

use App\Alerting\Entity\Alert\AlertRepository;
use App\Flusher;
use App\NotFound;

final readonly class Handler
{
    public function __construct(private AlertRepository $alerts, private Flusher $flusher) {}

    public function handle(Command $command): void
    {
        $this->flusher->transactional(function () use ($command): void {
            $alert = $this->alerts->find($command->alertId)
                ?? throw new NotFound('Предупреждение не найдено.');
            $alert->acknowledge(new \DateTimeImmutable());
        });
    }
}
