<?php

declare(strict_types=1);

namespace App\Http;

use App\Alerting\Query\Fetcher as Alerts;
use App\Demo\Store\Controls;
use App\NotFound;
use App\Observations\Query\Fetcher as Observations;
use Archetype\Database\ClientRegistry;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', methods: ['GET'])]
final readonly class QueryController
{
    private const PAGE_SIZE = 12;

    public function __construct(
        private Api $api,
        private Observations $observations,
        private Alerts $alerts,
        private Controls $controls,
        private ClientRegistry $clients,
    ) {}

    #[Route('/health')]
    public function health(): JsonResponse
    {
        $this->clients->get('default')->select('SELECT 1 FROM stations LIMIT 1');

        return $this->api->respond(['ready' => true]);
    }

    #[Route('/stations')]
    public function stations(): JsonResponse
    {
        return $this->api->respond(['stations' => $this->observations->stations()]);
    }

    #[Route('/stations/{id}')]
    public function dashboard(string $id): JsonResponse
    {
        return $this->snapshot(function () use ($id): array {
            $watch = $this->alerts->watch($id) ?? throw new NotFound('Станция не найдена.');

            return [
                'stations' => $this->observations->stations(),
                'watch' => $watch,
                'latestAlert' => $this->alerts->latestAlert($id),
                'series' => $this->observations->series($id),
                'scenario' => $this->controls->scenario($id),
                'workerPaused' => (bool) $this->controls->paused(),
                'deliveries' => $this->api->developer() ? $this->controls->deliveries($id) : [],
            ];
        });
    }

    #[Route('/stations/{id}/readings')]
    public function history(string $id, Request $request): JsonResponse
    {
        $start = $this->date($request->query->get('from'));
        $end = $this->date($request->query->get('to'))?->modify('+1 day');
        if ($start && $end && $start >= $end) {
            throw new BadRequestHttpException('Дата начала позже даты окончания.');
        }

        $since = $start?->format(DATE_ATOM);
        $until = $end?->format(DATE_ATOM);
        $page = $this->page($request);

        return $this->snapshot(function () use ($id, $since, $until, $page): array {
            $this->assertExists($id);
            $stats = $this->observations->statistics($id, $since, $until);

            return [
                'statistics' => $stats,
                'items' => $this->observations->history($id, $since, $until, self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE),
                'total' => $stats->count,
                'page' => $page,
                'pageSize' => self::PAGE_SIZE,
            ];
        });
    }

    #[Route('/stations/{id}/alerts')]
    public function alerts(string $id, Request $request): JsonResponse
    {
        $page = $this->page($request);

        return $this->snapshot(function () use ($id, $page): array {
            $this->assertExists($id);

            return [
                'items' => $this->alerts->alerts($id, self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE),
                'total' => $this->alerts->total($id),
                'page' => $page,
                'pageSize' => self::PAGE_SIZE,
            ];
        });
    }

    private function snapshot(callable $fetch): JsonResponse
    {
        // Several projections must describe the same instant even if the worker commits mid-request.
        $data = $this->clients->withTransaction(['default'], function () use ($fetch): array {
            $this->clients->get('default')->update('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');

            return $fetch();
        });

        return $this->api->respond($data);
    }

    private function assertExists(string $stationId): void
    {
        if ($this->alerts->watch($stationId) === null) {
            throw new NotFound('Станция не найдена.');
        }
    }

    private function date(?string $date): ?\DateTimeImmutable
    {
        if ($date === '' || $date === null) {
            return null;
        }
        $result = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, new \DateTimeZone('Europe/Moscow'));
        if (!$result || $result->format('Y-m-d') !== $date) {
            throw new BadRequestHttpException('Укажите дату в формате ГГГГ-ММ-ДД.');
        }

        return $result;
    }

    private function page(Request $request): int
    {
        $page = $request->query->getInt('page', 1);
        if ($page < 1 || $page > 1000000) {
            throw new BadRequestHttpException('Неверный номер страницы.');
        }

        return $page;
    }
}
