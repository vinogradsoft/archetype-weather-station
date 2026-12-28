<?php

declare(strict_types=1);

namespace App\Http;

use App\NotFound;
use App\Persistence\SqlTrace;
use Archetype\Mapper\OptimisticLockException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\HttpKernel\Event\{ExceptionEvent, RequestEvent};
use Symfony\Component\HttpKernel\Exception\{BadRequestHttpException, HttpExceptionInterface, UnsupportedMediaTypeHttpException};
use Symfony\Contracts\Translation\TranslatorInterface;

final class Api
{
    private bool $developer = false;

    public function __construct(
        private readonly SqlTrace $trace,
        private readonly TranslatorInterface $translator,
    ) {}

    #[AsEventListener]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $this->developer = $request->headers->get('X-Developer-Mode') === '1';
        $this->trace->beginRequest($this->developer);
        if (!$request->isMethodSafe() && $request->getContentTypeFormat() !== 'json') {
            throw new UnsupportedMediaTypeHttpException('Используйте application/json.');
        }
    }

    public function developer(): bool
    {
        return $this->developer;
    }

    public function respond(array $data = [], int $status = 200): JsonResponse
    {
        if ($this->developer) {
            $data['sql'] = $this->trace->statements();
        }

        return new JsonResponse($data, $status, ['Cache-Control' => 'no-store']);
    }

    #[AsEventListener(priority: 10)]
    public function onException(ExceptionEvent $event): void
    {
        $error = $event->getThrowable();
        [$status, $message] = match (true) {
            $error instanceof NotFound => [404, $error->getMessage()],
            $error instanceof OptimisticLockException => [409, 'Данные изменились. Обновите страницу и повторите действие.'],
            $error instanceof \DomainException => [422, $error->getMessage()],
            $error instanceof BadRequestHttpException => [400, $error->getMessage()],
            $error instanceof \Symfony\Component\HttpFoundation\Exception\JsonException => [400, 'Неверный JSON.'],
            $error instanceof HttpExceptionInterface => [$error->getStatusCode(), 'Проверьте адрес, метод и формат запроса.'],
            default => [500, 'Ошибка сервера. Подробности в журнале web.'],
        };
        if ($status === 500) {
            error_log($error::class . ' ' . $error->getMessage());
        }
        $parameters = $error instanceof InvalidField ? ['%field%' => $error->field] : [];
        $message = $this->translator->trans($message, $parameters, 'errors');
        $event->setResponse(new JsonResponse(['error' => $message], $status));
    }

    public static function field(Request $request, string $field, string $type): mixed
    {
        $value = $request->toArray()[$field] ?? null;
        if (get_debug_type($value) === $type || ($type === 'float' && is_int($value))) {
            return $value;
        }

        throw new InvalidField($field);
    }
}
