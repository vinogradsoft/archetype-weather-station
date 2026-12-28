<?php

declare(strict_types=1);

namespace App\Alerting\Entity\Alert;

use App\Alerting\Event\FrostAlertRaised;
use App\Alerting\Event\FrostAlertResolved;

final class Alert
{
    private ?\DateTimeImmutable $acknowledgedAt = null;
    private ?\DateTimeImmutable $resolvedAt = null;
    private ?int $resolvedTemperature = null;
    private int $version = 1;

    private function __construct(
        private string $id,
        private string $stationId,
        private \DateTimeImmutable $raisedAt,
        private int $raisedTemperature,
    ) {}

    public static function raise(FrostAlertRaised $event): self
    {
        return new self($event->id, $event->stationId, $event->at, $event->temperatureTenths);
    }

    public function acknowledge(\DateTimeImmutable $now): void
    {
        if ($this->resolvedAt !== null) {
            throw new \DomainException('Предупреждение уже снято.');
        }
        if ($this->acknowledgedAt !== null) {
            throw new \DomainException('Получение уже подтверждено.');
        }
        $this->acknowledgedAt = $now;
    }

    public function resolve(FrostAlertResolved $event): void
    {
        if ($event->id !== $this->id || $this->resolvedAt !== null || $event->at < $this->raisedAt) {
            throw new \DomainException('Невозможно снять это предупреждение.');
        }
        $this->resolvedAt = $event->at;
        $this->resolvedTemperature = $event->temperatureTenths;
    }
}
