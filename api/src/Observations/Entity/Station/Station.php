<?php

declare(strict_types=1);

namespace App\Observations\Entity\Station;

use App\AggregateRoot;
use App\EventsTrait;
use App\Observations\Entity\Reading\Reading;
use App\Observations\Entity\Reading\Temperature;
use App\Observations\Event\ReadingRecorded;

final class Station implements AggregateRoot
{
    use EventsTrait;

    private Status $status = Status::Active;
    private int $sequence = 0;
    private ?\DateTimeImmutable $lastObservedAt = null;

    private function __construct(
        private Id $id,
        private string $name,
        private Coordinates $coordinates,
    ) {}

    public static function register(Id $id, string $name, Coordinates $coordinates): self
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 60) {
            throw new \DomainException('Укажите название станции до 60 символов.');
        }

        return new self($id, $name, $coordinates);
    }

    public function recordReading(
        string $id,
        \DateTimeImmutable $observedAt,
        Temperature $temperature,
        int $humidity,
        int $pressure,
    ): Reading {
        if ($this->status === Status::Suspended) {
            throw new \DomainException('Станция приостановлена и не может принимать показания.');
        }
        if ($this->lastObservedAt !== null && $observedAt <= $this->lastObservedAt) {
            throw new \DomainException('Время замера должно быть позже предыдущего.');
        }

        $reading = new Reading($id, $this->id, $this->sequence + 1, $observedAt, $temperature, $humidity, $pressure);
        $this->sequence = $reading->sequence;
        $this->lastObservedAt = $observedAt;

        $this->recordEvent(new ReadingRecorded(
            eventId: $reading->id,
            stationId: $this->id->value,
            sequence: $reading->sequence,
            observedAt: $observedAt->format('Y-m-d\TH:i:s.uP'),
            temperatureTenths: $temperature->tenths,
        ));

        return $reading;
    }

    public function suspend(): void
    {
        if ($this->status === Status::Suspended) {
            throw new \DomainException('Станция уже приостановлена.');
        }
        $this->status = Status::Suspended;
    }

    public function resume(): void
    {
        if ($this->status === Status::Active) {
            throw new \DomainException('Станция уже принимает показания.');
        }
        $this->status = Status::Active;
    }

    public function status(): Status
    {
        return $this->status;
    }

    public function id(): Id
    {
        return $this->id;
    }
}
