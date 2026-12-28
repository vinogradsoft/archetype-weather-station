<?php

declare(strict_types=1);

namespace App\Observations\Entity\Reading;

interface ReadingRepository
{
    public function find(string $id): ?Reading;

    public function insertReading(Reading $reading): void;
}
