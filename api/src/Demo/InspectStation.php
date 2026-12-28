<?php

declare(strict_types=1);

namespace App\Demo;

use App\NotFound;
use App\Observations\Entity\Station\{Station, StationRepository, Status};
use Archetype\Database\ClientRegistry;
use Archetype\Mapper\{FlushOptions, UnitOfWork};

/** Deliberately roll back a real UPDATE. A status change emits no messages. */
final readonly class InspectStation
{
    public function __construct(
        private StationRepository $stations,
        private ClientRegistry $clients,
        private UnitOfWork $work,
    ) {}

    public function run(string $id): array
    {
        $tx = $this->clients->get('default')->getTransactionManager();
        if (!$tx->beginTransaction()) {
            throw new \RuntimeException('Не удалось начать опыт.');
        }

        try {
            try {
                $station = $this->stations->lock($id) ?? throw new NotFound('Станция не найдена.');
                $sameInstance = $station === $this->stations->find($id);
                $initial = $station->status();
                if ($initial === Status::Active) {
                    $station->suspend();
                } else {
                    $station->resume();
                }

                $beforeFlush = $this->compare($station);
                $this->work->flush(FlushOptions::joinExisting());
                $afterFlush = $this->compare($station);
            } finally {
                if (!$tx->rollBack()) {
                    throw new \RuntimeException('Не удалось откатить опыт.');
                }
            }

            // Rollback restores the row. The original PHP reference still has the edit.
            $afterRollback = $this->compare($station);
        } finally {
            $this->work->clearManagedState();
        }

        $fresh = $this->stations->find($id) ?? throw new NotFound('Станция не найдена.');

        return [
            'sameInstance' => $sameInstance,
            'initial' => $initial->value,
            'beforeFlush' => $beforeFlush,
            'afterFlush' => $afterFlush,
            'afterRollback' => $afterRollback,
            'afterReload' => $this->compare($fresh),
        ];
    }

    /** @return array{object: string, row: ?string} */
    private function compare(Station $station): array
    {
        // A scalar query bypasses object reuse in the Identity Map.
        return [
            'object' => $station->status()->value,
            'row' => $this->stations->storedStatus($station->id()->value),
        ];
    }
}
