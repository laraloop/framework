<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Reading\Contracts\PreparesReadValues;
use Laraloop\Support\Concerns\PresentsRelation;
use Laraloop\Support\Concerns\RelationListOverflow;

class BelongsToManyColumn extends Column implements PreparesReadValues
{
    use PresentsRelation;
    use RelationListOverflow;

    protected function multipleRelations(): bool
    {
        return true;
    }

    public function type(): string
    {
        return 'belongs-to-many';
    }

    public function cellData(Model $record): array
    {
        throw new InvalidArgumentException('Relation presentation requires a Resource context.');
    }

    public function sortable(bool $sortable = true): static
    {
        if ($sortable) {
            throw new InvalidArgumentException('Relation columns cannot be sorted.');
        }

        return parent::sortable(false);
    }
}
