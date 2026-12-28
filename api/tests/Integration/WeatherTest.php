<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Alerting\Command\AcknowledgeAlert;
use App\Alerting\Entity\FrostWatch\{FrostWatch, StationId, Thresholds};
use App\Flusher;
use App\Kernel;
use App\Observations\Command\{RecordReading, RegisterStation};
use App\Observations\Event\ReadingRecorded;
use Archetype\Mapper\OptimisticLockException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class WeatherTest extends TestCase
{
    private Kernel $kernel;
    private \PDO $db;
    private string $schema;
    private Flusher $flusher;

    protected function setUp(): void
    {
        $this->kernel = new Kernel('test', false);
        $this->kernel->boot();
        $this->db = $this->service('db');
        $this->schema = 'weather_test_' . bin2hex(random_bytes(8));
        $this->db->exec("CREATE SCHEMA {$this->schema}");
        $this->db->exec("SET search_path TO {$this->schema}");
        foreach (glob(dirname(__DIR__, 2) . '/migrations/*.sql') as $file) {
            $this->db->exec(file_get_contents($file));
        }

        $this->flusher = $this->service('flusher');
        $this->service('register')->handle(new RegisterStation\Command('TST-01', 'Сад', 55.717, 37.445));
        $this->flusher->transactional(fn() => $this->flusher->add(
            FrostWatch::start(new StationId('TST-01'), new Thresholds(0, 20)),
        ));
        $this->service('controls')->register('TST-01');
    }

    protected function tearDown(): void
    {
        if (isset($this->db, $this->schema)) {
            $this->db->exec("DROP SCHEMA IF EXISTS {$this->schema} CASCADE");
        }
        $this->kernel->shutdown();
    }

    public function testGeneratedRepositorySharesTheIdentityMapAndFlushesChanges(): void
    {
        $stations = $this->service('stations');
        $saved = $this->flusher->transactional(function () use ($stations) {
            $station = $stations->find('TST-01');
            self::assertSame($station, $stations->lock('TST-01'));
            self::assertSame('TST-01', $station->id()->value);
            self::assertSame(55.717, $this->scalar('SELECT latitude FROM stations'));
            $station->suspend();
            self::assertSame('active', $this->scalar('SELECT status FROM stations'));

            return $station;
        });

        self::assertSame('suspended', $this->scalar('SELECT status FROM stations'));
        self::assertNotSame($saved, $stations->find('TST-01'));
    }

    public function testTheOutboxRollsBackIfFlushCannotWriteTheMeasurement(): void
    {
        $this->db->exec('ALTER TABLE readings ADD CONSTRAINT fake_failure CHECK (temperature_tenths > 0)');
        try {
            $this->record('event-01', -1);
            self::fail('Expected the database constraint to fail');
        } catch (\PDOException $e) {
            self::assertSame('23514', $e->getCode());
        }

        self::assertSame(0, $this->scalar('SELECT count(*) FROM outbox'));
        self::assertSame(0, $this->scalar('SELECT last_sequence FROM stations'));
        self::assertTrue($this->record('event-02', 1));
        self::assertSame(1, $this->scalar('SELECT sequence FROM readings'));
    }

    public function testSameCommandAndSameEventCanBothBeRetried(): void
    {
        self::assertTrue($this->record('event-01', -1.1));
        self::assertFalse($this->record('event-01', -1.1));
        self::assertSame(1, $this->scalar('SELECT count(*) FROM outbox'));
        self::assertSame(-11, $this->service('readings')->find('event-01')->temperature->tenths);
        self::assertSame(0, $this->scalar('SELECT count(*) FROM alerts'));

        $event = $this->deliver();
        $this->service('listener')($event);
        self::assertSame(1, $this->scalar('SELECT count(*) FROM alerts'));
        self::assertSame(1, $this->scalar('SELECT duplicates FROM inbox'));
        self::assertSame(1, $this->scalar('SELECT last_sequence FROM frost_watches'));

        $this->expectException(\DomainException::class);
        $this->record('event-01', 2);
    }

    public function testDeveloperPanelShowsTheEventThatThePublisherReadsFromOutbox(): void
    {
        $this->record('event-01', -1.7, '2026-05-01T08:00:00+03:00');
        $event = new ReadingRecorded('event-01', 'TST-01', 1, '2026-05-01T08:00:00.000000+03:00', -17);

        $message = $this->service('messages')->nextPending();
        self::assertEquals($event, $message->payload);
        self::assertSame('object', $this->scalar('SELECT jsonb_typeof(payload) FROM outbox'));
        self::assertSame('number', $this->scalar("SELECT jsonb_typeof(payload->'temperatureTenths') FROM outbox"));

        $trace = $this->service('controls')->deliveries('TST-01')[0];
        self::assertEquals($event, $trace->payload);
        self::assertSame(-1.7, $trace->temperature);
        self::assertNull($trace->processedAt);

        $this->deliver();
        $received = $this->service('controls')->deliveries('TST-01')[0];
        self::assertEquals($event, $received->payload);
        self::assertSame('FrostAlertRaised', $received->result);
    }

    public function testFailedAlertInsertRollsBackTheInboxAndCanBeRetried(): void
    {
        $this->record('event-01', -1);
        $this->db->exec('ALTER TABLE alerts ADD CONSTRAINT fake_failure CHECK (raised_temperature > 0)');
        try {
            $this->deliver();
            self::fail('Expected a failed alert write');
        } catch (\PDOException $e) {
            self::assertSame('23514', $e->getCode());
        }
        self::assertSame(0, $this->scalar('SELECT count(*) FROM inbox'));
        self::assertSame(0, $this->scalar('SELECT last_sequence FROM frost_watches'));
        $this->db->exec('ALTER TABLE alerts DROP CONSTRAINT fake_failure');
        $this->deliver();
        self::assertSame('FrostAlertRaised', $this->scalar('SELECT result FROM inbox'));
    }

    public function testDuplicateAfterResolutionDoesNotReopenAnAlert(): void
    {
        $this->record('event-01', 0);
        $first = $this->deliver();
        $this->service('ack')->handle(new AcknowledgeAlert\Command('event-01'));
        $this->record('event-02', 1.9);
        $this->deliver();
        self::assertSame('event-01', $this->scalar('SELECT active_alert_id FROM frost_watches'));
        $this->record('event-03', 2);
        $this->deliver();
        $this->service('listener')($first);

        self::assertNull($this->scalar('SELECT active_alert_id FROM frost_watches'));
        self::assertSame(20, $this->scalar('SELECT resolved_temperature FROM alerts'));
        self::assertNotNull($this->scalar('SELECT acknowledged_at FROM alerts'));
        self::assertSame(3, $this->scalar('SELECT version FROM alerts'));
        self::assertSame(3, $this->scalar('SELECT count(*) FROM inbox'));
    }

    public function testMissingSequenceRollsBackThenCanBeDeliveredInOrder(): void
    {
        $this->record('event-01', -1);
        $late = new ReadingRecorded('event-02', 'TST-01', 2, '2026-05-01T06:00:00Z', 3);
        try {
            $this->service('listener')($late);
            self::fail('Out-of-order reading was accepted');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('порядок', $e->getMessage());
        }
        self::assertSame(0, $this->scalar('SELECT count(*) FROM inbox'));
        $this->deliver();
        $this->service('listener')($late);
        self::assertSame('event-01', $this->scalar('SELECT active_alert_id FROM frost_watches'));
    }

    public function testOptimisticLockPreventsOverwritingAnotherOperator(): void
    {
        $this->record('event-01', -1);
        $this->deliver();
        $this->service('alerts')->find('event-01');
        $this->db->exec('UPDATE alerts SET version = version + 1');
        try {
            $this->service('ack')->handle(new AcknowledgeAlert\Command('event-01'));
            self::fail('An old version was saved');
        } catch (OptimisticLockException) {
            self::assertNull($this->scalar('SELECT acknowledged_at FROM alerts'));
        }
        $this->service('ack')->handle(new AcknowledgeAlert\Command('event-01'));
        self::assertSame(3, $this->scalar('SELECT version FROM alerts'));
    }

    public function testDateFilterUsesMoscowMidnightAndTheSamePeriodForStatistics(): void
    {
        $this->record('event-01', 6, '2026-04-30T20:59:59Z');
        $this->record('event-02', -1.2, '2026-04-30T21:00:00Z');
        $this->record('event-03', 1, '2026-05-01T20:59:59Z');
        $this->record('event-04', 12, '2026-05-01T21:00:00Z');

        $filtered = $this->get('/readings?from=2026-05-01&to=2026-05-01');
        self::assertSame(['event-03', 'event-02'], array_column($filtered['items'], 'id'));
        self::assertSame(['count' => 2, 'minimum' => -1.2, 'maximum' => 1, 'average' => -0.1], $filtered['statistics']);
        self::assertSame(0, $this->get('/readings?from=2027-01-01')['total']);
        self::assertSame(4, $this->get('/readings')['total']);
        $this->get('/readings?from=2026-01-35', 400);
        $this->get('/readings?from=2026-12-31&to=2026-01-01', 400);
        $this->get('/readings?page=0', 400);
    }

    public function testAutomaticFrostScenarioUsesTheSameCommandAndStopsAfterFiveSamples(): void
    {
        $this->service('controls')->switchScenario('TST-01', 'frost');
        for ($i = 0; $i < 5; ++$i) {
            $this->db->exec('UPDATE simulator SET next_at = now()');
            self::assertTrue($this->service('simulator')->tick());
            $this->deliver();
        }
        self::assertSame('manual', $this->service('controls')->scenario('TST-01'));
        self::assertSame(5, $this->scalar('SELECT count(*) FROM readings'));
        self::assertSame(5, $this->scalar('SELECT count(*) FROM inbox'));
        self::assertSame(1, $this->scalar('SELECT count(*) FROM alerts WHERE resolved_at IS NULL'));
    }

    public function testInspectionShowsARealUpdateAndLeavesTheStationUnchanged(): void
    {
        $report = $this->service('inspect')->run('TST-01');
        self::assertTrue($report['sameInstance']);
        self::assertSame('active', $report['initial']);
        self::assertSame(['object' => 'suspended', 'row' => 'active'], $report['beforeFlush']);
        self::assertSame(['object' => 'suspended', 'row' => 'suspended'], $report['afterFlush']);
        self::assertSame(['object' => 'suspended', 'row' => 'active'], $report['afterRollback']);
        self::assertSame(['object' => 'active', 'row' => 'active'], $report['afterReload']);
        self::assertSame('active', $this->service('stations')->find('TST-01')->status()->value);
        self::assertSame(0, $this->scalar('SELECT count(*) FROM outbox'));
    }

    public function testInspectionRespectsASuspensionAndDoesNotResumeTheStation(): void
    {
        $this->flusher->transactional(fn() => $this->service('stations')->lock('TST-01')->suspend());
        $report = $this->service('inspect')->run('TST-01');
        self::assertSame('suspended', $report['initial']);
        self::assertSame(['object' => 'active', 'row' => 'suspended'], $report['beforeFlush']);
        self::assertSame(['object' => 'active', 'row' => 'active'], $report['afterFlush']);
        self::assertSame(['object' => 'active', 'row' => 'suspended'], $report['afterRollback']);
        self::assertSame(['object' => 'suspended', 'row' => 'suspended'], $report['afterReload']);
        self::assertSame('suspended', $this->scalar('SELECT status FROM stations'));
    }

    public function testSqlTraceOnlyContainsTheCurrentOptedInHttpRequest(): void
    {
        $this->record('event-01', 0);
        $read = function (bool $developer): array {
            $request = Request::create('/api/stations/TST-01');
            if ($developer) {
                $request->headers->set('X-Developer-Mode', '1');
            }
            $response = $this->kernel->handle($request);
            self::assertSame(200, $response->getStatusCode());

            return json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
        };

        $first = $read(true);
        self::assertNotEmpty($first['sql']);
        self::assertStringNotContainsString('TST-01', json_encode($first['sql'], JSON_THROW_ON_ERROR));
        self::assertSame('event-01', $first['deliveries'][0]['id']);

        $plain = $read(false);
        self::assertArrayNotHasKey('sql', $plain);
        self::assertSame([], $plain['deliveries']);
        self::assertSame(array_column($first['sql'], 'sql'), array_column($read(true)['sql'], 'sql'));
    }

    public function testHttpErrorsLeaveNoPartialMeasurement(): void
    {
        $send = function (
            string $body,
            int $status,
            string $type = 'application/json',
            string $id = 'TST-01',
            ?string $language = null,
        ): string {
            $request = Request::create(
                "/api/stations/$id/readings", 'POST', server: ['CONTENT_TYPE' => $type], content: $body,
            );
            if (null !== $language) {
                $request->headers->set('Accept-Language', $language);
            }
            $response = $this->kernel->handle($request);
            self::assertSame($status, $response->getStatusCode());

            return json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
        };

        $valid = '{"id":"event-01","temperature":1.2,"humidity":80,"pressure":1001}';
        $send($valid, 415, 'text/plain');
        $send('{', 400);
        $incomplete = '{"id":"event-01"}';
        self::assertSame('Check the “temperature” field.', $send($incomplete, 400));
        self::assertSame('Проверьте поле «temperature».', $send($incomplete, 400, language: 'ru-RU,ru;q=0.9'));
        self::assertSame('Станция не найдена.', $send($valid, 404, id: 'TST-02', language: 'ru'));
        self::assertSame('Station not found.', $send($valid, 404, id: 'TST-02', language: 'en'));
        self::assertSame('Station not found.', $send($valid, 404, id: 'TST-02', language: 'fr'));
        $invalid = str_replace('1.2', '1.23', $valid);
        self::assertStringContainsString('one decimal place', $send($invalid, 422));
        self::assertStringContainsString('до десятых', $send($invalid, 422, language: 'ru'));

        self::assertSame(0, $this->scalar('SELECT count(*) FROM readings'));
        self::assertSame(0, $this->scalar('SELECT count(*) FROM outbox'));
    }

    private function record(string $id, float $degrees, ?string $timestamp = null): bool
    {
        return $this->service('record')->handle(new RecordReading\Command(
            $id, 'TST-01', $degrees, 78, 1001, $timestamp === null ? null : new \DateTimeImmutable($timestamp),
        ));
    }

    /** Replace only the broker in these tests. The Compose smoke test uses real AMQP. */
    private function deliver(): ReadingRecorded
    {
        $messages = $this->service('messages');
        $event = $messages->nextPending()->payload;
        $this->service('listener')($event);
        $messages->published($event->eventId);

        return $event;
    }

    private function get(string $path, int $status = 200): array
    {
        $response = $this->kernel->handle(Request::create('/api/stations/TST-01' . $path));
        self::assertSame($status, $response->getStatusCode());

        return json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function service(string $id): object
    {
        return $this->kernel->getContainer()->get('test.' . $id);
    }

    private function scalar(string $sql): mixed
    {
        return $this->db->query($sql)->fetchColumn();
    }
}
