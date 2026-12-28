<?php

declare(strict_types=1);

namespace App\Alerting\Command\EvaluateReading;

use App\Alerting\Entity\Alert\{Alert, AlertRepository};
use App\Alerting\Entity\FrostWatch\FrostWatchRepository;
use App\Alerting\Event\{FrostAlertRaised, FrostAlertResolved};
use App\Flusher;

final readonly class Handler
{
    public function __construct(
        private FrostWatchRepository $watches,
        private AlertRepository $alerts,
        private Flusher $flusher,
    ) {}

    /** The listener owns the transaction so that the inbox and business changes commit together. */
    public function handle(Command $command): string
    {
        $watch = $this->watches->find($command->stationId)
            ?? throw new \RuntimeException('Нет настроенного наблюдения за станцией.');
        $watch->observe($command->eventId, $command->sequence, $command->observedAt, $command->temperatureTenths);

        foreach ($watch->releaseEvents() as $event) {
            if ($event instanceof FrostAlertRaised) {
                $this->flusher->add(Alert::raise($event));

                return 'FrostAlertRaised';
            }
            if ($event instanceof FrostAlertResolved) {
                $alert = $this->alerts->find($event->id)
                    ?? throw new \LogicException('Активное предупреждение не найдено.');
                $alert->resolve($event);

                return 'FrostAlertResolved';
            }
        }

        return 'Checked';
    }
}
