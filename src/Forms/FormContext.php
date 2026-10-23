<?php

declare(strict_types=1);

namespace Laraloop\Forms;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

final readonly class FormContext
{
    public function __construct(public string $operation, public ?Model $record = null)
    {
        if (! in_array($operation, ['create', 'edit', 'action'], true)) {
            throw new InvalidArgumentException('Unknown form operation.');
        }
        if ($operation !== 'action' && $record === null) {
            throw new InvalidArgumentException('CRUD forms require a record.');
        }
    }
}
