<?php

declare(strict_types=1);

namespace App\Demo;

use App\Demo\Store\Controls;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\{SetupableTransportInterface, TransportInterface};

/** A demo switch stops fetching messages. The HTTP service never controls Docker. */
final readonly class PausableTransport implements TransportInterface, SetupableTransportInterface
{
    public function __construct(private TransportInterface $inner, private Controls $controls) {}

    public function get(): iterable
    {
        return $this->controls->paused() ? [] : $this->inner->get();
    }

    public function setup(): void
    {
        if ($this->inner instanceof SetupableTransportInterface) {
            $this->inner->setup();
        }
    }

    public function send(Envelope $envelope): Envelope
    {
        return $this->inner->send($envelope);
    }

    public function ack(Envelope $envelope): void
    {
        $this->inner->ack($envelope);
    }

    public function reject(Envelope $envelope): void
    {
        $this->inner->reject($envelope);
    }
}
