<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Reading\Contracts\PreparesReadValues;
use Laraloop\Support\Concerns\PresentsRelation;
use Laraloop\Support\Concerns\RelationListOverflow;

class BelongsToManyEntry extends Entry implements PreparesReadValues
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

    public function content(Model $record): array
    {
        throw new InvalidArgumentException('Relation presentation requires a Resource context.');
    }
}
