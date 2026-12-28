<?php

declare(strict_types=1);

namespace App\Messaging\Store;

interface Messages
{
    public function append(Message $message): void;

    public function nextPending(): ?Message;

    public function published(string $id): void;

    public function claim(string $id): int;

    public function processed(string $id, string $result): void;

    public function duplicate(string $id): void;

    public function replay(string $id): int;
}
