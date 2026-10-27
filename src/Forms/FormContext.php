<?php

declare(strict_types=1);

namespace Laraloop\Forms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Laraloop\Panels\Panel;
use Laraloop\Relations\RelationContext;
use Laraloop\Resources\ResourceConfiguration;

final readonly class FormContext
{
    public function __construct(public string $operation, public ?Model $record = null, public ?Request $request = null, public ?Panel $panel = null, public ?ResourceConfiguration $resource = null, public ?RelationContext $relation = null)
    {
        if (! in_array($operation, ['create', 'edit', 'action'], true)) {
            throw new InvalidArgumentException('Unknown form operation.');
        }
        if ($operation !== 'action' && $record === null) {
            throw new InvalidArgumentException('CRUD forms require a record.');
        }
    }
}
