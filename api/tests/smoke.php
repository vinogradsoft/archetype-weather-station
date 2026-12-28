<?php

declare(strict_types=1);

/**
 * Run with tests/smoke.sh. Use HTTP, PostgreSQL, Messenger and RabbitMQ end to end.
 * This test deliberately pauses the worker in a disposable Compose project.
 */

function api(string $method, string $path, ?array $payload = null): array
{
    $client = curl_init('http://127.0.0.1:8000/api' . $path);
    curl_setopt_array($client, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Developer-Mode: 1'],
        CURLOPT_TIMEOUT => 10,
    ]);
    if ($payload !== null) {
        curl_setopt($client, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
    }
    $body = curl_exec($client);
    if ($body === false || curl_getinfo($client, CURLINFO_RESPONSE_CODE) >= 400) {
        throw new RuntimeException("$method $path failed. " . ($body ?: curl_error($client)));
    }

    return json_decode($body, true, flags: JSON_THROW_ON_ERROR);
}

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

function awaitObservation(callable $ready): array
{
    $deadline = microtime(true) + 45;
    do {
        $data = api('GET', '/stations/MSK-01');
        if ($ready($data)) {
            return $data;
        }
        usleep(200_000);
    } while (microtime(true) < $deadline);

    throw new RuntimeException('Timed out waiting for the worker. Last message ' . json_encode($data['deliveries'][0]));
}

function record(string $id, float $temperature): array
{
    return api('POST', '/stations/MSK-01/readings', [
        'id' => $id,
        'temperature' => $temperature,
        'humidity' => 85,
        'pressure' => 1012,
    ]);
}

$settled = static fn(array $data) => $data['stations'][0]['sequence'] === $data['watch']['lastSequence'];
$before = awaitObservation($settled);
check(count($before['stations']) === 3, 'Expected three stations');
check($before['watch']['activeAlertId'] === null, 'Expected an initially clear orchard');

$work = api('POST', '/demo/stations/MSK-01/unit-of-work', []);
check($work['sameInstance'] && $work['beforeFlush']['row'] !== $work['afterFlush']['row'], 'Unit of Work did not flush');
check($work['afterRollback']['row'] === $work['initial'], 'Rollback failed');
check($work['afterReload']['object'] === $work['initial'], 'Reload did not restore the original state');

api('PUT', '/demo/worker', ['paused' => true]);
try {
    check(record('smoke-frost', -1)['created'], 'Reading was not created');
    check(!record('smoke-frost', -1)['created'], 'Duplicate reading was stored');
    $waiting = awaitObservation(static fn(array $data) => $data['deliveries'][0]['publishedAt'] !== null);
    $payload = $waiting['deliveries'][0]['payload'];
    check($payload['eventId'] === 'smoke-frost' && $payload['temperatureTenths'] === -10, 'Unexpected event payload');
    check($waiting['deliveries'][0]['processedAt'] === null, 'Paused consumer processed a message');
    check($waiting['stations'][0]['sequence'] === $waiting['watch']['lastSequence'] + 1, 'Unexpected lag');
} finally {
    api('PUT', '/demo/worker', ['paused' => false]);
}

$open = awaitObservation($settled);
check($open['watch']['activeAlertId'] === 'smoke-frost', 'Expected a frost alert');
api('POST', '/demo/events/smoke-frost/replay', []);
$replayed = awaitObservation(static fn(array $data) => $data['deliveries'][0]['duplicates'] === 1);
check($replayed['deliveries'][0]['payload'] === $payload, 'Replaying changed the event');
api('POST', '/alerts/smoke-frost/acknowledge', []);
record('smoke-cold', -2);
record('smoke-mild', 1);
$mild = awaitObservation($settled);
check($mild['watch']['activeAlertId'] === 'smoke-frost', 'The alert closed too soon');
check($mild['latestAlert']['acknowledgedAt'] !== null, 'Acknowledgment was lost');

record('smoke-warm', 2);
$after = awaitObservation($settled);
check($after['watch']['activeAlertId'] === null, 'The alert was not resolved');
check($after['latestAlert']['id'] === 'smoke-frost', 'A second alert was created');
check($after['stations'][0]['sequence'] === $before['stations'][0]['sequence'] + 4, 'Wrong number of readings');
echo "OK: async delivery, duplicate suppression, thresholds, acknowledgment and rollback.\n";
