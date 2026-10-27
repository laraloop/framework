<?php

declare(strict_types=1);

namespace Laraloop\Forms\Contracts;

use Laraloop\Forms\FormContext;

interface ProvidesOptions
{
    /** @return list<array{id: string, label: string, auxiliaryData?: array{description: string}}> */
    public function options(FormContext $context, string $query): array;
}
