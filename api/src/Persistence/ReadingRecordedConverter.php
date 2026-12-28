<?php

declare(strict_types=1);

namespace App\Persistence;

use App\Observations\Event\ReadingRecorded;

final class ReadingRecordedConverter
{
    public function from(string $json): ReadingRecorded
    {
        return new ReadingRecorded(...json_decode($json, true, flags: JSON_THROW_ON_ERROR));
    }

    public function to(ReadingRecorded $event): string
    {
        return json_encode($event, JSON_THROW_ON_ERROR);
    }
}
