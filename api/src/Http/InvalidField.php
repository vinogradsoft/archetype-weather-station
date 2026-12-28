<?php

declare(strict_types=1);

namespace App\Http;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class InvalidField extends BadRequestHttpException
{
    public function __construct(public readonly string $field)
    {
        parent::__construct('Проверьте поле «%field%».');
    }
}
