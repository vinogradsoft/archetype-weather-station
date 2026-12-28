<?php

declare(strict_types=1);

namespace App\Http;

use App\Demo\{InspectStation, Scenario, Store\Controls};
use App\Messaging\Store\Messages;
use App\NotFound;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final readonly class DemoController
{
    public function __construct(private Api $api, private Controls $controls) {}

    #[Route('/stations/{id}/simulation', methods: ['PUT'])]
    public function scenario(string $id, Request $request): JsonResponse
    {
        $scenario = Scenario::tryFrom(Api::field($request, 'scenario', 'string'))
            ?? throw new \DomainException('Неизвестный сценарий.');
        if (!$this->controls->switchScenario($id, $scenario->value)) {
            throw new NotFound('Станция не найдена.');
        }

        return $this->api->respond(['scenario' => $scenario->value]);
    }

    #[Route('/demo/stations/{id}/unit-of-work', methods: ['POST'])]
    public function inspect(string $id, InspectStation $experiment): JsonResponse
    {
        return $this->api->respond($experiment->run($id));
    }

    #[Route('/demo/worker', methods: ['PUT'])]
    public function pause(Request $request): JsonResponse
    {
        $paused = Api::field($request, 'paused', 'bool');
        $this->controls->pause($paused);

        return $this->api->respond(['paused' => $paused]);
    }

    #[Route('/demo/events/{id}/replay', methods: ['POST'])]
    public function replay(string $id, Messages $messages): JsonResponse
    {
        if (!$messages->replay($id)) {
            throw new \DomainException('Повторить можно только доставленное и обработанное событие.');
        }

        return $this->api->respond(['id' => $id], 202);
    }
}
