<?php

declare(strict_types=1);

namespace App\Http;

use App\Alerting\Command\AcknowledgeAlert;
use App\Observations\Command\{ChangeStationStatus, RecordReading};
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final readonly class CommandController
{
    public function __construct(private Api $api) {}

    #[Route('/stations/{id}/readings', methods: ['POST'])]
    public function record(string $id, Request $request, RecordReading\Handler $handler): JsonResponse
    {
        $command = new RecordReading\Command(
            id: Api::field($request, 'id', 'string'),
            stationId: $id,
            temperature: Api::field($request, 'temperature', 'float'),
            humidity: Api::field($request, 'humidity', 'int'),
            pressure: Api::field($request, 'pressure', 'int'),
        );
        $created = $handler->handle($command);

        return $this->api->respond(['id' => $command->id, 'created' => $created], $created ? 201 : 200);
    }

    #[Route('/stations/{id}/state', methods: ['PUT'])]
    public function changeState(string $id, Request $request, ChangeStationStatus\Handler $handler): JsonResponse
    {
        $handler->handle(new ChangeStationStatus\Command($id, Api::field($request, 'active', 'bool')));

        return $this->api->respond(['id' => $id]);
    }

    #[Route('/alerts/{id}/acknowledge', methods: ['POST'])]
    public function acknowledge(string $id, AcknowledgeAlert\Handler $handler): JsonResponse
    {
        $handler->handle(new AcknowledgeAlert\Command($id));

        return $this->api->respond(['id' => $id]);
    }
}
