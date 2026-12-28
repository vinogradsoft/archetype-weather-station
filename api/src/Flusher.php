<?php

declare(strict_types=1);

namespace App;

use Archetype\Mapper\UnitOfWork;

final readonly class Flusher
{
    public function __construct(private UnitOfWork $work) {}

    public function add(object $entity): void
    {
        $this->work->add($entity);
    }

    /**
     * transactional() flushes the managed changes before committing.
     * A long-lived consumer must never reuse an earlier message's identity map.
     *
     * @template T
     * @param callable(): T $operation
     * @return T
     */
    public function transactional(callable $operation): mixed
    {
        try {
            return $this->work->transactional($operation);
        } finally {
            $this->work->clearManagedState();
        }
    }
}
