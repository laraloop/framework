<?php

declare(strict_types=1);

namespace Laraloop\Tables\Data;

use Laraloop\Actions\Data\ActionData;

final class RowData
{
    /** @param array<string, array<string, mixed>|null> $cells
     * @param list<ActionData> $actions */
    public function __construct(public string $key, public array $cells, public array $actions = []) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['key' => $this->key, 'cells' => $this->cells, 'actions' => array_map(fn (ActionData $action) => $action->toArray(), $this->actions)];
    }
}
