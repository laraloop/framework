<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Relations\HasMany;

class RelationTagResource extends PostResource
{
    protected static string $key = 'tests:relation-tags';

    protected static string $slug = 'tags';

    protected static string $model = RelationTag::class;

    public function relations(): array
    {
        return [HasMany::make('authoredPosts')->resource(RelationFieldResource::class)->label('Authored')];
    }

    public function recordTitle(Model $record): string
    {
        return RelationFieldsProvider::$title === null ? 'Tag: '.$record->name : (RelationFieldsProvider::$title)($record);
    }
}
