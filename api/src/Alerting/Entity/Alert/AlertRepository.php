<?php

declare(strict_types=1);

namespace App\Alerting\Entity\Alert;

interface AlertRepository
{
    public function find(string $id): ?Alert;

    public function insertAlert(Alert $alert): void;

    public function updateAlert(Alert $alert): void;
}
