<?php

declare(strict_types=1);

namespace App\Alerting\Entity\FrostWatch;

use App\AggregateRoot;
use App\Alerting\Event\FrostAlertRaised;
use App\Alerting\Event\FrostAlertResolved;
use App\EventsTrait;

final class FrostWatch implements AggregateRoot
{
    use EventsTrait;

    private int $lastSequence = 0;
    private ?string $activeAlertId = null;
    private int $version = 1;

    private function __construct(private StationId $stationId, private Thresholds $thresholds) {}

    public static function start(StationId $stationId, Thresholds $thresholds): self
    {
        return new self($stationId, $thresholds);
    }

    public function observe(string $id, int $sequence, \DateTimeImmutable $at, int $tenths): void
    {
        if ($sequence !== $this->lastSequence + 1) {
            // Skipping a cold sample could also hide the start of a still active alert.
            throw new \RuntimeException('Нарушен порядок замеров. Сначала нужен предыдущий замер.');
        }
        $this->lastSequence = $sequence;

        if ($this->activeAlertId === null && $tenths <= $this->thresholds->raiseAt) {
            $this->activeAlertId = $id;
            $this->recordEvent(new FrostAlertRaised($id, $this->stationId->value, $at, $tenths));
        } elseif ($this->activeAlertId !== null && $tenths >= $this->thresholds->clearAt) {
            $this->recordEvent(new FrostAlertResolved($this->activeAlertId, $at, $tenths));
            $this->activeAlertId = null;
        }
    }
}
