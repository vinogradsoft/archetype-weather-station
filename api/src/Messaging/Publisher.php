<?php

declare(strict_types=1);

namespace App\Messaging;

use App\Flusher;
use App\Messaging\Store\Messages;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class Publisher
{
    public function __construct(
        private Messages $messages,
        private Flusher $flusher,
        private MessageBusInterface $bus,
    ) {}

    public function publishNext(): bool
    {
        return $this->flusher->transactional(function (): bool {
            $message = $this->messages->nextPending();
            if ($message === null) {
                return false;
            }

            // AMQP publisher confirms are enabled in messenger.yaml.
            // A crash between dispatch and commit can produce a duplicate.
            $this->bus->dispatch($message->payload);
            $this->messages->published($message->id);

            return true;
        });
    }
}
