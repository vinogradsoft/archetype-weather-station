<?php

declare(strict_types=1);

namespace Tests\Domain;

use App\Alerting\Entity\Alert\Alert;
use App\Alerting\Entity\FrostWatch\{FrostWatch, StationId, Thresholds};
use App\Alerting\Event\{FrostAlertRaised, FrostAlertResolved};
use PHPUnit\Framework\TestCase;

final class FrostWatchTest extends TestCase
{
    public function testHysteresisWithExactBoundaries(): void
    {
        $watch = FrostWatch::start(new StationId('MSK-01'), new Thresholds(0, 20));
        $now = new \DateTimeImmutable('2026-05-01 06:00 UTC');
        $events = [];
        foreach ([10, 0, -10, 10, 19, 20, 10, -1] as $index => $tenths) {
            $watch->observe("id-$index", $index + 1, $now->modify("+$index minutes"), $tenths);
            array_push($events, ...$watch->releaseEvents());
        }
        self::assertEquals([
            new FrostAlertRaised('id-1', 'MSK-01', $now->modify('+1 minute'), 0),
            new FrostAlertResolved('id-1', $now->modify('+5 minutes'), 20),
            new FrostAlertRaised('id-7', 'MSK-01', $now->modify('+7 minutes'), -1),
        ], $events);
    }

    public function testAcknowledgmentDoesNotResolveAnAlert(): void
    {
        $now = new \DateTimeImmutable();
        $alert = Alert::raise(new FrostAlertRaised('first', 'MSK-01', $now, -10));
        $alert->acknowledge($now);
        $alert->resolve(new FrostAlertResolved('first', $now->modify('+1 hour'), 20));

        $this->expectException(\DomainException::class);
        $alert->acknowledge($now->modify('+2 hours'));
    }

    public function testAnAlreadyAcknowledgedAlertCannotBeAcknowledgedAgain(): void
    {
        $now = new \DateTimeImmutable();
        $alert = Alert::raise(new FrostAlertRaised('first', 'MSK-01', $now, -10));
        $alert->acknowledge($now);

        $this->expectException(\DomainException::class);
        $alert->acknowledge($now);
    }

    public function testThresholdsMustNotOverlap(): void
    {
        $this->expectException(\DomainException::class);
        new Thresholds(15, 15);
    }

    public function testGapsAreRetriedInsteadOfHidingAnUnseenFrost(): void
    {
        $watch = FrostWatch::start(new StationId('MSK-01'), new Thresholds(0, 20));
        $this->expectException(\RuntimeException::class);
        $watch->observe('id-2', 2, new \DateTimeImmutable(), 10);
    }
}
