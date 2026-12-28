<?php

declare(strict_types=1);

namespace App\Alerting\Listener;

use App\Alerting\Command\EvaluateReading\{Command, Handler};
use App\Flusher;
use App\Messaging\Store\Messages;
use App\Observations\Event\ReadingRecorded;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(fromTransport: 'observations')]
final readonly class EvaluateOnReadingRecorded
{
    public function __construct(
        private Messages $messages,
        private Handler $handler,
        private Flusher $flusher,
    ) {}

    public function __invoke(ReadingRecorded $event): void
    {
        $this->flusher->transactional(function () use ($event): void {
            if ($this->messages->claim($event->eventId) === 0) {
                $this->messages->duplicate($event->eventId);

                return;
            }

            $result = $this->handler->handle(new Command(
                $event->eventId,
                $event->stationId,
                $event->sequence,
                new \DateTimeImmutable($event->observedAt),
                $event->temperatureTenths,
            ));
            $this->messages->processed($event->eventId, $result);
        });
    }
}
