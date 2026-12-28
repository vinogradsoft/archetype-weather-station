<?php

declare(strict_types=1);

namespace App\Persistence;

final class SqlTrace
{
    private bool $enabled = false;
    private array $statements = [];

    public function beginRequest(bool $enabled): void
    {
        $this->enabled = $enabled;
        $this->statements = [];
    }

    public function __invoke(string $kind, string $sql, ?array $values, string $connection, ?float $duration): void
    {
        if ($this->enabled && count($this->statements) < 32) {
            // Never expose bound data in the developer panel.
            $this->statements[] = ['kind' => $kind, 'sql' => $sql, 'ms' => round($duration ?? 0.0, 3)];
        }
    }

    public function statements(): array
    {
        return $this->statements;
    }
}
