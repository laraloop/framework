<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Actions\AttachAction;
use Laraloop\Actions\DetachAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Relations\BelongsToMany;
use Laraloop\Tables\Columns\TextColumn;
use Laraloop\Tables\Table;

abstract class RelatedManyTestCase extends RelationFieldsTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user());
        RelationFieldResource::$related = [BelongsToMany::make('tags')->label('Tags')->resource(RelationTagResource::class, 'target')->table($this->relatedTable())];
    }

    protected function picker(): Table
    {
        return Table::make()->columns([TextColumn::make('name')->sortable(), TextColumn::make('code')])->searchable(['name'])->defaultSort('name')->pagination(10, [10, 25]);
    }

    protected function relatedTable(): Table
    {
        return Table::make()->columns([TextColumn::make('name')->sortable(), TextColumn::make('code')])->searchable(['name'])->defaultSort('name')->pagination(10, [10, 25])
            ->standaloneActions([AttachAction::make()->table($this->picker())->query(fn ($q) => $q->where('active', true))])
            ->rowActions([ViewAction::make()->dialog(), DetachAction::make()])->bulkActions([DetachAction::make()]);
    }

    protected function url(RelationFieldPost $post): string
    {
        return '/relations/posts/'.$post->id.'/tags';
    }

    protected function invocation(array $target = ['kind' => 'standalone']): array
    {
        return ['target' => $target, 'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'sort' => null, 'page' => 1]]];
    }

    protected function candidates(RelationFieldPost $post, array $picker = [])
    {
        $input = $this->invocation();
        unset($input['origin']['query']['sort']);

        return $this->getJson($this->url($post).'/_actions/attach/candidates?'.http_build_query([...$input, 'picker' => $picker]));
    }

    protected function attach(RelationFieldPost $post, mixed $keys)
    {
        return $this->post($this->url($post).'/_actions/attach', [...$this->invocation(), 'data' => ['recordKeys' => $keys]]);
    }
}
