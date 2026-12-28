<?php

declare(strict_types=1);

namespace App\Demo\Store;

use App\Observations\Event\ReadingRecorded;

final readonly class Trace
{
    public function __construct(
        public string $id,
        public ReadingRecorded $payload,
        public int $sequence,
        public float $temperature,
        public string $recordedAt,
        public ?string $publishedAt,
        public int $publications,
        public ?string $processedAt,
        public ?string $result,
        public ?int $duplicates,
    ) {}
}
