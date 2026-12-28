<?php

declare(strict_types=1);

namespace Tests\Domain;

use App\Observations\Entity\Reading\Temperature;
use App\Observations\Entity\Station\{Coordinates, Id, Station};
use App\Observations\Event\ReadingRecorded;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StationTest extends TestCase
{
    private Station $station;
    private \DateTimeImmutable $time;

    protected function setUp(): void
    {
        $this->station = Station::register(new Id('MSK-01'), 'Сад', new Coordinates(55.7, 37.4));
        $this->time = new \DateTimeImmutable('2026-03-01T06:30:00+03:00');
    }

    public function testRecordingHasASequenceAndReleasesOnlyNewFacts(): void
    {
        $reading = $this->station->recordReading('sample-01', $this->time, Temperature::fromCelsius(-1.7), 82, 1011);

        self::assertSame(1, $reading->sequence);
        self::assertEquals([
            new ReadingRecorded('sample-01', 'MSK-01', 1, '2026-03-01T06:30:00.000000+03:00', -17),
        ], $this->station->releaseEvents());
        self::assertSame([], $this->station->releaseEvents());

        $next = $this->station->recordReading('sample-02', $this->time->modify('+1 minute'), new Temperature(2), 81, 1015);
        self::assertSame(2, $next->sequence);
    }

    public function testSuspendedStationDoesNotIssueAnEventOrTakeASequenceNumber(): void
    {
        $this->station->suspend();
        try {
            $this->station->recordReading('sample-01', $this->time, new Temperature(12), 0, 1000);
            self::fail('A suspended station accepted a reading');
        } catch (\DomainException) {
            self::assertSame([], $this->station->releaseEvents());
        }

        $this->station->resume();
        self::assertSame(1, $this->station->recordReading('sample-01', $this->time, new Temperature(12), 0, 1000)->sequence);
    }

    public function testEarlierSamplesCannotRewriteTheLatestObservation(): void
    {
        $this->station->recordReading('sample-01', $this->time, new Temperature(0), 49, 998);
        $this->expectException(\DomainException::class);
        $this->station->recordReading('sample-02', $this->time->modify('-1 second'), new Temperature(-30), 49, 998);
    }

    public static function invalidSamples(): iterable
    {
        yield 'too cold' => [-61, 60, 1010];
        yield 'too warm' => [60.1, 60, 1010];
        yield 'precision' => [-3.55, 60, 1010];
        yield 'not finite' => [NAN, 60, 1010];
        yield 'invalid humidity' => [12.3, 101, 1000];
        yield 'invalid pressure' => [12.3, 62, 200];
    }

    #[DataProvider('invalidSamples')]
    public function testInvalidMeasurementsLeaveTheStationUnchanged(float $celsius, int $humidity, int $pressure): void
    {
        try {
            $this->station->recordReading('sample-01', $this->time, Temperature::fromCelsius($celsius), $humidity, $pressure);
            self::fail('Invalid reading accepted');
        } catch (\DomainException) {
            self::assertSame([], $this->station->releaseEvents());
        }
        self::assertSame(1, $this->station->recordReading('sample-01', $this->time, new Temperature(0), 100, 1100)->sequence);
    }
}
