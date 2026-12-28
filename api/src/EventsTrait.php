<?php

declare(strict_types=1);

namespace App;

trait EventsTrait
{
    /** @var list<object> */
    private array $events = [];

    private function recordEvent(object $event): void
    {
        $this->events[] = $event;
    }

    public function releaseEvents(): array
    {
        $events = $this->events;
        $this->events = [];

        return $events;
    }
}
