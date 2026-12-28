<?php

declare(strict_types=1);

namespace App\Observations\Entity\Reading;

final readonly class Temperature
{
    public function __construct(public int $tenths)
    {
        if ($tenths < -600 || $tenths > 600) {
            throw new \DomainException('Датчик измеряет температуру от −60 до +60 °C.');
        }
    }

    public static function fromCelsius(float $degrees): self
    {
        $tenths = $degrees * 10;
        if (!is_finite($tenths) || abs($tenths - round($tenths)) > 0.000001 || abs($tenths) > 600) {
            throw new \DomainException('Укажите температуру от −60 до +60 °C с точностью до десятых.');
        }

        return new self((int) round($tenths));
    }
}
